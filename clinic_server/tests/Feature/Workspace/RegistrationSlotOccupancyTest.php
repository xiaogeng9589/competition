<?php

use App\Jobs\BroadcastRegisterUpdateJob;
use App\Models\System\User;
use App\Services\EmployeeScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);
afterEach(fn () => Carbon::setTestNow());

function slotOccupancyPayload(): array
{
    Carbon::setTestNow('2035-01-02 13:00:00');
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);
    Queue::fake([BroadcastRegisterUpdateJob::class]);
    $patientId = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '号源占用测试', 'gender' => 1,
        'age' => 30, 'phone' => '13900007555', 'created_at' => now(), 'updated_at' => now(),
    ]);

    return [
        'patient_id' => $patientId, 'doctor_id' => $user->id,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $user->clinic_id)->value('id'),
        'register_type' => 'register', 'visit_kind' => '初诊', 'fee' => 10,
        'visit_date' => '2035-01-02', 'time_period' => 'pm', 'visit_time' => '14:00', 'occupies_slot' => false,
    ];
}

test('normal time periods do not consume quota while specified bookings do', function () {
    $payload = slotOccupancyPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn([
        'status' => 1, 'pm_start' => '12:00', 'pm_end' => '18:00', 'shift_details' => ['pm' => ['quota' => 1]],
    ]);
    $this->postJson('/api/registers', $payload)->assertCreated()->assertJsonPath('data.occupies_slot', false);
    $this->postJson('/api/registers', $payload)->assertCreated();
    $slotsUrl = '/api/registers/slots?doctor_id='.$payload['doctor_id'].'&visit_date=2035-01-02';
    $this->getJson($slotsUrl)->assertOk()->assertJsonPath('data.slots.0.used', 0)
        ->assertJsonPath('data.slots.0.remaining', 1);
    $this->postJson('/api/registers', [...$payload, 'occupies_slot' => true])->assertCreated()
        ->assertJsonPath('data.occupies_slot', true);
    $this->getJson($slotsUrl)->assertOk()->assertJsonPath('data.slots.0.used', 1)
        ->assertJsonPath('data.slots.0.remaining', 0);
    $this->postJson('/api/registers', [...$payload, 'occupies_slot' => true])->assertStatus(400);
    $this->postJson('/api/registers', $payload)->assertCreated();
});

test('expired normal periods are rejected but future dates remain available', function () {
    $payload = slotOccupancyPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(null);
    $this->postJson('/api/registers', [...$payload, 'time_period' => 'am'])->assertStatus(400);
    $this->postJson('/api/registers', [...$payload, 'time_period' => 'am', 'visit_date' => '2035-01-03'])->assertCreated();
    Carbon::setTestNow('2035-01-02 18:00:00');
    $this->postJson('/api/registers', $payload)->assertStatus(400);
});

test('specified times and appointments cannot bypass missing schedules', function () {
    $payload = slotOccupancyPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(null);
    $this->postJson('/api/registers', [...$payload, 'occupies_slot' => true])->assertStatus(400);
    $this->postJson('/api/registers', [...$payload, 'register_type' => 'appointment'])->assertStatus(400);
});
