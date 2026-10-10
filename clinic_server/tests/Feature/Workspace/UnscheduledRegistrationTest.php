<?php

use App\Jobs\BroadcastRegisterUpdateJob;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\System\User;
use App\Services\EmployeeScheduleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function unscheduledRegistrationPayload(): array
{
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);
    Queue::fake([BroadcastRegisterUpdateJob::class]);
    $patientId = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '无排班挂号测试', 'gender' => 1,
        'age' => 30, 'phone' => '13900007787', 'created_at' => now(), 'updated_at' => now(),
    ]);

    return [
        'patient_id' => $patientId, 'doctor_id' => $user->id,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $user->clinic_id)->value('id'),
        'register_type' => 'register', 'visit_kind' => '初诊', 'fee' => 10,
        'visit_date' => '2035-01-02', 'time_period' => 'pm', 'visit_time' => '14:25',
    ];
}

test('onsite registration without a schedule creates a normal waiting record', function () {
    $payload = unscheduledRegistrationPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(null);
    $id = $this->postJson('/api/registers', $payload)->assertCreated()
        ->assertJsonPath('data.status', 1)->assertJsonPath('data.visit_time', '14:25')
        ->assertJsonPath('data.time_period', 'pm')->json('data.id');
    $this->assertDatabaseHas('register_records', [
        'id' => $id, 'patient_id' => $payload['patient_id'], 'doctor_id' => $payload['doctor_id'],
        'visit_date' => '2035-01-02', 'register_type' => 'register', 'status' => 1,
    ]);
    $this->getJson("/api/registers/{$id}")->assertOk()->assertJsonPath('data.id', $id);
});

test('onsite registration is permitted when the schedule is inactive', function () {
    $payload = unscheduledRegistrationPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(['status' => 0]);
    $this->postJson('/api/registers', $payload)->assertCreated()->assertJsonPath('data.status', 1);
});

test('appointments still require a schedule', function () {
    $payload = unscheduledRegistrationPayload();
    $payload['register_type'] = 'appointment';
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(null);
    $this->postJson('/api/registers', $payload)->assertStatus(400);
    $this->assertDatabaseMissing('register_records', ['patient_id' => $payload['patient_id']]);
});

test('an active schedule with no working periods allows onsite registration', function () {
    $payload = unscheduledRegistrationPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn(['status' => 1]);
    $this->postJson('/api/registers', $payload)->assertCreated()->assertJsonPath('data.status', 1);
});

test('scheduled registration still respects the period quota', function () {
    $payload = unscheduledRegistrationPayload();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->andReturn([
        'status' => 1, 'pm_start' => '14:00', 'pm_end' => '18:00',
        'shift_details' => ['pm' => ['quota' => 0]],
    ]);
    $this->postJson('/api/registers', $payload)->assertStatus(400);
    $this->assertDatabaseMissing('register_records', ['patient_id' => $payload['patient_id']]);
});

test('without schedules a supplied department cannot bypass clinic doctor membership', function () {
    $payload = unscheduledRegistrationPayload();
    DeptDoctorRelation::where('doctor_id', $payload['doctor_id'])->delete();
    $this->mock(EmployeeScheduleService::class)->shouldReceive('getMergedScheduleForDate')->zeroOrMoreTimes()->andReturn(null);
    $this->postJson('/api/registers', $payload)->assertStatus(400);
    $this->assertDatabaseMissing('register_records', ['patient_id' => $payload['patient_id']]);
});
