<?php

namespace App\Services\Platform;

use App\Models\Platform\PlatformInvoice;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NuoNuoInvoiceService
{
    public function configured(): bool
    {
        return collect(['app_key', 'access_token', 'taxpayer_num', 'base_url', 'method'])
            ->every(fn (string $key) => filled(config("services.nuonuo_invoice.{$key}")));
    }

    public function issue(PlatformInvoice $invoice): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('诺诺开票尚未配置，请先配置应用、访问令牌和销方税号');
        }

        $order = $invoice->order()->firstOrFail();
        $profile = $invoice->profile_snapshot;
        $payload = [
            'order' => [
                'orderNo' => $order->order_no,
                'buyerName' => $profile['title'],
                'buyerTaxNum' => $profile['tax_no'],
                'buyerEmail' => $profile['email'],
                'amountWithTax' => number_format($invoice->amount_cents / 100, 2, '.', ''),
                'invoiceLine' => 'p',
                'clerk' => config('app.name'),
                'detail' => [[
                    'goodsName' => $order->price_snapshot['plan_name'] ?? '诊所软件服务费',
                    'num' => '1',
                    'unit' => '项',
                    'priceWithTax' => number_format($invoice->amount_cents / 100, 2, '.', ''),
                    'taxRate' => '0.06',
                ]],
            ],
        ];
        $response = Http::asJson()->withHeaders([
            'X-Nuonuo-App-Key' => config('services.nuonuo_invoice.app_key'),
            'X-Nuonuo-Access-Token' => config('services.nuonuo_invoice.access_token'),
            'X-Nuonuo-Taxpayer-Num' => config('services.nuonuo_invoice.taxpayer_num'),
            'X-Nuonuo-Method' => config('services.nuonuo_invoice.method'),
        ])->post((string) config('services.nuonuo_invoice.base_url'), $payload);

        if (! $response->successful()) {
            throw new RuntimeException('诺诺开票请求失败：'.$response->status());
        }

        $data = $response->json();
        $providerId = data_get($data, 'result.invoiceSerialNum') ?? data_get($data, 'invoiceSerialNum');
        if (! $providerId) {
            throw new RuntimeException('诺诺开票未返回受理编号');
        }

        return ['provider_invoice_id' => (string) $providerId, 'response' => $data];
    }
}
