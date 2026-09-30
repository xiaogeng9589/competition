<?php

use App\Services\Trace\FakeMashangfangxinClient;

test('fake trace client is deterministic and supports failure scenarios', function () {
    $client = new FakeMashangfangxinClient;

    $success = $client->submit('TRACE_UPLOAD', ['trace_code' => 'DEMO-001'], 'fixed-request-id');
    $same = $client->submit('TRACE_UPLOAD', ['trace_code' => 'DEMO-001'], 'fixed-request-id');
    $failed = $client->submit('TRACE_UPLOAD', ['trace_code' => 'FAIL-001'], 'failed-request-id');
    $timeout = $client->submit('TRACE_UPLOAD', ['trace_code' => 'TIMEOUT-001'], 'timeout-request-id');

    expect($success)->toBe($same)
        ->and($success['status'])->toBe('success')
        ->and($failed['status'])->toBe('failed')
        ->and($timeout['status'])->toBe('timeout');
});
