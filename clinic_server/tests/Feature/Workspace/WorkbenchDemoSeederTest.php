<?php

use App\Services\Inventory\InventoryLedgerService;
use App\Support\Workspace\WorkspaceContext;
use Database\Seeders\WorkbenchDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('workbench examples keep dispensing, payment and inventory linked', function () {
    $this->seed(WorkbenchDemoSeeder::class);
    $prescriptions = DB::table('prescription_orders')->where('no', 'like', 'DEMO-WB-%')->get();
    expect($prescriptions->count())->toBeGreaterThanOrEqual(18);
    foreach ($prescriptions->where('status', 3) as $prescription) {
        expect(DB::table('fee_items')->where('visit_id', $prescription->visit_id)->where('type', '药品费')->value('status'))->toBe(2);
        expect($prescription->inventory_status)->toBe('dispensed');
        expect(DB::table('inventory_reservations')->where('prescription_id', $prescription->id)->where('status', 'consumed')->exists())->toBeTrue();
    }
    $itemIds = DB::table('inventory_document_items')->whereIn('document_id', DB::table('inventory_documents')
        ->where('idempotency_key', 'like', 'demo-wb-%')->pluck('id'))->pluck('inventory_item_id')->unique();
    foreach (DB::table('inventory_balances')->whereIn('inventory_item_id', $itemIds)->get() as $balance) {
        $reserved = (float) DB::table('inventory_reservations')->where('batch_id', $balance->batch_id)->where('status', 'active')->sum('quantity');
        expect((float) $balance->reserved_qty)->toBe($reserved);
        expect((float) $balance->available_qty)->toBeGreaterThanOrEqual($reserved);
    }
});

test('rerunning workbench examples preserves consumed stock and user changes', function () {
    $this->seed(WorkbenchDemoSeeder::class);
    expect(app()->bound(WorkspaceContext::class))->toBeFalse();
    $clinicId = (int) DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
    $batch = DB::table('inventory_batches')->where('clinic_id', $clinicId)->where('batch_no', 'like', 'WB-OPEN-%')->first();
    $operator = (int) DB::table('users')->where('username', 'pharmacist')->value('id');
    app(InventoryLedgerService::class)->mutate($clinicId, $batch->id, -1, 0, 0, 'issue', $operator, 'workbench-test-consumption');
    $feeId = DB::table('fee_items')->whereIn('patient_id', DB::table('patient_infos')->where('name', 'like', '模拟%')->pluck('id'))->where('status', 1)->value('id');
    DB::table('fee_items')->where('id', $feeId)->update(['is_held' => true]);
    $tables = ['patient_infos', 'register_records', 'patient_visit_records', 'fee_items', 'prescription_orders',
        'prescription_drug_items', 'execution_orders', 'execution_records', 'inventory_documents', 'inventory_movements', 'inventory_reservations'];
    $counts = array_map(fn ($table) => DB::table($table)->count(), $tables);
    $balances = DB::table('inventory_balances')->orderBy('id')->get()->toJson();
    $this->seed(WorkbenchDemoSeeder::class);
    expect(array_map(fn ($table) => DB::table($table)->count(), $tables))->toBe($counts);
    expect(DB::table('inventory_balances')->orderBy('id')->get()->toJson())->toBe($balances);
    expect((bool) DB::table('fee_items')->where('id', $feeId)->value('is_held'))->toBeTrue();
});
