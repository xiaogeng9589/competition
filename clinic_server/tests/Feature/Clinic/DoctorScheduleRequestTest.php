<?php

use App\Models\System\User;
use App\Services\EmployeeScheduleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('doctor schedule requests only become bookable after organization approval', function () {
    $doctor = DB::table('user_clinics as uc')
        ->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->join('users as u', 'u.id', '=', 'uc.user_id')
        ->join('clinic_infos as c', 'c.id', '=', 'uc.clinic_id')
        ->whereIn('r.code', ['DOCTOR', 'DOCTOR_TCM', 'DOCTOR_ADMIN'])
        ->where('uc.status', 1)->where('u.status', 1)
        ->whereNull('uc.deleted_at')
        ->select('uc.user_id', 'uc.clinic_id', 'c.organization_id')
        ->first();
    if (! $doctor) {
        $this->markTestSkipped('需要医生账号');
    }
    $manager = DB::table('organization_members as m')
        ->join('users as u', 'u.id', '=', 'm.user_id')
        ->where('m.organization_id', $doctor->organization_id)
        ->whereIn('m.role_code', ['ORG_ADMIN', 'ORG_OWNER'])
        ->where('m.status', 1)->where('u.status', 1)->whereNull('m.deleted_at')
        ->value('m.user_id');
    if (! $manager) {
        $this->markTestSkipped('需要组织管理员账号');
    }
    DB::table('user_clinics')->where('user_id', $manager)->update(['status' => 0]);

    $date = '2090-01-10';
    $rejectedDate = '2090-01-11';
    $doctorHeaders = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $doctor->clinic_id];
    $managerHeaders = ['X-Workspace-Type' => 'organization', 'X-Workspace-Id' => (string) $doctor->organization_id];
    Sanctum::actingAs(User::findOrFail($doctor->user_id));
    $id = $this->withHeaders($doctorHeaders)->postJson('/api/doctor-schedule-requests/mine', [
        'schedule_date' => $date, 'status' => 1, 'am_start' => '08:00', 'am_end' => '12:00',
    ])->assertOk()->json('data.id');
    expect(DB::table('employee_temp_schedules')->where('clinic_id', $doctor->clinic_id)
        ->where('doctor_id', $doctor->user_id)->whereDate('schedule_date', $date)->exists())->toBeFalse();

    Sanctum::actingAs(User::findOrFail($manager));
    $this->withHeaders($managerHeaders)->postJson("/api/doctor-schedule-requests/{$id}/review", [
        'decision' => 'approved',
    ])->assertOk();
    expect(app(EmployeeScheduleService::class)->canBookAtDateTime(
        (int) $doctor->clinic_id, (int) $doctor->user_id, $date.' 09:00:00'
    ))->toBeTrue();
    $this->withHeaders($managerHeaders)->postJson("/api/doctor-schedule-requests/{$id}/review", [
        'decision' => 'approved',
    ])->assertUnprocessable();

    Sanctum::actingAs(User::findOrFail($doctor->user_id));
    $rejectedId = $this->withHeaders($doctorHeaders)->postJson('/api/doctor-schedule-requests/mine', [
        'schedule_date' => $rejectedDate, 'status' => 3,
    ])->assertOk()->json('data.id');
    Sanctum::actingAs(User::findOrFail($manager));
    $this->withHeaders($managerHeaders)->postJson("/api/doctor-schedule-requests/{$rejectedId}/review", [
        'decision' => 'rejected', 'note' => '调整日期',
    ])->assertOk();
    expect(DB::table('employee_temp_schedules')->where('clinic_id', $doctor->clinic_id)
        ->where('doctor_id', $doctor->user_id)->whereDate('schedule_date', $rejectedDate)->exists())->toBeFalse();
});
