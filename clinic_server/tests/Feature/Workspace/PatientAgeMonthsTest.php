<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function patientAgeMonthsPayload(): array
{
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);

    return [
        'clinic_id' => $user->clinic_id, 'name' => '月龄保存测试', 'gender' => 1,
        'age' => 0, 'age_months' => 8, 'phone' => '13900008876',
    ];
}

test('patient age months survives creation reload update and clearing', function () {
    $id = $this->postJson('/api/patients', patientAgeMonthsPayload())->assertCreated()
        ->assertJsonPath('data.patient.age', 0)
        ->assertJsonPath('data.patient.age_months', 8)->json('data.patient.id');
    $this->getJson("/api/patients/{$id}")->assertOk()->assertJsonPath('data.patient.age_months', 8);
    $this->putJson("/api/patients/{$id}", [
        'age' => 1, 'age_months' => 2, 'birth_date' => '2025-08-10',
    ])->assertOk()
        ->assertJsonPath('data.patient.age_months', 2)
        ->assertJsonPath('data.patient.birth_date', '2025-08-10');
    $this->putJson("/api/patients/{$id}", ['age_months' => null])->assertOk()
        ->assertJsonPath('data.patient.age_months', null);
});

test('months outside zero to eleven are rejected', function () {
    $payload = patientAgeMonthsPayload();
    foreach ([-1, 12, 1.5] as $months) {
        $payload['age_months'] = $months;
        $this->postJson('/api/patients', $payload)->assertUnprocessable()
            ->assertJsonValidationErrors('age_months');
    }
});

test('existing patient payloads can omit months', function () {
    $payload = patientAgeMonthsPayload();
    unset($payload['age_months']);
    $this->postJson('/api/patients', $payload)->assertCreated()
        ->assertJsonPath('data.patient.age_months', null);
});
