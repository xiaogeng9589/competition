<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicInfo;
use App\Models\Drug\DrugInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InventoryDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->clearInventoryData();

            ClinicInfo::query()->orderBy('id')->each(function (ClinicInfo $clinic) {
                $now = now();
                $warehouseId = DB::table('warehouses')->insertGetId([
                    'clinic_id' => $clinic->id,
                    'code' => 'MAIN',
                    'name' => '默认仓库',
                    'is_default' => true,
                    'enabled' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $locationId = DB::table('warehouse_locations')->insertGetId([
                    'warehouse_id' => $warehouseId,
                    'code' => 'A-01',
                    'name' => '默认库位',
                    'storage_condition' => '常温',
                    'is_default' => true,
                    'enabled' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $supplierId = DB::table('suppliers')->insertGetId([
                    'clinic_id' => $clinic->id,
                    'supplier_code' => 'SUP-'.str_pad((string) $clinic->id, 3, '0', STR_PAD_LEFT),
                    'supplier_name' => '桂诊云诊所管家演示医药供应商',
                    'uscc' => 'DEMO'.str_pad((string) $clinic->id, 14, '0', STR_PAD_LEFT),
                    'license_no' => 'DEMO-LICENSE-'.$clinic->id,
                    'license_valid_from' => now()->subYear()->toDateString(),
                    'license_valid_to' => now()->addYears(2)->toDateString(),
                    'contact_name' => '演示联系人',
                    'contact_phone' => '13800000000',
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('supplier_qualifications')->insert([
                    'supplier_id' => $supplierId,
                    'qual_type' => '药品经营许可证',
                    'qual_no' => 'DEMO-QUAL-'.$clinic->id,
                    'valid_from' => now()->subYear()->toDateString(),
                    'valid_to' => now()->addYears(2)->toDateString(),
                    'audit_status' => 2,
                    'audit_time' => $now,
                    'audit_remark' => '演示数据',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DrugInfo::query()->where('clinic_id', $clinic->id)->orderBy('id')->each(function (DrugInfo $drug) use ($warehouseId, $locationId, $supplierId, $now) {
                    $quantity = max(0, (float) $drug->stock);
                    $itemId = $this->createItem([
                        'clinic_id' => $drug->clinic_id,
                        'drug_id' => $drug->id,
                        'item_type' => 'drug',
                        'item_code' => $drug->code ?: 'DRUG-'.$drug->id,
                        'name' => $drug->name,
                        'generic_name' => $drug->generic_name,
                        'specification' => $drug->spec,
                        'manufacturer' => $drug->manufacturer,
                        'minimum_unit' => $drug->min_pack_unit ?: ($drug->unit ?: '个'),
                        'warning_quantity' => max(0, (float) ($drug->warning_stock ?: $drug->min_stock ?: 0)),
                        'reference_cost' => max(0, (float) $drug->purchase_price),
                        'is_special' => (bool) $drug->is_special_drug,
                        'trace_required' => (bool) ($drug->allow_trace ?? true),
                    ], $now);
                    $expiryDate = $drug->expiry_date && $drug->expiry_date->isFuture()
                        ? $drug->expiry_date->toDateString()
                        : now()->addYears(2)->toDateString();
                    $this->createOpeningBatch($drug->clinic_id, $itemId, $warehouseId, $locationId, $supplierId, $quantity, max(0, (float) $drug->purchase_price), 'OPEN-'.$drug->id, $expiryDate, $now);
                    DB::table('drug_infos')->where('id', $drug->id)->update(['stock' => $quantity, 'updated_at' => $now]);
                });

                $consumableId = $this->createItem([
                    'clinic_id' => $clinic->id,
                    'drug_id' => null,
                    'item_type' => 'consumable',
                    'item_code' => 'CON-'.str_pad((string) $clinic->id, 3, '0', STR_PAD_LEFT).'-001',
                    'name' => '一次性使用无菌注射器',
                    'generic_name' => null,
                    'specification' => '5ml',
                    'manufacturer' => '桂诊云诊所管家演示器械厂',
                    'minimum_unit' => '支',
                    'warning_quantity' => 50,
                    'reference_cost' => 0.65,
                    'is_special' => false,
                    'trace_required' => false,
                ], $now);
                $this->createOpeningBatch($clinic->id, $consumableId, $warehouseId, $locationId, $supplierId, 200, 0.65, 'CON-OPEN-'.$clinic->id, now()->addYears(3)->toDateString(), $now);
            });
        }, 3);
    }

    private function createItem(array $data, $now): int
    {
        $itemId = DB::table('inventory_items')->insertGetId($data + [
            'enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('inventory_item_units')->insert([
            'inventory_item_id' => $itemId,
            'unit_name' => $data['minimum_unit'],
            'conversion_to_minimum' => 1,
            'is_base' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $itemId;
    }

    private function createOpeningBatch(int $clinicId, int $itemId, int $warehouseId, int $locationId, int $supplierId, float $quantity, float $unitCost, string $batchNo, string $expiryDate, $now): void
    {
        $batchId = DB::table('inventory_batches')->insertGetId([
            'clinic_id' => $clinicId,
            'inventory_item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'supplier_id' => $supplierId,
            'batch_no' => $batchNo,
            'production_date' => now()->subMonth()->toDateString(),
            'expiry_date' => $expiryDate,
            'unit_cost' => $unitCost,
            'quality_status' => 'qualified',
            'is_frozen' => false,
            'source_document_no' => 'OPENING',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('inventory_balances')->insert([
            'clinic_id' => $clinicId,
            'inventory_item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'batch_id' => $batchId,
            'available_qty' => $quantity,
            'frozen_qty' => 0,
            'reserved_qty' => 0,
            'lock_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('inventory_movements')->insert([
            'clinic_id' => $clinicId,
            'inventory_item_id' => $itemId,
            'batch_id' => $batchId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'document_id' => null,
            'movement_type' => 'opening',
            'quantity_delta' => $quantity,
            'frozen_delta' => 0,
            'reserved_delta' => 0,
            'before_available' => 0,
            'after_available' => $quantity,
            'before_frozen' => 0,
            'after_frozen' => 0,
            'before_reserved' => 0,
            'after_reserved' => 0,
            'unit_cost' => $unitCost,
            'idempotency_key' => 'opening:'.$clinicId.':'.$itemId.':'.Str::uuid(),
            'operator_id' => 0,
            'occurred_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function clearInventoryData(): void
    {
        $tables = [
            'integration_logs', 'integration_jobs', 'drug_trace_events', 'drug_trace_codes', 'drug_trace_records',
            'supplier_settlement_items', 'supplier_settlements', 'supplier_settlement_applies',
            'inventory_reservations', 'inventory_movements', 'inventory_document_items', 'inventory_documents',
            'inventory_balances', 'inventory_batches', 'inventory_item_catalog_mappings', 'inventory_item_units',
            'inventory_items', 'warehouse_locations', 'warehouses',
            'supplier_qualifications', 'suppliers',
            'drug_stock_check_items', 'drug_stock_checks', 'drug_out_stocks', 'drug_in_stocks',
            'drug_apply_items', 'drug_applies', 'drug_batches',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }
    }
}
