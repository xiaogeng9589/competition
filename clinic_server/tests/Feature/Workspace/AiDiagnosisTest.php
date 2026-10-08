<?php

use App\Models\System\User;
use App\Services\AiDiagnosisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config(['services.baichuan.api_key' => 'fake-medical-key', 'services.baichuan.base_url' => 'https://api.baichuan-ai.com/v1']);
    Http::preventStrayRequests();
});

function medicalAiPatient(): array
{
    $user = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($user);
    $id = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '医疗模型联调测试', 'gender' => 1, 'age' => 30,
        'phone' => '13900008888', 'past_history' => '高血压病史', 'allergy_history' => '青霉素过敏',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return ['patient_id' => $id, 'patient_age' => 0, 'medical_record' => ['present_illness' => '咽痛1天']];
}

test('medical endpoint uses M3 Plus expert streaming and preserves complete clinical input', function () {
    $payload = medicalAiPatient();
    $payload['medical_record'] += ['syndrome' => '辨证待完善', 'pregnancy_info' => '孕周待确认'];
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '【问诊补充建议】请补充查体'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $response = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk();
    $output = $response->streamedContent();
    expect($output)->toContain('请补充查体')->toContain('"done":true');
    Http::assertSent(function ($request) {
        $body = $request->data();

        return $body['model'] === 'Baichuan-M3-Plus' && $body['stream'] === true
            && $body['metadata']['output_style'] === 'expert' && ! isset($body['thinking'])
            && count($body['messages']) === 1 && $body['messages'][0]['role'] === 'user'
            && str_contains($body['messages'][0]['content'], '辨证待完善')
            && str_contains($body['messages'][0]['content'], '孕周待确认')
            && str_contains($body['messages'][0]['content'], '0岁')
            && str_contains($body['messages'][0]['content'], '高血压病史')
            && str_contains($body['messages'][0]['content'], '青霉素过敏');
    });
});

test('upstream authorization errors are actionable without exposing upstream secrets', function () {
    $payload = medicalAiPatient();
    Http::fake(['api.baichuan-ai.com/*' => Http::response(['error' => ['message' => 'sk-private-detail']], 403)]);
    $output = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    expect($output)->toContain('未开通 M3-Plus')->not->toContain('sk-private-detail')->not->toContain('"done":true');
});

test('partial and reasoning only medical outputs do not emit success', function () {
    $payload = medicalAiPatient();
    foreach ([['content' => '部分结果'], ['reasoning_content' => '仅思考内容']] as $delta) {
        $stream = 'data: '.json_encode(['choices' => [['delta' => $delta]]], JSON_UNESCAPED_UNICODE)."\n\n";
        Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
        $output = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
        expect($output)->toContain('"error":')->not->toContain('"done":true');
    }
});

test('medical API rejects missing history, deleted patients and foreign clinic patients before calling AI', function () {
    $payload = medicalAiPatient();
    $this->postJson('/api/ai/diagnosis/stream', [...$payload, 'medical_record' => ['chief_complaint' => ' ']])->assertUnprocessable();
    DB::table('patient_infos')->where('id', $payload['patient_id'])->update(['deleted_at' => now()]);
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_id');
    $clinic = App\Models\Clinic\ClinicInfo::findOrFail(User::where('username', 'doctor')->value('clinic_id'))->replicate();
    $clinic->name = 'AI隔离验证诊所';
    $clinic->clinic_code = 'AI-QA-'.Illuminate\Support\Str::random(8);
    $clinic->save();
    $foreignClinic = $clinic->id;
    DB::table('patient_infos')->where('id', $payload['patient_id'])->update(['clinic_id' => $foreignClinic, 'deleted_at' => null]);
    $this->postJson('/api/ai/diagnosis/generate', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_id');
    Http::assertNothingSent();
});

test('unconfigured providers never advertise credentials', function () {
    config(['services.baichuan.api_key' => '']);
    $providers = AiDiagnosisService::getProviders();
    expect($providers[0]['configured'])->toBeFalse()->and($providers[0]['key'])->toBe('baichuan_m3_plus')
        ->and(array_key_exists('api_key', $providers[0]))->toBeFalse();
});
