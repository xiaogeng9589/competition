<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function shiftManagerHeaders(): array
{
    $member = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->whereIn('r.code', ['ADMIN', 'DOCTOR_ADMIN'])->where('uc.status', 1)
        ->whereNull('uc.deleted_at')->select('uc.user_id', 'uc.clinic_id')->first();
    Sanctum::actingAs(User::findOrFail($member->user_id));
    return ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id];
}

test('shift templates persist and use current clinic quotas', function () {
    $headers = shiftManagerHeaders();
    $list = $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk()->json('data.list');
    expect($list)->toHaveCount(3);
    $items = array_map(fn ($item) => array_intersect_key($item, array_flip(['id', 'name', 'period', 'start', 'end'])), $list);
    $items[] = ['id' => 'late-am', 'name' => '上午短班', 'period' => 'am', 'start' => '09:00', 'end' => '11:00'];
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])
        ->assertOk()->assertJsonPath('data.list.3.name', '上午短班')
        ->assertJsonPath('data.list.3.quota', $list[0]['quota']);
    $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk()->assertJsonCount(4, 'data.list');
    $items[3]['start'] = '12:00';
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])->assertUnprocessable();
    $items = array_slice($items, 0, 3);
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])->assertOk()->assertJsonCount(3, 'data.list');
});

test('preset templates and clinic isolation are enforced', function () {
    $headers = shiftManagerHeaders();
    $list = $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk()->json('data.list');
    $items = array_map(fn ($item) => array_intersect_key($item, array_flip(['id', 'name', 'period', 'start', 'end'])), $list);
    $items[0]['name'] = '改名';
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])->assertUnprocessable();
    $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts?clinic_id=999999')->assertForbidden();
});

test('ordinary clinic members can view but cannot save templates', function () {
    $member = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->whereIn('r.code', ['NURSE', 'PHARMACIST', 'RECEPTION'])->where('uc.status', 1)
        ->whereNull('uc.deleted_at')->select('uc.user_id', 'uc.clinic_id')->first();
    if (! $member) $this->markTestSkipped('需要普通诊所成员');
    Sanctum::actingAs(User::findOrFail($member->user_id));
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id];
    $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk();
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => []])->assertForbidden();
});

test('day quotas and rooms survive reload and copying and clearing disables booking', function () {
    $headers = shiftManagerHeaders();
    $clinicId = (int) $headers['X-Workspace-Id'];
    $doctorId = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->where('uc.clinic_id', $clinicId)->where('r.code', 'like', 'DOCTOR%')
        ->whereNull('uc.deleted_at')->value('uc.user_id');
    $date = now()->addWeeks(10)->startOfWeek()->toDateString();
    $payload = ['doctor_id' => $doctorId, 'schedule_date' => $date, 'status' => 1,
        'am_start' => '06:00', 'am_end' => '12:00', 'pm_start' => null, 'pm_end' => null,
        'night_start' => null, 'night_end' => null,
        'shift_details' => ['am' => ['name' => '上午班', 'quota' => 23, 'room' => '诊室一']]];
    $this->withHeaders($headers)->postJson('/api/employee-schedules/temporary', $payload)->assertOk();
    $this->withHeaders($headers)->getJson('/api/employee-schedules/merged?start_date='.$date.'&end_date='.$date)
        ->assertOk()->assertJsonPath('data.list.0.shift_details.am.quota', 23)
        ->assertJsonPath('data.list.0.shift_details.am.room', '诊室一');
    $this->withHeaders($headers)->getJson('/api/registers/slots?doctor_id='.$doctorId.'&visit_date='.$date)
        ->assertOk()->assertJsonPath('data.slots.0.max', 23);
    $target = \Carbon\Carbon::parse($date)->addWeek()->toDateString();
    $this->withHeaders($headers)->postJson('/api/employee-schedules/copy-last-week', ['doctor_id' => $doctorId, 'week_start' => $target])->assertOk();
    $copied = app(\App\Services\EmployeeScheduleService::class)->getMergedScheduleForDate($clinicId, $doctorId, $target);
    expect($copied['shift_details']['am']['quota'])->toBe(23);
    expect($copied['shift_details']['am']['room'])->toBe('诊室一');
    $invalid = $payload;
    $invalid['shift_details']['am']['quota'] = 0;
    $this->withHeaders($headers)->postJson('/api/employee-schedules/temporary', $invalid)->assertUnprocessable();
    $payload['status'] = 3;
    $payload['am_start'] = $payload['am_end'] = null;
    $payload['shift_details'] = [];
    $this->withHeaders($headers)->postJson('/api/employee-schedules/temporary', $payload)->assertOk();
    expect(app(\App\Services\EmployeeScheduleService::class)->canBookOnDate($clinicId, $doctorId, $date))->toBeFalse();
});


test('shift quotas can be saved independently of appointment options', function () {
    $headers = shiftManagerHeaders();
    $list = $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk()->json('data.list');
    $items = array_map(fn ($item) => array_intersect_key($item, array_flip(['id', 'name', 'period', 'start', 'end', 'quota'])), $list);
    $items[0]['quota'] = 24;
    $items[] = ['id' => 'short-am', 'name' => '上午短班', 'period' => 'am', 'start' => '09:00', 'end' => '11:00', 'quota' => 9];
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])
        ->assertOk()->assertJsonPath('data.list.0.quota', 24)->assertJsonPath('data.list.3.quota', 9);
    $registration = $this->withHeaders($headers)->getJson('/api/clinic-settings')->assertOk()->json('data.registration');
    $this->withHeaders($headers)->putJson('/api/clinic-settings/registration', [
        'booking_mode' => 'interval', 'booking_interval' => 15, 'booking_enabled' => true,
        'release_days' => 3, 'release_time' => '23:00', 'expiry_minutes' => 15,
        'onsite_checkin' => false, 'intake_fields' => ['name', 'gender', 'age'],
    ])->assertOk()->assertJsonPath('data.morning_slots', 24)
        ->assertJsonPath('data.registration_fee', $registration['registration_fee']);
    $this->withHeaders($headers)->getJson('/api/employee-schedules/shifts')->assertOk()
        ->assertJsonPath('data.list.0.quota', 24)->assertJsonPath('data.list.3.quota', 9);
    $items[0]['quota'] = 0;
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])->assertUnprocessable();
    $items[0]['quota'] = 101;
    $this->withHeaders($headers)->putJson('/api/employee-schedules/shifts', ['items' => $items])->assertUnprocessable();
});
