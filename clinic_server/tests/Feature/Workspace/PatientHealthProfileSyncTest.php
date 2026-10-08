<?php

use App\Models\System\User;
use App\Services\PatientHealthProfileService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function healthProfileVisit(array $history = []): array
{
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);
    $patientId = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '健康档案同步测试', 'gender' => 1, 'age' => 30,
        'phone' => '13900007777', 'past_history' => $history['past_history'] ?? null,
        'allergy_history' => $history['allergy_history'] ?? null,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    return [
        'patient_id' => $patientId, 'doctor_id' => $user->id,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $user->clinic_id)->value('id'),
        'complaint' => '主诉只保存在当次病历中',
    ];
}

test('saving and updating a visit synchronizes longitudinal history and derives real health tags', function () {
    $payload = healthProfileVisit();
    $response = $this->postJson('/api/visit-records', $payload + [
        'past_history' => '高血压病史5年', 'allergy_history' => '青霉素过敏',
    ]);
    $response->assertCreated()->assertJsonPath('data.patient.past_history', '高血压病史5年')
        ->assertJsonPath('data.patient.allergy_history', '青霉素过敏')
        ->assertJsonPath('data.patient.health_tags', ['过敏史', '既往史']);
    $visitId = $response->json('data.id');
    $this->putJson("/api/visit-records/$visitId", ['allergy_history' => '头孢过敏'])->assertOk()
        ->assertJsonPath('data.patient.allergy_history', '青霉素过敏；头孢过敏');
    $this->putJson("/api/visit-records/$visitId", ['allergy_history' => '头孢过敏'])->assertOk()
        ->assertJsonPath('data.patient.allergy_history', '青霉素过敏；头孢过敏');
    $this->getJson('/api/patients/'.$payload['patient_id'])->assertOk()
        ->assertJsonPath('data.patient.health_tags', ['过敏史', '既往史']);
    $this->assertDatabaseHas('patient_infos', ['id' => $payload['patient_id'], 'name' => '健康档案同步测试']);
});

test('empty and negative statements never erase established history', function () {
    $payload = healthProfileVisit(['past_history' => '高血压病史5年', 'allergy_history' => '青霉素过敏']);
    $response = $this->postJson('/api/visit-records', $payload + [
        'past_history' => '', 'allergy_history' => '否认药物过敏史',
    ]);
    $response->assertCreated()->assertJsonPath('data.patient.allergy_history', '青霉素过敏')
        ->assertJsonPath('data.patient.past_history', '高血压病史5年');
    $visitId = $response->json('data.id');
    $this->putJson("/api/visit-records/$visitId", ['past_history' => null, 'allergy_history' => ''])->assertOk()
        ->assertJsonPath('data.patient.health_tags', ['过敏史', '既往史']);
    $this->putJson("/api/visit-records/$visitId", ['complaint' => '更新主诉', 'diagnosis' => '待查'])->assertOk()
        ->assertJsonPath('data.patient.past_history', '高血压病史5年');
});

test('negative and uncertain information does not produce positive health tags', function () {
    foreach (['', '-', '无', '否认药物过敏史', '患者否认过敏史', '青霉素无过敏反应', '既往体健，未见明显异常', '不详', '疑似青霉素过敏，待确认'] as $text) {
        expect(PatientHealthProfileService::isPositiveHistory($text))->toBeFalse();
    }
    expect(PatientHealthProfileService::isPositiveHistory('青霉素过敏；否认其他药物过敏'))->toBeTrue();
    $payload = healthProfileVisit();
    $this->postJson('/api/visit-records', $payload + [
        'past_history' => '既往体健，未见明显异常', 'allergy_history' => '否认药物过敏史',
    ])->assertCreated()->assertJsonPath('data.patient.health_tags', []);
});

test('visit and archive updates roll back together if synchronization fails', function () {
    $payload = healthProfileVisit();
    $count = DB::table('patient_visit_records')->count();
    $this->mock(PatientHealthProfileService::class)->shouldReceive('sync')->once()->andThrow(new RuntimeException('同步失败测试'));
    $this->postJson('/api/visit-records', $payload + ['allergy_history' => '青霉素过敏'])->assertStatus(500);
    expect(DB::table('patient_visit_records')->count())->toBe($count);
    expect(DB::table('patient_infos')->where('id', $payload['patient_id'])->value('allergy_history'))->toBeNull();
});
