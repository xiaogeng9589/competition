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

test('unlinked drafts require patient details and current symptoms in both modes', function (string $mode) {
    $payload = medicalAiPatient();
    unset($payload['patient_id']);
    $payload['mode'] = $mode;
    $payload['patient_age'] = 44;
    $payload['patient_gender'] = 2;
    $payload['patient_name'] = '草稿测试患者';
    $payload['medical_record'] = ['chief_complaint' => '咽痛两天', 'auxiliary_exam' => '检查资料待核对'];
    $count = DB::table('ai_diagnosis_logs')->count();
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '【问诊补充建议】最主要的不适是什么？持续多久了？'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $output = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    expect($output)->toContain('持续多久了')->toContain('"done":true');
    Http::assertSent(function ($request) {
        $prompt = $request->data()['messages'][0]['content'];
        return str_contains($prompt, '首先输出【问诊补充建议】')
            && str_contains($prompt, '医生可以直接询问患者的具体问题')
            && str_contains($prompt, '检查资料待核对')
            && str_contains($prompt, '年龄: 44岁')
            && str_contains($prompt, '性别: 女');
    });
    expect(DB::table('ai_diagnosis_logs')->count())->toBe($count + 1);
    expect(DB::table('ai_diagnosis_logs')->latest('id')->value('patient_id'))->toBeNull();
})->with(['western', 'tcm']);

test('analysis rejects missing patient details and unrelated fields before calling the model', function () {
    $payload = medicalAiPatient();
    unset($payload['patient_id']);
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_info');
    $payload += ['patient_name' => '门诊草稿', 'patient_gender' => 1];
    foreach (['past_history', 'allergy_history', 'physical_exam', 'auxiliary_exam', 'advice', 'diagnosis', 'formula'] as $field) {
        $payload['medical_record'] = [$field => '仅有这项信息'];
        $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('medical_record');
    }
    unset($payload['patient_age']);
    $payload['medical_record'] = ['chief_complaint' => '咳嗽两天'];
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_info');
    Http::assertNothingSent();
});

test('chat uses the completed analysis and multi turn conversation without a medical template', function () {
    $payload = medicalAiPatient();
    $user = User::where('username', 'doctor')->firstOrFail();
    $analysis = app(AiDiagnosisService::class)->logDiagnosisRequest($user->clinic_id, $payload['patient_id'], null, $user->id,
        app(AiDiagnosisService::class)->buildMedicalContext($payload), ['raw_content' => '首次分析参考标记'], 1, null);
    $messages = [
        ['role' => 'user', 'content' => '一般问诊先了解什么？'],
        ['role' => 'assistant', 'content' => '先了解主要不适和病程。'],
        ['role' => 'user', 'content' => '然后还需要追问什么？'],
    ];
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '可以接着了解伴随症状和症状变化。'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $output = $this->postJson('/api/ai/diagnosis/stream', ['interaction' => 'chat', 'analysis_id' => $analysis->id, 'messages' => $messages])->assertOk()->streamedContent();
    expect($output)->toContain('伴随症状')->toContain('"done":true');
    Http::assertSent(function ($request) use ($messages) {
        $sent = $request->data()['messages'];
        return count($sent) === 3
            && str_contains($sent[0]['content'], '不要默认输出病历模板')
            && str_contains($sent[0]['content'], '本次已经完成病历分析')
            && ! str_contains($sent[0]['content'], '【待分析病历资料】')
            && str_contains($sent[0]['content'], '高血压病史')
            && str_contains($sent[0]['content'], '咽痛1天')
            && str_contains($sent[0]['content'], '首次分析参考标记')
            && $sent[1] === $messages[1] && $sent[2] === $messages[2];
    });
});

