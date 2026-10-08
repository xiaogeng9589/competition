<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicServiceItem;
use App\Models\Drug\DrugCategory;
use App\Models\Drug\DrugInfo;
use App\Services\Inventory\InventoryLedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 单店处方选药演示目录，价格、厂家和库存均为演示数据。 */
class PrescriptionCatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $clinicId = (int) DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->whereNull('deleted_at')->value('id');
            $operatorId = (int) DB::table('users')->where('clinic_id', $clinicId)->where('username', 'doctor')->value('id');
            if (! $clinicId || ! $operatorId) {
                return;
            }

            $ledger = app(InventoryLedgerService::class);
            $warehouse = $ledger->defaultWarehouse($clinicId);
            $locationId = DB::table('warehouse_locations')->where('warehouse_id', $warehouse->id)
                ->where('enabled', true)->whereNull('deleted_at')->orderByDesc('is_default')->value('id');
            if (! $locationId) {
                $locationId = DB::table('warehouse_locations')->insertGetId([
                    'warehouse_id' => $warehouse->id, 'code' => 'RX-DEMO', 'name' => '处方演示库位',
                    'enabled' => true, 'is_default' => false, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $catalog = [
                '西药' => [
                    ['W01', '对乙酰氨基酚片', '0.5g×20片', '盒', 9.8, 80],
                    ['W02', '维生素B1片', '10mg×100片', '瓶', 6.5, 60],
                    ['W03', '葡萄糖酸钙咀嚼片', '0.5g×60片', '瓶', 18, 50],
                    ['W04', '口服补液盐散', '5.125g×6袋', '盒', 12, 50],
                ],
                '注射剂' => [
                    ['I01', '氯化钠注射液', '0.9% 250ml', '瓶', 4.5, 120],
                    ['I02', '葡萄糖注射液', '5% 250ml', '瓶', 5, 100],
                    ['I03', '葡萄糖氯化钠注射液', '250ml', '瓶', 6.5, 80],
                    ['I04', '灭菌注射用水', '10ml', '支', 1.8, 150],
                ],
                '中药饮片' => [
                    ['H01', '紫菀(优质)', '段', 'g', 0.12, 3000],
                    ['H02', '泽泻(优质)', '片', 'g', 0.08, 3000],
                    ['H03', '茯苓(特级)', '块', 'g', 0.09, 5000],
                    ['H04', '生姜', '片', 'g', 0.04, 2000],
                    ['H05', '柴胡', '段', 'g', 0.18, 3000],
                    ['H06', '苦杏仁', '粒', 'g', 0.1, 3000],
                    ['H07', '射干(优质)', '片', 'g', 0.14, 3000],
                    ['H08', '猪苓', '片', 'g', 0.2, 2000],
                    ['H09', '桂枝(优质)', '片', 'g', 0.05, 4000],
                    ['H10', '款冬花(优质)', '个', 'g', 0.22, 2000],
                    ['H11', '藿香', '段', 'g', 0.06, 3000],
                    ['H12', '炙甘草(优质)', '片', 'g', 0.08, 4000],
                    ['H13', '黄芩', '片', 'g', 0.11, 3000],
                    ['H14', '陈皮(优质)', '丝', 'g', 0.07, 4000],
                ],
                '外用药' => [
                    ['E01', '氧化锌软膏', '15g', '支', 8, 60],
                    ['E02', '尿素乳膏', '10% 20g', '支', 9.5, 50],
                    ['E03', '医用冷敷贴', '5片/盒', '盒', 18, 80],
                    ['E04', '医用敷料贴', '10片/盒', '盒', 12, 100],
                ],
            ];
            foreach ($catalog as $categoryName => $rows) {
                $category = DrugCategory::firstOrCreate(['clinic_id' => $clinicId, 'name' => $categoryName], [
                    'code' => 'DEMO-RX-CAT-'.array_search($categoryName, array_keys($catalog)),
                    'status' => 1, 'sort' => 20,
                ]);
                foreach ($rows as [$code, $name, $spec, $unit, $price, $stock]) {
                    $code = 'DEMO-RX-'.$code;
                    $cost = round($price * 0.6, 2);
                    $drug = DrugInfo::firstOrCreate(['clinic_id' => $clinicId, 'code' => $code], [
                        'category_id' => $category->id, 'name' => $name, 'generic_name' => $name,
                        'spec' => $spec, 'unit' => $unit, 'min_pack_unit' => $unit, 'min_pack_qty' => 1,
                        'type' => $categoryName === '中药饮片' ? '中药' : '西药',
                        'manufacturer' => '处方演示供应商', 'supplier_name' => '处方演示供应商',
                        'batch_no' => $code, 'expiry_date' => now()->addYears(2)->toDateString(),
                        'purchase_price' => $cost, 'sell_price' => $price, 'stock' => 0,
                        'warning_stock' => $unit === 'g' ? 200 : 10, 'status' => 1,
                    ]);
                    $this->seedOpeningStock($drug, $stock, $operatorId, (int) $warehouse->id, (int) $locationId, $ledger);
                }
            }

            foreach ([['换药护理', '护理费', 15], ['雾化治疗', '护理费', 25], ['中药代煎', '诊疗费', 8], ['中药调剂', '诊疗费', 5]] as [$name, $type, $price]) {
                $service = ClinicServiceItem::firstOrCreate(['clinic_id' => $clinicId, 'name' => $name], [
                    'category' => '治疗理疗', 'type' => $type, 'duration_minutes' => 20, 'price' => $price, 'enabled' => true,
                ]);
                if (! in_array($service->type, ['诊疗费', '检查费', '护理费'], true)) {
                    $service->update(['type' => $type]);
                }
            }
        }, 3);
    }

    private function seedOpeningStock(DrugInfo $drug, float $stock, int $operatorId, int $warehouseId, int $locationId, InventoryLedgerService $ledger): void
    {
        $now = now();
        $itemId = DB::table('inventory_items')->where('clinic_id', $drug->clinic_id)->where('drug_id', $drug->id)->whereNull('deleted_at')->value('id');
        if (! $itemId) {
            $itemId = DB::table('inventory_items')->insertGetId([
                'clinic_id' => $drug->clinic_id, 'drug_id' => $drug->id, 'item_type' => 'drug',
                'item_code' => $drug->code, 'name' => $drug->name, 'specification' => $drug->spec,
                'manufacturer' => $drug->manufacturer, 'minimum_unit' => $drug->unit,
                'warning_quantity' => $drug->warning_stock, 'reference_cost' => $drug->purchase_price,
                'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('inventory_item_units')->insert([
                'inventory_item_id' => $itemId, 'unit_name' => $drug->unit, 'conversion_to_minimum' => 1,
                'is_base' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $key = 'prescription-demo-opening:'.$drug->clinic_id.':'.$drug->id;
        if (DB::table('inventory_movements')->where('clinic_id', $drug->clinic_id)->where('idempotency_key', $key)->exists()) {
            return;
        }
        $batchId = DB::table('inventory_batches')->insertGetId([
            'clinic_id' => $drug->clinic_id, 'inventory_item_id' => $itemId,
            'warehouse_id' => $warehouseId, 'location_id' => $locationId, 'batch_no' => $drug->code,
            'expiry_date' => $drug->expiry_date->toDateString(), 'unit_cost' => $drug->purchase_price,
            'quality_status' => 'qualified', 'is_frozen' => false, 'source_document_no' => 'DEMO-RX-OPEN',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('inventory_balances')->insert([
            'clinic_id' => $drug->clinic_id, 'inventory_item_id' => $itemId, 'warehouse_id' => $warehouseId,
            'location_id' => $locationId, 'batch_id' => $batchId, 'available_qty' => 0,
            'frozen_qty' => 0, 'reserved_qty' => 0, 'lock_version' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $ledger->mutate((int) $drug->clinic_id, $batchId, $stock, 0, 0, 'opening', $operatorId, $key);
        DB::table('drug_batches')->insert([
            'clinic_id' => $drug->clinic_id, 'drug_id' => $drug->id, 'batch_no' => $drug->code,
            'production_date' => $now->copy()->subMonths(2)->toDateString(), 'expiry_date' => $drug->expiry_date->toDateString(),
            'quantity' => $stock, 'purchase_price' => $drug->purchase_price, 'sell_price' => $drug->sell_price,
            'supplier' => $drug->supplier_name, 'manufacturer' => $drug->manufacturer,
            'status' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
