<?php

namespace App\Services\Trace;

use App\Contracts\TracePlatformClient;

class FakeMashangfangxinClient implements TracePlatformClient
{
    public function submit(string $transactionCode, array $payload, string $requestId): array
    {
        $encoded = strtoupper(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $status = str_contains($encoded, 'TIMEOUT') ? 'timeout' : (str_contains($encoded, 'FAIL') ? 'failed' : 'success');
        $elapsed = 40 + (hexdec(substr(hash('sha256', $requestId), 0, 4)) % 180);

        return [
            'success' => $status === 'success',
            'status' => $status,
            'code' => $status === 'success' ? '0000' : ($status === 'timeout' ? 'MOCK_TIMEOUT' : 'MOCK_REJECTED'),
            'message' => $status === 'success' ? '假平台受理成功' : ($status === 'timeout' ? '假平台模拟超时' : '假平台模拟拒绝'),
            'request_id' => $requestId,
            'data' => [
                'platform' => '码上放心-确定性假适配器',
                'transaction_code' => $transactionCode,
                'receipt_no' => 'MOCK-'.strtoupper(substr(hash('sha256', $requestId), 0, 16)),
            ],
            'elapsed_ms' => $elapsed,
        ];
    }
}
