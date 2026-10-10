<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function medicalFormatVisitPayload(): array
{
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);
    $patientId = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '问诊格式测试', 'gender' => 1, 'age' => 30,
        'phone' => '13900007776', 'created_at' => now(), 'updated_at' => now(),
    ]);

    return [
        'patient_id' => $patientId,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $user->clinic_id)->value('id'),
        'doctor_id' => $user->id,
        'complaint' => '格式保存测试', 'template_type' => 'dental',
        'record_format' => [
            'enabled_fields' => ['chiefComplaint' => true, 'diagnosis' => true, 'oralExamination' => true, 'treatment' => false],
            'fields' => ['onsetDate' => '2026-10-09', 'oralExamination' => '口腔检查记录', 'disposition' => '处置记录', 'formula' => '方药格式记录'],
        ],
    ];
}

test('visit format and extra fields survive creation update and reload', function () {
    $payload = medicalFormatVisitPayload();
    $id = $this->postJson('/api/visit-records', $payload)->assertCreated()
        ->assertJsonPath('data.template_type', 'dental')
        ->assertJsonPath('data.record_format.fields.oralExamination', '口腔检查记录')
        ->assertJsonPath('data.record_format.fields.formula', '方药格式记录')
        ->json('data.id');
    $format = $payload['record_format'];
    $format['enabled_fields']['oralExamination'] = false;
    $format['fields']['menstrualHistory'] = '扩展病史记录';
    $format['enabled_fields']['formula'] = false;
    $this->putJson("/api/visit-records/{$id}", ['record_format' => $format])->assertOk();
    $this->getJson("/api/visit-records/{$id}")->assertOk()
        ->assertJsonPath('data.record_format.enabled_fields.oralExamination', false)
        ->assertJsonPath('data.record_format.fields.oralExamination', '口腔检查记录')
        ->assertJsonPath('data.record_format.fields.menstrualHistory', '扩展病史记录');
    $this->getJson("/api/visit-records/{$id}")->assertOk()
        ->assertJsonPath('data.record_format.enabled_fields.formula', false)
        ->assertJsonPath('data.record_format.fields.formula', '方药格式记录');
});

test('invalid format keys dates and required-field toggles are rejected', function () {
    $payload = medicalFormatVisitPayload();
    $payload['record_format']['enabled_fields']['diagnosis'] = false;
    $payload['record_format']['fields']['onsetDate'] = '2026-99-99';
    $payload['record_format']['fields']['unknown'] = '不支持的项目';
    $this->postJson('/api/visit-records', $payload)->assertUnprocessable()
        ->assertJsonValidationErrors([
            'record_format.enabled_fields.diagnosis', 'record_format.fields.onsetDate', 'record_format.fields',
        ]);
});

test('legacy visit payload remains valid without a format snapshot', function () {
    $payload = medicalFormatVisitPayload();
    unset($payload['record_format']);
    $payload['template_type'] = 'western';
    $this->postJson('/api/visit-records', $payload)->assertCreated()
        ->assertJsonPath('data.record_format', null);
});

test('onset dates allow past and today but reject future dates on create and update', function (int $days) {
    $this->travelTo(\Carbon\Carbon::parse('2026-10-10 23:59:00', 'Asia/Shanghai'));
    $payload = medicalFormatVisitPayload();
    $payload['record_format']['fields']['onsetDate'] = today()->addDays($days)->toDateString();

    $response = $this->postJson('/api/visit-records', $payload);
    if ($days > 0) {
        $response->assertUnprocessable()->assertJsonValidationErrors('record_format.fields.onsetDate');
    } else {
        $response->assertCreated()->assertJsonPath('data.record_format.fields.onsetDate', $payload['record_format']['fields']['onsetDate']);
    }

    $validPayload = $payload;
    $validPayload['record_format']['fields']['onsetDate'] = today()->toDateString();
    $id = $this->postJson('/api/visit-records', $validPayload)->assertCreated()->json('data.id');
    $update = $this->putJson("/api/visit-records/{$id}", ['record_format' => $payload['record_format']]);
    if ($days > 0) {
        $update->assertUnprocessable()->assertJsonValidationErrors('record_format.fields.onsetDate');
        $this->getJson("/api/visit-records/{$id}")->assertOk()
            ->assertJsonPath('data.record_format.fields.onsetDate', today()->toDateString());
    } else {
        $update->assertOk()->assertJsonPath('data.record_format.fields.onsetDate', $payload['record_format']['fields']['onsetDate']);
    }
})->with([-1, 0, 1]);
