<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function inventoryTestUser(): User
{
    return User::query()->whereNotNull('clinic_id')->where('status', 1)->firstOrFail();
}

test('inventory permissions are assigned to same-code roles in every clinic', function () {
    $users = User::query()
        ->whereNotNull('clinic_id')
        ->whereHas('role', fn ($query) => $query->whereIn('code', ['ADMIN', 'PHARMACIST', 'FINANCE']))
        ->with('role')
        ->get();

    expect($users)->not->toBeEmpty();
    foreach ($users as $user) {
        expect($user->getAllPermissionCodes())
            ->toContain('INVENTORY_OVERVIEW');
    }
});

test('single clinic owner doctor keeps doctor identity and only manages the assigned clinic', function () {
    $user = User::query()->whereHas('role', fn ($query) => $query->where('code', 'DOCTOR_ADMIN'))->firstOrFail();
    $otherClinicId = DB::table('clinic_infos')->where('id', '!=', $user->clinic_id)->value('id');

    expect($user->isClinicAdmin())->toBeTrue()
        ->and($user->hasRole('DOCTOR'))->toBeTrue()
        ->and($user->getAllPermissionCodes())->toContain('INVENTORY_OVERVIEW')
        ->and($user->hasPermission('PRESCRIPTION_CREATE'))->toBeTrue()
        ->and($user->accessibleClinics()->pluck('id')->all())->toBe([(int) $user->clinic_id]);

    if ($otherClinicId) {
        expect($user->canAccessClinic((int) $otherClinicId))->toBeFalse();
    }
});

test('inventory dashboard returns the unified response contract and real metrics', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();

    $this->getJson('/api/inventory/dashboard')
        ->assertOk()
        ->assertJsonPath('code', 200)
        ->assertJsonStructure([
            'code', 'msg',
            'data' => ['metrics', 'pending', 'recent_documents', 'recent_movements'],
        ]);
});

test('inventory document creation is idempotent and clinic scoped', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();
    $item = DB::table('inventory_items')->where('clinic_id', $user->clinic_id)->first();
    $key = 'test-receipt-idempotency-'.uniqid();
    $payload = [
        'idempotency_key' => $key,
        'items' => [[
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'batch_no' => 'TEST-'.uniqid(),
            'expiry_date' => now()->addYear()->toDateString(),
            'unit_cost' => 1.25,
        ]],
    ];

    $first = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/receipts', $payload)->assertCreated();
    $second = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/receipts', $payload)->assertCreated();

    expect($second->json('data.id'))->toBe($first->json('data.id'));
    expect(DB::table('inventory_documents')->where('clinic_id', $user->clinic_id)->where('idempotency_key', $key)->count())->toBe(1);
});

test('supplier and settlement creation are idempotent', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();

    $supplierKey = 'test-supplier-idempotency-'.uniqid();
    $supplierPayload = [
        'idempotency_key' => $supplierKey,
        'supplier_name' => '幂等供应商'.uniqid(),
    ];
    $supplier = $this->withHeader('Idempotency-Key', $supplierKey)
        ->postJson('/api/inventory/suppliers', $supplierPayload)
        ->assertOk();
    $supplierAgain = $this->withHeader('Idempotency-Key', $supplierKey)
        ->postJson('/api/inventory/suppliers', $supplierPayload)
        ->assertOk();
    expect($supplierAgain->json('data.id'))->toBe($supplier->json('data.id'));

    $item = DB::table('inventory_items')->where('clinic_id', $user->clinic_id)->first();
    $receiptKey = 'test-settlement-receipt-'.uniqid();
    $receipt = $this->withHeader('Idempotency-Key', $receiptKey)->postJson('/api/inventory/receipts', [
        'idempotency_key' => $receiptKey,
        'supplier_id' => $supplier->json('data.id'),
        'items' => [[
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'batch_no' => 'TEST-S-'.uniqid(),
            'expiry_date' => now()->addYear()->toDateString(),
            'unit_cost' => 3,
        ]],
    ])->assertCreated();
    $lineId = $receipt->json('data.items.0.id');
    $this->postJson('/api/inventory/receipts/'.$receipt->json('data.id').'/inspect', [
        'items' => [['id' => $lineId, 'qualified_qty' => 1, 'pending_qty' => 0, 'unqualified_qty' => 0]],
    ])->assertOk();
    $this->postJson('/api/inventory/receipts/'.$receipt->json('data.id').'/complete')->assertOk();

    $settlementKey = 'test-settlement-idempotency-'.uniqid();
    $settlementPayload = [
        'idempotency_key' => $settlementKey,
        'supplier_id' => $supplier->json('data.id'),
        'receipt_document_ids' => [$receipt->json('data.id')],
    ];
    $settlement = $this->withHeader('Idempotency-Key', $settlementKey)
        ->postJson('/api/inventory/settlements', $settlementPayload)
        ->assertCreated();
    $settlementAgain = $this->withHeader('Idempotency-Key', $settlementKey)
        ->postJson('/api/inventory/settlements', $settlementPayload)
        ->assertCreated();

    expect($settlementAgain->json('data.id'))->toBe($settlement->json('data.id'));
    expect(DB::table('suppliers')->where('clinic_id', $user->clinic_id)->where('idempotency_key', $supplierKey)->count())->toBe(1)
        ->and(DB::table('supplier_settlement_applies')->where('clinic_id', $user->clinic_id)->where('idempotency_key', $settlementKey)->count())->toBe(1);
});

