<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function receiptImportHeaders(): array
{
    $user = User::whereHas('role', fn ($q) => $q->where('code', 'DOCTOR_ADMIN'))->firstOrFail();
    Sanctum::actingAs($user);

    return [
        'clinic_id' => $user->clinic_id,
        'headers' => [
            'X-Workspace-Type' => 'clinic',
            'X-Workspace-Id' => (string) $user->clinic_id,
        ],
    ];
}

it('creates a clinic drug and linked inventory item in one request', function () {
    $ctx = receiptImportHeaders();

    $response = $this->withHeaders($ctx['headers'])->postJson('/api/inventory/drugs', [
        'name' => '测试新增药品A',
        'type' => '西药',
        'specification' => '0.25g*24粒',
        'manufacturer' => '测试制药厂',
        'minimum_unit' => '盒',
        'reference_cost' => 12.5,
        'retail_price' => 18.0,
        'warning_quantity' => 15,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.item_type', 'drug')
        ->assertJsonPath('data.name', '测试新增药品A')
        ->assertJsonPath('data.minimum_unit', '盒');

    expect($response->json('data.drug_id'))->not->toBeNull();
});

it('reports vision ai configuration status without exposing api key', function () {
    $ctx = receiptImportHeaders();
    config()->set('services.vision_ai.api_key', 'secret-test-key');
    config()->set('services.vision_ai.model', 'qwen-vl-max-latest');

    $response = $this->withHeaders($ctx['headers'])->getJson('/api/inventory/receipts/vision-status');

    $response->assertOk()
        ->assertJsonPath('data.configured', true)
        ->assertJsonPath('data.model', 'qwen-vl-max-latest');
    expect($response->getContent())->not->toContain('secret-test-key');
});

it('recognizes receipt photo via openai-compatible vision api and matches items', function () {
    $ctx = receiptImportHeaders();
    config()->set('services.vision_ai.api_key', 'test-vision-key');
    config()->set('services.vision_ai.base_url', 'https://vision.example.test/v1');
    config()->set('services.vision_ai.model', 'qwen-vl-max-latest');

    Http::fake([
        'https://vision.example.test/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'supplier_name' => '测试医药供应商',
                        'invoice_no' => 'INV-20261212',
                        'receipt_date' => '2026-12-12',
                        'items' => [
                            [
                                'name' => '阿莫西林胶囊',
                                'specification' => '0.25g*24粒',
                                'manufacturer' => '珠海联邦制药',
                                'batch_no' => '20261201',
                                'expiry_date' => '2028-12-31',
                                'quantity' => 20,
                                'unit' => '盒',
                                'unit_cost' => 11.5,
                            ],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ]],
        ], 200),
    ]);

    $fakeImage = UploadedFile::fake()->create('receipt.jpg', 120, 'image/jpeg');

    $response = $this->withHeaders($ctx['headers'])->post('/api/inventory/receipts/recognize-photo', [
        'image' => $fakeImage,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.source', 'vision_ai')
        ->assertJsonPath('data.invoice_no', 'INV-20261212')
        ->assertJsonPath('data.summary.total', 1)
        ->assertJsonPath('data.items.0.name', '阿莫西林胶囊');
});

it('supports demo sample receipt and excel line matching', function () {
    $ctx = receiptImportHeaders();

    $demoResponse = $this->withHeaders($ctx['headers'])->postJson('/api/inventory/receipts/recognize-photo', [
        'demo_sample' => true,
    ]);
    $demoResponse->assertOk()
        ->assertJsonPath('data.source', 'demo')
        ->assertJsonPath('data.summary.total', 3);

    $matchResponse = $this->withHeaders($ctx['headers'])->postJson('/api/inventory/receipts/match-lines', [
        'supplier_name' => '示例供应商',
        'items' => [
            [
                'name' => '布洛芬缓释胶囊',
                'specification' => '0.3g*20粒',
                'batch_no' => '20261288',
                'expiry_date' => '2028-06-30',
                'quantity' => 12,
                'unit' => '盒',
                'unit_cost' => 16.5,
            ],
        ],
    ]);
    $matchResponse->assertOk()
        ->assertJsonPath('data.source', 'excel')
        ->assertJsonPath('data.summary.total', 1)
        ->assertJsonPath('data.items.0.batch_no', '20261288');
});
