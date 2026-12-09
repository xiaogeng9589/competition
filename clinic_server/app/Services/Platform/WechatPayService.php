<?php

namespace App\Services\Platform;

use App\Models\Platform\PlatformOrder;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WechatPayService
{
    public function configured(): bool
    {
        return collect(['mch_id', 'app_id', 'serial_no', 'private_key_path', 'api_v3_key', 'notify_url'])
            ->every(fn (string $key) => filled(config("services.wechat_pay.{$key}")));
    }

    public function createNativeOrder(PlatformOrder $order): string
    {
        $this->assertConfigured();
        $path = '/v3/pay/transactions/native';
        $payload = [
            'appid' => config('services.wechat_pay.app_id'),
            'mchid' => config('services.wechat_pay.mch_id'),
            'description' => mb_substr((string) ($order->price_snapshot['plan_name'] ?? '桂诊云诊所管家年付套餐'), 0, 127),
            'out_trade_no' => $order->order_no,
            'time_expire' => $order->payment_expires_at->toIso8601String(),
            'notify_url' => config('services.wechat_pay.notify_url'),
            'amount' => ['total' => $order->payable_amount_cents, 'currency' => 'CNY'],
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => $this->authorization('POST', $path, $body),
        ])->withBody($body, 'application/json')->post('https://api.mch.weixin.qq.com'.$path);

        if (! $response->successful() || ! $response->json('code_url')) {
            throw new RuntimeException('微信支付下单失败：'.($response->json('message') ?: '渠道未返回二维码'));
        }

        return (string) $response->json('code_url');
    }

    public function refund(PlatformOrder $order, string $refundNo, int $amountCents, string $reason): array
    {
        $this->assertConfigured();
        $path = '/v3/refund/domestic/refunds';
        $payload = [
            'out_trade_no' => $order->order_no,
            'out_refund_no' => $refundNo,
            'reason' => mb_substr($reason, 0, 80),
            'notify_url' => config('services.wechat_pay.refund_notify_url'),
            'amount' => ['refund' => $amountCents, 'total' => $order->payable_amount_cents, 'currency' => 'CNY'],
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => $this->authorization('POST', $path, $body),
        ])->withBody($body, 'application/json')->post('https://api.mch.weixin.qq.com'.$path);
        if (! $response->successful()) {
            throw new RuntimeException('微信退款申请失败：'.($response->json('message') ?: $response->status()));
        }

        return $response->json();
    }

    public function decryptNotification(array $payload): array
    {
        $resource = $payload['resource'] ?? [];
        $ciphertext = base64_decode((string) ($resource['ciphertext'] ?? ''), true);
        $tag = $ciphertext === false ? false : substr($ciphertext, -16);
        $encrypted = $ciphertext === false ? false : substr($ciphertext, 0, -16);
        if ($encrypted === false || $tag === false) {
            throw new RuntimeException('微信支付通知密文无效');
        }

        $plain = openssl_decrypt(
            $encrypted,
            'aes-256-gcm',
            (string) config('services.wechat_pay.api_v3_key'),
            OPENSSL_RAW_DATA,
            (string) ($resource['nonce'] ?? ''),
            $tag,
            (string) ($resource['associated_data'] ?? ''),
        );
        $data = $plain === false ? null : json_decode($plain, true);
        if (! is_array($data)) {
            throw new RuntimeException('微信支付通知解密失败');
        }

        return $data;
    }

    public function verifyNotification(string $timestamp, string $nonce, string $body, string $signature): bool
    {
        $certificatePath = (string) config('services.wechat_pay.platform_certificate_path');
        if ($certificatePath === '' || ! is_file($certificatePath) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $certificate = file_get_contents($certificatePath);
        if ($certificate === false) {
            return false;
        }

        return openssl_verify(
            $timestamp."\n".$nonce."\n".$body."\n",
            base64_decode($signature, true) ?: '',
            $certificate,
            OPENSSL_ALGO_SHA256,
        ) === 1;
    }

    private function authorization(string $method, string $path, string $body): string
    {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $message = $method."\n".$path."\n".$timestamp."\n".$nonce."\n".$body."\n";
        $privateKey = file_get_contents((string) config('services.wechat_pay.private_key_path'));
        if ($privateKey === false || ! openssl_sign($message, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('微信支付商户私钥不可用');
        }

        return sprintf(
            'WECHATPAY2-SHA256-RSA2048 mchid="%s",nonce_str="%s",timestamp="%s",serial_no="%s",signature="%s"',
            config('services.wechat_pay.mch_id'),
            $nonce,
            $timestamp,
            config('services.wechat_pay.serial_no'),
            base64_encode($signature),
        );
    }

    private function assertConfigured(): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('微信支付尚未配置，请先设置商户号、应用 ID、证书和 API v3 密钥');
        }
    }
}