test('issue completion uses ledger and cannot produce negative stock', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();
    $stock = DB::table('inventory_balances as balance')
        ->join('inventory_items as item', 'item.id', '=', 'balance.inventory_item_id')
        ->where('balance.clinic_id', $user->clinic_id)
        ->whereRaw('(balance.available_qty - balance.reserved_qty) >= 1')
        ->orderByDesc('balance.available_qty')
        ->first(['item.id as item_id', 'balance.available_qty']);
    $key = 'test-issue-'.uniqid();

    $created = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/issues', [
        'idempotency_key' => $key,
        'department_name' => '测试科室',
        'signed_at' => now()->toIso8601String(),
        'items' => [['inventory_item_id' => $stock->item_id, 'quantity' => 1]],
    ])->assertCreated();

    $this->postJson('/api/inventory/issues/'.$created->json('data.id').'/complete')
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect((float) DB::table('inventory_balances')->where('clinic_id', $user->clinic_id)->where('inventory_item_id', $stock->item_id)->sum('available_qty'))
        ->toBe((float) $stock->available_qty - 1);
    expect(DB::table('inventory_balances')->whereRaw('available_qty < 0 OR reserved_qty < 0 OR reserved_qty > available_qty')->count())->toBe(0);
});

test('receipt inspection separates qualified frozen and rejected quantities', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();
    $item = DB::table('inventory_items')->where('clinic_id', $user->clinic_id)->first();
    $supplier = DB::table('suppliers')->where('clinic_id', $user->clinic_id)->first();
    $beforeAvailable = (float) DB::table('inventory_balances')->where('inventory_item_id', $item->id)->sum('available_qty');
    $beforeFrozen = (float) DB::table('inventory_balances')->where('inventory_item_id', $item->id)->sum('frozen_qty');
    $key = 'test-receipt-flow-'.uniqid();

    $created = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/receipts', [
        'idempotency_key' => $key,
        'supplier_id' => $supplier->id,
        'items' => [[
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'batch_no' => 'TEST-R-'.uniqid(),
            'expiry_date' => now()->addYear()->toDateString(),
            'unit_cost' => 2,
        ]],
    ])->assertCreated();
    $lineId = $created->json('data.items.0.id');

    $this->postJson('/api/inventory/receipts/'.$created->json('data.id').'/inspect', [
        'items' => [['id' => $lineId, 'qualified_qty' => 7, 'pending_qty' => 2, 'unqualified_qty' => 1]],
    ])->assertOk()->assertJsonPath('data.status', 'inspected');
    $this->postJson('/api/inventory/receipts/'.$created->json('data.id').'/complete')
        ->assertOk()->assertJsonPath('data.status', 'completed');

    expect((float) DB::table('inventory_balances')->where('inventory_item_id', $item->id)->sum('available_qty'))->toBe($beforeAvailable + 7)
        ->and((float) DB::table('inventory_balances')->where('inventory_item_id', $item->id)->sum('frozen_qty'))->toBe($beforeFrozen + 2);
});

test('high risk damage requires a different approver', function () {
    $creator = inventoryTestUser();
    $approver = User::query()->where('clinic_id', $creator->clinic_id)->where('id', '!=', $creator->id)->where('status', 1)->firstOrFail();
    $item = DB::table('inventory_items as item')
        ->join('inventory_balances as balance', 'balance.inventory_item_id', '=', 'item.id')
        ->where('item.clinic_id', $creator->clinic_id)
        ->where('item.trace_required', true)
        ->whereRaw('(balance.available_qty - balance.reserved_qty) >= 1')
        ->first(['item.id']);
    $key = 'test-damage-'.uniqid();

    Sanctum::actingAs($creator);
    $this->withoutMiddleware();
    $created = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/damages', [
        'idempotency_key' => $key,
        'remark' => '测试追溯药品报损',
        'items' => [['inventory_item_id' => $item->id, 'quantity' => 1]],
    ])->assertCreated()->assertJsonPath('data.approval_required', true);
    $this->postJson('/api/inventory/damages/'.$created->json('data.id').'/submit')
        ->assertOk()->assertJsonPath('data.status', 'submitted');
    $this->postJson('/api/inventory/damages/'.$created->json('data.id').'/approve')->assertConflict();

    Sanctum::actingAs($approver);
    $this->postJson('/api/inventory/damages/'.$created->json('data.id').'/approve')
        ->assertOk()->assertJsonPath('data.status', 'completed');
});

test('trace fake platform records failures and retry logs', function () {
    $user = inventoryTestUser();
    Sanctum::actingAs($user);
    $this->withoutMiddleware();
    $key = 'test-trace-'.uniqid();
    $created = $this->withHeader('Idempotency-Key', $key)->postJson('/api/inventory/trace', [
        'idempotency_key' => $key,
        'transaction_code' => 'TRACE_UPLOAD',
        'biz_no' => 'FAIL-DEMO',
        'payload' => ['trace_code' => 'FAIL-001'],
    ])->assertCreated()->assertJsonPath('data.status', 'failed');

    $this->postJson('/api/inventory/trace/jobs/'.$created->json('data.id').'/retry')
        ->assertOk()->assertJsonPath('data.retry_count', 1);
    expect(DB::table('integration_logs')->where('job_id', $created->json('data.id'))->count())->toBe(2);
});
