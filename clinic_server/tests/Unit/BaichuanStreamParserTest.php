<?php

use App\Support\BaichuanStreamParser;

function baichuanFrame(array $choice): string
{
    return 'data:'.json_encode(['choices' => [$choice]], JSON_UNESCAPED_UNICODE)."\r\n\r\n";
}

test('medical stream preserves UTF8 and fragmented thinking tags independently from answers', function () {
    $stream = baichuanFrame(['delta' => ['content' => '<thi']])
        .baichuanFrame(['delta' => ['content' => 'nk>分析摘要</th']])
        .baichuanFrame(['delta' => ['content' => 'ink>【诊断建议】待查']])
        .baichuanFrame(['delta' => [], 'finish_reason' => 'stop']).'data:[DONE]';
    $parser = new BaichuanStreamParser;
    $events = [];
    foreach (str_split($stream, 3) as $bytes) {
        array_push($events, ...$parser->push($bytes));
    }
    array_push($events, ...$parser->push('', true));
    expect(implode('', array_column($events, 'content')))->toBe('【诊断建议】待查')
        ->and(implode('', array_column($events, 'reasoning')))->toBe('分析摘要')
        ->and($parser->done)->toBeTrue()->and($parser->finishReason)->toBe('stop');
});

test('M3 Plus thinking states and grounding evidence survive the stream adapter', function () {
    $parser = new BaichuanStreamParser;
    $choice = ['delta' => [], 'thinking' => ['status' => 'in_progress', 'summary' => '检索中'],
        'grounding' => ['evidence' => [['ref_num' => 1, 'title' => '循证资料', 'url' => 'https://example.org']]]];
    $events = $parser->push(baichuanFrame($choice));
    expect($events[0]['thinking']['summary'])->toBe('检索中')
        ->and($events[1]['evidence'][0]['ref_num'])->toBe(1);
});

test('a broken or error stream is never treated as a completed answer', function () {
    $parser = new BaichuanStreamParser;
    $parser->push(baichuanFrame(['delta' => ['content' => '部分回答']]));
    expect($parser->done)->toBeFalse()->and($parser->finishReason)->toBeNull();
    expect(fn () => $parser->push("data: {\"error\":{\"message\":\"private upstream detail\"}}\n"))
        ->toThrow(RuntimeException::class, 'AI 服务返回错误');
});
