<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function stockListFixture(): array
{
    $user = User::whereHas('role', fn ($q) => $q->where('code', 'DOCTOR_ADMIN'))->firstOrFail();
    Sanctum::actingAs($user);
    $clinicId = $user->clinic_id;
    $stamp = now();
    $warehouse = DB::table('warehouses')->insertGetId(['clinic_id' => $clinicId, 'code' => 'LIST-'.uniqid(), 'name' => '列表测试仓库']);
    $drugId = DB::table('drug_infos')->insertGetId([
        'clinic_id' => $clinicId, 'name' => '列表测试药品', 'spec' => '10片/盒', 'type' => '西药', 'unit' => '盒',
        'sell_price' => 20, 'allow_split_sale' => 1, 'split_price' => 2, 'min_pack_qty' => 10,
    ]);
    $item = DB::table('inventory_items')->insertGetId([
        'clinic_id' => $clinicId, 'drug_id' => $drugId, 'item_type' => 'drug', 'item_code' => 'LIST-'.uniqid(),
        'name' => 'STOCK-LIST-TEST-A', 'specification' => '10片/盒', 'manufacturer' => '列表测试厂家', 'minimum_unit' => '片', 'warning_quantity' => 80,
    ]);
    $batchIds = [];
    foreach ([[100, 10, 5, 2, now()->addDays(20)], [20, 0, 0, 3, now()->subDay()], [30, 0, 0, 4, now()->addYear()]] as $idx => $values) {
        [$available, $reserved, $frozen, $cost, $expiry] = $values;
        $batchIds[] = $batch = DB::table('inventory_batches')->insertGetId([
            'clinic_id' => $clinicId, 'inventory_item_id' => $item, 'warehouse_id' => $warehouse,
            'batch_no' => 'LIST-'.$idx, 'unit_cost' => $cost, 'expiry_date' => $expiry->toDateString(),
            'quality_status' => $idx === 2 ? 'pending' : 'qualified', 'is_frozen' => $idx === 2,
        ]);
        DB::table('inventory_balances')->insert([
            'clinic_id' => $clinicId, 'inventory_item_id' => $item, 'warehouse_id' => $warehouse, 'batch_id' => $batch,
            'available_qty' => $available, 'reserved_qty' => $reserved, 'frozen_qty' => $frozen,
        ]);
    }
    foreach ([['dispense', -60, $stamp->copy()->subDay()], ['damage', -90, $stamp->copy()->subDay()], ['issue', -300, $stamp->copy()->subDays(40)]] as $movement) {
        DB::table('inventory_movements')->insert([
            'clinic_id' => $clinicId, 'inventory_item_id' => $item, 'batch_id' => $batchIds[0], 'warehouse_id' => $warehouse,
            'movement_type' => $movement[0], 'quantity_delta' => $movement[1], 'occurred_at' => $movement[2],
            'before_available' => 100, 'after_available' => 40, 'operator_id' => $user->id, 'idempotency_key' => uniqid('list:'),
        ]);
    }
    DB::table('inventory_items')->insert([
        'clinic_id' => $clinicId, 'item_type' => 'consumable', 'item_code' => 'LIST-'.uniqid(),
        'name' => 'STOCK-LIST-TEST-B', 'minimum_unit' => '支', 'enabled' => false,
    ]);
    return ['item' => $item, 'batch_ids' => $batchIds, 'headers' => ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $clinicId]];
}

test('stock list returns real costs saleable quantities consumption and full filtered summaries', function () {
    $fixture = stockListFixture();
    $data = $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks?keyword=STOCK-LIST-TEST&size=1')
        ->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.summary.item_count', 1)->json('data');
    expect((float) $data['summary']['stock_value'])->toBe(390.0)
        ->and((float) $data['summary']['retail_value'])->toBe(310.0);
    $row = $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks?keyword=STOCK-LIST-TEST-A')->assertOk()->json('data.list.0');
    expect((float) $row['total_qty'])->toBe(155.0)
        ->and((float) $row['saleable_qty'])->toBe(90.0)
        ->and((float) $row['stock_value'])->toBe(390.0)
        ->and((float) $row['latest_purchase_price'])->toBe(4.0)
        ->and((float) $row['retail_price'])->toBe(20.0)
        ->and((float) $row['split_price'])->toBe(2.0)
        ->and((float) $row['daily_consumption'])->toBe(2.0)
        ->and((float) $row['turnover_days'])->toBe(45.0)
        ->and($row['manufacturer'])->toBe('列表测试厂家');
});

