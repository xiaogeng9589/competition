<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PharmacyDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
            $doctorId = DB::table('users')->where('username', 'doctor')->where('clinic_id', $clinicId)->value('id');
            if (! $clinicId || ! $doctorId) {
                return;
            }

            $now = now();
            $warehouseId = DB::table('warehouses')->where('clinic_id', $clinicId)->where('enabled', true)
                ->orderByDesc('is_default')->value('id');
            if (! $warehouseId) {
                $warehouseId = DB::table('warehouses')->insertGetId([
                    'clinic_id' => $clinicId, 'code' => 'MAIN', 'name' => '默认仓库',
                    'is_default' => true, 'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $locationId = DB::table('warehouse_locations')->where('warehouse_id', $warehouseId)
                ->where('enabled', true)->orderByDesc('is_default')->value('id');
            if (! $locationId) {
                $locationId = DB::table('warehouse_locations')->insertGetId([
                    'warehouse_id' => $warehouseId, 'code' => 'A-01', 'name' => '默认库位',
                    'is_default' => true, 'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $samples = [
                ['DEMO-RX-001', '林青', '维生素C片', 1, '每日一次'],
                ['DEMO-RX-002', '许明', '布洛芬片', 2, '疼痛时服用'],
            ];
            foreach ($samples as [$no, $patientName, $drugName, $quantity, $frequency]) {
                $patientId = DB::table('patient_infos')->where('clinic_id', $clinicId)
                    ->where('name', $patientName)->value('id');
                $visitId = DB::table('patient_visit_records')->where('clinic_id', $clinicId)
                    ->where('patient_id', $patientId)->orderByDesc('id')->value('id');
                $drug = DB::table('drug_infos')->where('clinic_id', $clinicId)
                    ->where('name', $drugName)->first();
                if (! $visitId || ! $drug) {
                    continue;
                }

                $itemId = DB::table('inventory_items')->where('clinic_id', $clinicId)
                    ->where('drug_id', $drug->id)->value('id');
                if (! $itemId) {
                    $itemId = DB::table('inventory_items')->insertGetId([
                        'clinic_id' => $clinicId, 'drug_id' => $drug->id, 'item_type' => 'drug',
                        'item_code' => 'DEMO-DRUG-'.$drug->id, 'name' => $drug->name,
                        'specification' => $drug->spec, 'manufacturer' => $drug->manufacturer,
                        'minimum_unit' => $drug->min_pack_unit ?: ($drug->unit ?: '盒'),
                        'warning_quantity' => $drug->warning_stock ?: 0,
                        'reference_cost' => $drug->purchase_price ?: 0,
                        'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('inventory_item_units')->insert([
                        'inventory_item_id' => $itemId,
                        'unit_name' => $drug->min_pack_unit ?: ($drug->unit ?: '盒'),
                        'conversion_to_minimum' => 1, 'is_base' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                $hasBalance = DB::table('inventory_balances')->where('clinic_id', $clinicId)
                    ->where('inventory_item_id', $itemId)->where('warehouse_id', $warehouseId)->exists();
                if (! $hasBalance) {
                    $openingQuantity = max(10, (float) $drug->stock);
                    $batchId = DB::table('inventory_batches')->insertGetId([
                        'clinic_id' => $clinicId, 'inventory_item_id' => $itemId,
                        'warehouse_id' => $warehouseId, 'location_id' => $locationId,
                        'batch_no' => 'DEMO-RX-OPEN-'.$drug->id,
                        'expiry_date' => $now->copy()->addYears(2)->toDateString(),
                        'unit_cost' => $drug->purchase_price ?: 0,
                        'quality_status' => 'qualified', 'is_frozen' => false,
                        'source_document_no' => 'DEMO-RX-OPEN',
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('inventory_balances')->insert([
                        'clinic_id' => $clinicId, 'inventory_item_id' => $itemId,
                        'warehouse_id' => $warehouseId, 'location_id' => $locationId,
                        'batch_id' => $batchId, 'available_qty' => $openingQuantity,
                        'frozen_qty' => 0, 'reserved_qty' => 0, 'lock_version' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    DB::table('inventory_movements')->insert([
                        'clinic_id' => $clinicId, 'inventory_item_id' => $itemId,
                        'batch_id' => $batchId, 'warehouse_id' => $warehouseId,
                        'location_id' => $locationId, 'movement_type' => 'opening',
                        'quantity_delta' => $openingQuantity, 'frozen_delta' => 0, 'reserved_delta' => 0,
                        'before_available' => 0, 'after_available' => $openingQuantity,
                        'before_frozen' => 0, 'after_frozen' => 0,
                        'before_reserved' => 0, 'after_reserved' => 0,
                        'unit_cost' => $drug->purchase_price ?: 0,
                        'idempotency_key' => 'demo-rx-opening:'.$clinicId.':'.$itemId,
                        'operator_id' => $doctorId, 'occurred_at' => $now,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                if (DB::table('prescription_orders')->where('no', $no)->exists()) {
                    continue;
                }
                $price = (float) $drug->sell_price;
                $prescriptionId = DB::table('prescription_orders')->insertGetId([
                    'clinic_id' => $clinicId, 'visit_id' => $visitId,
                    'patient_id' => $patientId, 'doctor_id' => $doctorId,
                    'no' => $no, 'status' => 1, 'inventory_status' => 'unreserved',
                    'amount' => $price * $quantity,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('prescription_drug_items')->insert([
                    'prescription_id' => $prescriptionId, 'clinic_id' => $clinicId,
                    'drug_id' => $drug->id, 'spec' => $drug->spec,
                    'dosage' => 1, 'unit' => $drug->min_pack_unit ?: ($drug->unit ?: '盒'),
                    'frequency' => $frequency, 'course' => 3,
                    'quantity' => $quantity, 'unit_price' => $price,
                    'amount' => $price * $quantity,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }, 3);
    }
}
