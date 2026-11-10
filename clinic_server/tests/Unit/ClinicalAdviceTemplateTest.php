<?php

use App\Services\AiDiagnosisService;

test('clinical generation carries mode specific advice and safety in every analysis style', function (string $mode, string $style) {
    $service = (new ReflectionClass(AiDiagnosisService::class))->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($service, 'buildSystemPrompt');
    $prompt = $method->invoke($service, [
        'mode' => $mode, 'response_style' => $style,
        'treatment_methods' => ['herbs'], 'herb_count_range' => '6-12',
    ]);
    expect($prompt)->toContain('十八反、十九畏')
        ->toContain('资料不全，无法完成核对')
        ->toContain('尚未完成独立规则审方')
        ->toContain('不等于无')
        ->toContain('不能仅凭高热、脓痰或白细胞升高判定细菌感染');
    if ($style === 'structured') {
        expect($prompt)->toContain('【治疗方法】')->toContain('【医嘱】')
            ->toContain('【用药风险核对】')
            ->toContain($mode === 'tcm' ? '【中药处方】' : '【药品建议】');
    }
})->with(['western', 'tcm'])->with(['structured', 'conversation', '']);