test('stock filters and batch details are applied on server before pagination', function () {
    $fixture = stockListFixture();
    foreach (['item_type=drug&manufacturer=列表测试厂家', 'drug_type=西药&movement_type=dispense', 'warning=expiry', 'warning=expired'] as $filters) {
        $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks?keyword=STOCK-LIST-TEST&'.$filters)
            ->assertOk()->assertJsonCount(1, 'data.list')->assertJsonPath('data.list.0.id', $fixture['item']);
    }
    foreach (['warning=low_stock', 'manufacturer=不存在', 'movement_type=receipt'] as $filters) {
        $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks?keyword=STOCK-LIST-TEST-A&'.$filters)
            ->assertOk()->assertJsonCount(0, 'data.list')->assertJsonPath('data.summary.stock_value', 0);
    }
    $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks/batches?item_id='.$fixture['item'])
        ->assertOk()->assertJsonCount(3, 'data.list');
    $this->withHeaders($fixture['headers'])->getJson('/api/inventory/stocks?keyword=STOCK-LIST-TEST-A&clinic_id=999999')
        ->assertOk()->assertJsonCount(1, 'data.list')->assertJsonPath('data.list.0.id', $fixture['item']);
});

test('stock detail edits synchronize drug fields without changing balances units or movement history', function () {
    $fixture = stockListFixture();
    DB::table('inventory_item_units')->insert(['inventory_item_id' => $fixture['item'], 'unit_name' => '片', 'conversion_to_minimum' => 1, 'is_base' => true]);
    $url = '/api/inventory/items/'.$fixture['item'].'/detail';
    $this->withHeaders($fixture['headers'])->getJson($url)->assertOk()->assertJsonPath('data.item.name', 'STOCK-LIST-TEST-A');
    $response = $this->withHeaders($fixture['headers'])->putJson($url, [
        'name' => '库存详情修改测试', 'generic_name' => '测试通用名', 'specification' => '新规格',
        'manufacturer' => '新厂家', 'sell_price' => 25.5, 'allow_split_sale' => true, 'split_price' => 2.55,
        'warning_quantity' => 12, 'medicare_code' => 'TEST-CODE', 'storage_condition' => '常温',
    ])->assertOk()->assertJsonPath('data.item.name', '库存详情修改测试')->assertJsonPath('data.drug.name', '库存详情修改测试')
        ->assertJsonPath('data.item.manufacturer', '新厂家')->assertJsonPath('data.drug.manufacturer', '新厂家')
        ->assertJsonPath('data.drug.spec', '新规格')->assertJsonPath('data.drug.medicare_code', 'TEST-CODE');
    expect((float) $response->json('data.drug.sell_price'))->toBe(25.5)
        ->and((float) $response->json('data.drug.split_price'))->toBe(2.55)
        ->and((float) $response->json('data.item.warning_quantity'))->toBe(12.0)
        ->and((float) $response->json('data.drug.warning_stock'))->toBe(12.0)
        ->and(DB::table('inventory_balances')->where('inventory_item_id', $fixture['item'])->sum('available_qty'))->toBe('150.0000')
        ->and(DB::table('inventory_movements')->where('inventory_item_id', $fixture['item'])->count())->toBe(3)
        ->and(DB::table('inventory_item_units')->where('inventory_item_id', $fixture['item'])->count())->toBe(1);
    $this->withHeaders($fixture['headers'])->putJson($url, ['enabled' => false])->assertOk()
        ->assertJsonPath('data.item.enabled', false)->assertJsonPath('data.drug.status', 0);
    $this->withHeaders($fixture['headers'])->putJson($url, ['enabled' => true])->assertOk()
        ->assertJsonPath('data.item.enabled', true)->assertJsonPath('data.drug.status', 1);
    $this->withHeaders($fixture['headers'])->putJson($url, ['allow_split_sale' => true, 'split_price' => null])->assertUnprocessable();
    $this->withHeaders($fixture['headers'])->getJson('/api/inventory/items/999999999/detail')->assertNotFound();
});