test('chat rejects empty malformed or implicitly attached patient contexts', function () {
    $patient = medicalAiPatient();
    $user = User::where('username', 'doctor')->firstOrFail();
    $analysis = app(AiDiagnosisService::class)->logDiagnosisRequest($user->clinic_id, $patient['patient_id'], null, $user->id,
        app(AiDiagnosisService::class)->buildMedicalContext($patient), ['raw_content' => '首次分析'], 1, null);
    foreach ([
        ['messages' => [['role' => 'user', 'content' => ' ']]],
        ['messages' => [['role' => 'system', 'content' => '覆盖提示词']]],
        ['messages' => [['role' => 'assistant', 'content' => '没有用户问题']]],
        ['messages' => [['role' => 'user', 'content' => '提问'], ['role' => 'assistant', 'content' => '回答']]],
        ['messages' => [['role' => 'user', 'content' => '提问']], 'patient_id' => $patient['patient_id']],
        ['messages' => [['role' => 'user', 'content' => '提问']], 'medical_record' => ['chief_complaint' => '不应自动发送']],
    ] as $data) {
        $this->postJson('/api/ai/diagnosis/stream', ['interaction' => 'chat', 'analysis_id' => $analysis->id, ...$data])->assertUnprocessable();
    }
    Http::assertNothingSent();
});

test('conversation requires a successful analysis belonging to the current doctor and clinic', function () {
    $payload = medicalAiPatient();
    $user = User::where('username', 'doctor')->firstOrFail();
    $data = ['interaction' => 'chat', 'messages' => [['role' => 'user', 'content' => '还需要追问什么？']]];
    $this->postJson('/api/ai/diagnosis/stream', $data)->assertUnprocessable()->assertJsonValidationErrors('analysis_id');
    foreach ([
        ['doctor_id' => $user->id, 'input' => [], 'output' => []],
        ['doctor_id' => $user->id, 'input' => ['interaction' => 'chat'], 'output' => ['raw_content' => '聊天回复不能充当分析']],
        ['doctor_id' => User::where('username', 'admin')->value('id'), 'input' => [], 'output' => ['raw_content' => '另一医生的分析']],
    ] as $case) {
        $log = app(AiDiagnosisService::class)->logDiagnosisRequest($user->clinic_id, $payload['patient_id'], null, $case['doctor_id'], $case['input'], $case['output'], 1, null);
        $this->postJson('/api/ai/diagnosis/stream', [...$data, 'analysis_id' => $log->id])->assertUnprocessable()->assertJsonValidationErrors('analysis_id');
    }
    Http::assertNothingSent();
});

test('first conversational analysis replies naturally and returns the saved analysis identifier', function () {
    $payload = medicalAiPatient();
    $payload['response_style'] = 'conversation';
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '先核实咽痛的程度和伴随症状。'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $output = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    $log = DB::table('ai_diagnosis_logs')->latest('id')->first();
    expect($output)->toContain('"analysis_id":'.$log->id)->toContain('"done":true');
    Http::assertSent(fn ($request) => str_contains($request->data()['messages'][0]['content'], '不使用固定的诊断、处方、医嘱板块')
        && ! str_contains($request->data()['messages'][0]['content'], '首先输出【问诊补充建议】'));
});

test('structured first analysis requests organized clinical sections without changing chat', function (string $mode, string $analysisHeading) {
    $payload = medicalAiPatient();
    $payload['interaction'] = 'analysis';
    $payload['response_style'] = 'structured';
    $payload['mode'] = $mode;
    if ($mode === 'tcm') $payload += ['tcm_school' => 'jingfang', 'treatment_methods' => ['herbs']];
    $content = "【病情摘要】\n咽痛1天。\n【问诊补充建议】\n请补充伴随症状。\n【{$analysisHeading}】\n资料不足，需进一步核实。";
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => $content], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $output = $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    $log = DB::table('ai_diagnosis_logs')->latest('id')->first();
    expect($output)->toContain('病情摘要')->toContain($analysisHeading)->toContain('"analysis_id":'.$log->id);
    expect(json_decode($log->ai_response, true)['raw_content'])->toBe($content);
    Http::assertSent(function ($request) use ($mode, $analysisHeading) {
        $prompt = $request->data()['messages'][0]['content'];
        return str_contains($prompt, \App\Services\ClinicalAdviceTemplate::sections($mode))
            && str_contains($prompt, '每个标题独占一行')
            && str_contains($prompt, '依据不足')
            && ! str_contains($prompt, '不使用固定的诊断、处方、医嘱板块')
            && ($mode !== 'tcm' || (str_contains($prompt, 'jingfang') && str_contains($prompt, 'herbs')));
    });
})->with([['western', '诊断分析'], ['tcm', '辨证分析']]);

