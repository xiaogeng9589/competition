<?php

use App\Models\Drug\DrugInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PrescriptionOrder;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function instructionPrescriptionPayload(User $user): array
{
    $visit = PatientVisitRecord::where('clinic_id', $user->clinic_id)->firstOrFail();
    $drug = DrugInfo::where('clinic_id', $user->clinic_id)->where('status', 1)->firstOrFail();

    return ['visit_id' => $visit->id, 'drug_items' => [[
        'drug_id' => $drug->id, 'spec' => '测试规格', 'dosage' => 0.5,
        'unit' => $drug->unit ?: '盒', 'frequency' => '每日两次', 'course' => 3,
        'quantity' => 2, 'group_no' => 2, 'usage' => '口服',
        'dosage_unit' => 'g', 'remark' => '测试处方备注',
    ]]];
}

test('prescription group and instructions survive creation and detail reload', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $response = $this->postJson('/api/prescriptions', instructionPrescriptionPayload($user))->assertCreated();
    $id = $response->json('data.id');
    $this->getJson("/api/prescriptions/{$id}")->assertOk()
        ->assertJsonPath('data.drug_items.0.group_no', 2)
        ->assertJsonPath('data.drug_items.0.usage', '口服')
        ->assertJsonPath('data.drug_items.0.dosage_unit', 'g')
        ->assertJsonPath('data.drug_items.0.remark', '测试处方备注')
        ->assertJsonPath('data.drug_items.0.quantity', '2.00');
});

test('legacy prescription payload works without optional grouping fields', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $payload = instructionPrescriptionPayload($user);
    foreach (['group_no', 'usage', 'dosage_unit', 'remark'] as $key) {
        unset($payload['drug_items'][0][$key]);
    }
    $this->postJson('/api/prescriptions', $payload)->assertCreated()
        ->assertJsonPath('data.drug_items.0.group_no', null);
});

test('invalid group or oversized notes cannot create a prescription', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $payload = instructionPrescriptionPayload($user);
    $payload['drug_items'][0]['group_no'] = 100;
    $payload['drug_items'][0]['remark'] = str_repeat('x', 201);
    $count = PrescriptionOrder::count();
    $this->postJson('/api/prescriptions', $payload)->assertUnprocessable()
        ->assertJsonValidationErrors(['drug_items.0.group_no', 'drug_items.0.remark']);
    expect(PrescriptionOrder::count())->toBe($count);
});


test('infusion rate and skin test survive prescription reload', function (string $skinTest) {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $payload = instructionPrescriptionPayload($user);
    $payload['drug_items'][0]['usage'] = '静脉滴注';
    $payload['drug_items'][0]['drop_rate'] = '60 滴/分钟';
    $payload['drug_items'][0]['skin_test'] = $skinTest;
    $response = $this->postJson('/api/prescriptions', $payload)->assertCreated();
    $id = $response->json('data.id');
    $this->getJson("/api/prescriptions/{$id}")->assertOk()
        ->assertJsonPath('data.drug_items.0.drop_rate', '60 滴/分钟')
        ->assertJsonPath('data.drug_items.0.skin_test', $skinTest);
})->with(['阴性', '续用']);
