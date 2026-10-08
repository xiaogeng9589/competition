<?php

use App\Filters\GetDrugListFilter;
use App\Models\Drug\DrugInfo;
use App\Services\Inventory\InventoryLedgerService;
use Database\Seeders\PrescriptionCatalogDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('prescription demo catalog has selectable categories and usable inventory', function () {
    $this->seed(PrescriptionCatalogDemoSeeder::class);
    $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
    $drugs = DrugInfo::where('clinic_id', $clinicId)->where('code', 'like', 'DEMO-RX-%')->get();
    expect($drugs)->toHaveCount(26);
    foreach (['western' => 4, 'herbal' => 14, 'infusion' => 4, 'external' => 4, 'catalog' => 12] as $kind => $count) {
        $query = DrugInfo::query()->where('clinic_id', $clinicId)->where('code', 'like', 'DEMO-RX-%');
        expect((new GetDrugListFilter($query, []))->prescriptionKind($kind)->count())->toBe($count);
    }
    foreach ($drugs as $drug) {
        $itemId = DB::table('inventory_items')->where('clinic_id', $clinicId)->where('drug_id', $drug->id)->value('id');
        expect($itemId)->not->toBeNull();
        expect((float) $drug->stock)->toBeGreaterThan(0);
        expect((float) DB::table('inventory_balances')->where('inventory_item_id', $itemId)->sum('available_qty'))->toBe((float) $drug->stock);
        expect($drug->batches()->whereDate('expiry_date', '>', today())->exists())->toBeTrue();
    }
});

test('rerunning prescription demo seeder preserves consumed stock and does not duplicate records', function () {
    $this->seed(PrescriptionCatalogDemoSeeder::class);
    $clinicId = (int) DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
    $drug = DrugInfo::where('clinic_id', $clinicId)->where('code', 'DEMO-RX-H01')->firstOrFail();
    $itemId = DB::table('inventory_items')->where('clinic_id', $clinicId)->where('drug_id', $drug->id)->value('id');
    $batchId = (int) DB::table('inventory_batches')->where('inventory_item_id', $itemId)->value('id');
    $operatorId = (int) DB::table('users')->where('clinic_id', $clinicId)->where('username', 'doctor')->value('id');
    app(InventoryLedgerService::class)->mutate($clinicId, $batchId, -5, 0, 0, 'dispense', $operatorId, 'catalog-test-consumption');
    $remaining = (float) $drug->fresh()->stock;
    $before = array_map(fn ($table) => DB::table($table)->count(), ['drug_infos', 'drug_batches', 'inventory_items', 'inventory_batches', 'inventory_balances', 'inventory_movements', 'clinic_service_items']);
    $this->seed(PrescriptionCatalogDemoSeeder::class);
    $after = array_map(fn ($table) => DB::table($table)->count(), ['drug_infos', 'drug_batches', 'inventory_items', 'inventory_batches', 'inventory_balances', 'inventory_movements', 'clinic_service_items']);
    expect($after)->toBe($before);
    expect((float) $drug->fresh()->stock)->toBe($remaining);
});
