<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function followUpPatient(int $clinicId): int
{
    return DB::table('patient_infos')->insertGetId(['clinic_id' => $clinicId, 'name' => '随访测试患者', 'gender' => 1, 'age' => 30, 'phone' => '13900009991', 'created_at' => now(), 'updated_at' => now()]);
}

function followUpInput(): array
{
    return ['title' => '测试随访', 'scheduled_date' => now()->addDay()->toDateString(), 'method' => '电话', 'content' => '确认复诊安排'];
}

test('follow up persists per patient and completion requires a result and is immutable', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $patient = followUpPatient($user->clinic_id);
    $other = followUpPatient($user->clinic_id);
    $created = $this->postJson("/api/patients/$patient/follow-ups", followUpInput())->assertCreated()->assertJsonPath('data.plan.status', 'pending');
    $id = $created->json('data.plan.id');
    $this->getJson("/api/patients/$patient/follow-ups")->assertOk()->assertJsonCount(1, 'data.list');
    $this->getJson("/api/patients/$other/follow-ups")->assertOk()->assertJsonCount(0, 'data.list');
    $this->putJson("/api/patients/$other/follow-ups/$id/complete", ['result' => '不应保存'])->assertNotFound();
    $this->putJson("/api/patients/$patient/follow-ups/$id/complete", ['result' => ' '])->assertUnprocessable();
    $this->putJson("/api/patients/$patient/follow-ups/$id/complete", ['result' => '已确认安排'])->assertOk()->assertJsonPath('data.plan.status', 'completed')->assertJsonPath('data.plan.result', '已确认安排');
    $this->putJson("/api/patients/$patient/follow-ups/$id/complete", ['result' => '重复覆盖'])->assertConflict();
    $this->assertDatabaseHas('patient_follow_ups', ['id' => $id, 'result' => '已确认安排', 'completed_by' => $user->id]);
    $this->postJson("/api/patients/$patient/follow-ups", [...followUpInput(), 'scheduled_date' => now()->subDay()->toDateString()])->assertUnprocessable();
});

test('follow up rejects foreign clinic and deleted patients', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $clinic = (array) DB::table('clinic_infos')->where('id', $user->clinic_id)->first();
    unset($clinic['id']);
    $clinic['clinic_code'] = 'FOLLOW-UP-TEST-OTHER';
    $otherClinic = DB::table('clinic_infos')->insertGetId($clinic);
    $foreign = followUpPatient($otherClinic);
    $deleted = followUpPatient($user->clinic_id);
    DB::table('patient_infos')->where('id', $deleted)->update(['deleted_at' => now()]);
    foreach ([$foreign, $deleted] as $patient) {
        $this->getJson("/api/patients/$patient/follow-ups")->assertNotFound();
        $this->postJson("/api/patients/$patient/follow-ups", followUpInput())->assertNotFound();
    }
});

test('seeding preserves completed follow ups and does not duplicate plans', function () {
    $this->seed(\Database\Seeders\PatientFollowUpDemoSeeder::class);
    $plan = \App\Models\Patient\PatientFollowUp::where('title', '诊后情况回访（演示）')->firstOrFail();
    $plan->update(['status' => 'completed', 'result' => '测试登记结果', 'completed_at' => now()]);
    $count = \App\Models\Patient\PatientFollowUp::count();
    $this->seed(\Database\Seeders\PatientFollowUpDemoSeeder::class);
    expect(\App\Models\Patient\PatientFollowUp::count())->toBe($count);
    expect($plan->fresh()->result)->toBe('测试登记结果');
});

test('patient view permission allows reading but cannot create or complete follow ups', function () {
    $user = User::where('username', 'doctor')->firstOrFail();
    $roleId = DB::table('user_clinics')->where('user_id', $user->id)->where('clinic_id', $user->clinic_id)->value('role_id');
    $permissionId = DB::table('permissions')->where('code', 'PATIENT_EDIT')->value('id');
    DB::table('role_permissions')->where('role_id', $roleId)->where('perm_id', $permissionId)->delete();
    Sanctum::actingAs($user);
    $patient = followUpPatient($user->clinic_id);
    $this->getJson("/api/patients/$patient/follow-ups")->assertOk();
    $this->postJson("/api/patients/$patient/follow-ups", followUpInput())->assertForbidden();
    $this->putJson("/api/patients/$patient/follow-ups/1/complete", ['result' => '不应保存'])->assertForbidden();
});
