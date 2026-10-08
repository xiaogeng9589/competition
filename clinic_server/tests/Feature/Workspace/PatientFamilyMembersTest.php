<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function familyTestPatient(int $clinicId, string $name): int
{
    return DB::table('patient_infos')->insertGetId([
        'clinic_id' => $clinicId, 'name' => $name, 'gender' => 1, 'age' => 30,
        'phone' => '13900001111', 'created_at' => now(), 'updated_at' => now(),
    ]);
}

test('family members persist and can be removed without changing the patient profile', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $owner = familyTestPatient($user->clinic_id, '家庭关联测试患者');
    $member = familyTestPatient($user->clinic_id, '家庭关联测试成员');
    $response = $this->putJson("/api/patients/$owner", ['family_members' => [
        ['patient_id' => $member, 'relationship' => '配偶'],
    ]]);
    $response->assertOk()->assertJsonPath('data.patient.family_members.0.patient_id', $member)
        ->assertJsonPath('data.patient.family_members.0.name', '家庭关联测试成员');
    $this->getJson("/api/patients/$owner")->assertOk()
        ->assertJsonPath('data.patient.family_members.0.relationship', '配偶');
    $this->putJson("/api/patients/$owner", ['family_members' => []])->assertOk()
        ->assertJsonPath('data.patient.family_members', []);
    $this->assertDatabaseHas('patient_infos', ['id' => $owner, 'name' => '家庭关联测试患者', 'phone' => '13900001111']);
});

test('family links reject self, duplicates, deleted patients and patients from another clinic', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $owner = familyTestPatient($user->clinic_id, '家庭校验测试');
    $member = familyTestPatient($user->clinic_id, '重复成员');
    $deleted = familyTestPatient($user->clinic_id, '已删除成员');
    DB::table('patient_infos')->where('id', $deleted)->update(['deleted_at' => now()]);
    $clinic = (array) DB::table('clinic_infos')->where('id', $user->clinic_id)->first();
    unset($clinic['id']);
    $clinic['clinic_code'] = 'FAMILY-TEST-OTHER';
    $clinic['name'] = '家庭隔离测试诊所';
    $otherClinic = DB::table('clinic_infos')->insertGetId($clinic);
    $foreign = familyTestPatient($otherClinic, '其他诊所成员');
    foreach ([$owner, $deleted, $foreign] as $invalid) {
        $this->putJson("/api/patients/$owner", ['family_members' => [
            ['patient_id' => $invalid, 'relationship' => '配偶'],
        ]])->assertUnprocessable();
    }
    $this->putJson("/api/patients/$owner", ['family_members' => [
        ['patient_id' => $member, 'relationship' => '配偶'],
        ['patient_id' => $member, 'relationship' => '其他'],
    ]])->assertUnprocessable();
    expect(DB::table('patient_infos')->where('id', $owner)->value('family_members'))->toBeNull();
    $this->putJson("/api/patients/$foreign", ['family_members' => []])->assertStatus(400)->assertJsonPath('code', 404);
});