test('stock list prioritizes problematic inventory before normal and disabled items', function () {
    $user = User::whereHas('role', fn ($q) => $q->where('code', 'DOCTOR_ADMIN'))->firstOrFail();
    Sanctum::actingAs($user);
    $clinicId = $user->clinic_id;
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $clinicId];
    $warehouse = DB::table('warehouses')->insertGetId([
        'clinic_id' => $clinicId, 'code' => 'PRIO-'.uniqid(), 'name' => '优先级测试仓库',
    ]);

    $createStock = function (string $suffix, bool $enabled, float $available, float $frozen, ?string $expiry, float $warning = 10) use ($clinicId, $warehouse): int {
        $itemId = DB::table('inventory_items')->insertGetId([
            'clinic_id' => $clinicId, 'item_type' => 'consumable', 'item_code' => 'PRIO-'.uniqid(),
            'name' => 'STOCK-PRIO-'.$suffix, 'minimum_unit' => '盒', 'warning_quantity' => $warning, 'enabled' => $enabled,
        ]);
        if ($available > 0 || $frozen > 0 || $expiry !== null) {
            $batchId = DB::table('inventory_batches')->insertGetId([
                'clinic_id' => $clinicId, 'inventory_item_id' => $itemId, 'warehouse_id' => $warehouse,
                'batch_no' => 'B-'.$suffix, 'unit_cost' => 5, 'expiry_date' => $expiry,
                'quality_status' => 'qualified', 'is_frozen' => false,
            ]);
            DB::table('inventory_balances')->insert([
                'clinic_id' => $clinicId, 'inventory_item_id' => $itemId, 'warehouse_id' => $warehouse, 'batch_id' => $batchId,
                'available_qty' => $available, 'reserved_qty' => 0, 'frozen_qty' => $frozen,
            ]);
        }

        return $itemId;
    };

    // Insert in reverse/mixed order so higher IDs would normally appear first under id DESC.
    $expiredEarly = $createStock('EXPIRED-EARLY', true, 50, 0, now()->subDays(10)->toDateString());
    $expiredLate = $createStock('EXPIRED-LATE', true, 50, 0, now()->subDays(2)->toDateString());
    $outOfStock = $createStock('OUT-OF-STOCK', true, 0, 0, null);
    $lowStockLower = $createStock('LOW-1', true, 2, 0, now()->addYear()->toDateString());
    $lowStockHigher = $createStock('LOW-2', true, 4, 0, now()->addYear()->toDateString());
    $nearExpiry = $createStock('NEAR-EXPIRY', true, 50, 0, now()->addDays(15)->toDateString());
    $frozenItem = $createStock('FROZEN', true, 50, 3, now()->addYear()->toDateString());
    $normalOld = $createStock('NORMAL-OLD', true, 50, 0, now()->addYear()->toDateString());
    $normalNew = $createStock('NORMAL-NEW', true, 50, 0, now()->addYear()->toDateString());
    $disabledNormal = $createStock('DISABLED-NORMAL', false, 50, 0, now()->addYear()->toDateString());
    $disabledExpired = $createStock('DISABLED-EXPIRED', false, 50, 0, now()->subDays(5)->toDateString());

    $ids = collect(
        $this->withHeaders($headers)->getJson('/api/inventory/stocks?keyword=STOCK-PRIO-&size=20')
            ->assertOk()
            ->json('data.list')
    )->pluck('id')->all();

    expect($ids)->toBe([
        $expiredEarly,
        $expiredLate,
        $outOfStock,
        $lowStockLower,
        $lowStockHigher,
        $nearExpiry,
        $frozenItem,
        $normalNew,
        $normalOld,
        $disabledExpired,
        $disabledNormal,
    ]);
});