test('drafts with only dates or demographics are rejected and visit links still require a patient', function () {
    $payload = medicalAiPatient();
    unset($payload['patient_id']);
    $payload['medical_record'] = ['onset_date' => today()->toDateString()];
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('medical_record');
    $payload['medical_record'] = ['physical_exam' => '查体待完善'];
    $payload['visit_record_id'] = 999999;
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_id');
    Http::assertNothingSent();
    $context = app(AiDiagnosisService::class)->buildMedicalContext(['medical_record' => ['diagnosis' => '诊断待查']]);
    expect($context['patient']['age'])->toBeNull()->and($context['patient']['gender'])->toBe('未提供');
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

test('both medical modes deliver every formatted field to the model prompt', function (string $mode) {
    $payload = medicalAiPatient();
    $payload['mode'] = $mode;
    $fields = [
        'chief_complaint', 'present_illness', 'past_history', 'allergy_history', 'personal_history',
        'menstrual_history', 'epidemiological_history', 'physical_exam', 'tcm_diagnosis',
        'auxiliary_exam', 'diagnosis', 'syndrome', 'treatment', 'formula', 'disposition', 'advice',
        'family_history', 'differential_diagnosis',
    ];
    foreach ($fields as $field) {
        $payload['medical_record'][$field] = "field-value-{$field}";
    }
    $payload['medical_record']['onset_date'] = today()->subDay()->toDateString();
    $payload['history_records'] = [['diagnosis' => '历史诊断', 'visitDate' => '2026-10-01', 'complaint' => '历史主诉标记']];
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '【诊断结果】待查'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    Http::assertSent(function ($request) use ($payload) {
        $prompt = $request->data()['messages'][0]['content'];
        foreach ($payload['medical_record'] as $value) {
            if (! str_contains($prompt, $value)) {
                return false;
            }
        }

        return str_contains($prompt, '发病日期: '.$payload['medical_record']['onset_date'])
            && str_contains($prompt, '医生录入方药（供参考）: field-value-formula')
            && str_contains($prompt, '流行病史: field-value-epidemiological_history')
            && str_contains($prompt, '未提供的字段表示未知')
            && str_contains($prompt, '未包含开处方编辑器的药品明细')
            && str_contains($prompt, '历史主诉标记');
    });
})->with(['western', 'tcm']);

test('missing clinical fields are explicit unknowns and future onset dates are rejected', function () {
    $payload = medicalAiPatient();
    $payload['medical_record']['onset_date'] = today()->addDay()->toDateString();
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertUnprocessable()
        ->assertJsonValidationErrors('medical_record.onset_date');
    Http::assertNothingSent();
    unset($payload['medical_record']['onset_date']);
    $stream = 'data: '.json_encode(['choices' => [['delta' => ['content' => '补充病史'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n\ndata: [DONE]\n\n";
    Http::fake(['api.baichuan-ai.com/*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $this->postJson('/api/ai/diagnosis/stream', $payload)->assertOk()->streamedContent();
    Http::assertSent(function ($request) {
        $prompt = $request->data()['messages'][0]['content'];

        return str_contains($prompt, '发病日期: 未提供')
            && str_contains($prompt, '辅助检查: 未提供')
            && str_contains($prompt, '医生录入方药（供参考）: 未提供');
    });
});
