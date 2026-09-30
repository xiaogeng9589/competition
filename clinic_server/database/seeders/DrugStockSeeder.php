<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * 库存数据初始化 Seeder
 *
 * 为诊所1（阳光社区诊所）的药品补充批次、入库、出库记录，
 * 确保 drug_batches 批次库存与 drug_infos 总库存一致。
 *
 * 操作人：
 *   2=阳光诊所管理员, 4=李明(药剂师助理), 7=陈强(药剂师)
 */
class DrugStockSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $clinicId = 1;
        $operatorAdmin = 2;  // 阳光诊所管理员
        $operatorPharmacist = 7; // 陈强（药剂师）

        // 获取诊所1所有有库存但没有批次的药品
        $drugsWithoutBatches = DB::table('drug_infos')
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->where('stock', '>', 0)
            ->whereNotExists(function ($query) use ($clinicId) {
                $query->select(DB::raw(1))
                    ->from('drug_batches')
                    ->whereColumn('drug_batches.drug_id', 'drug_infos.id')
                    ->where('drug_batches.clinic_id', $clinicId)
                    ->whereNull('drug_batches.deleted_at');
            })
            ->whereNull('deleted_at')
            ->get();

        $this->command->info("发现 {$drugsWithoutBatches->count()} 个药品有库存但无批次记录，开始补充...");

        $batchCount = 0;
        $inStockCount = 0;
        $inNo = 1000;

        foreach ($drugsWithoutBatches as $drug) {
            $stock = (float) $drug->stock;
            $purchasePrice = (float) $drug->purchase_price;
            $sellPrice = (float) $drug->sell_price;

            // 修正采购价为0的情况：按售价的60%估算
            if ($purchasePrice <= 0) {
                $purchasePrice = round($sellPrice * 0.6, 2);
                DB::table('drug_infos')->where('id', $drug->id)->update([
                    'purchase_price' => $purchasePrice,
                    'updated_at' => $now,
                ]);
            }

            // 为每个药品创建2个批次（模拟不同时间采购）
            $batch1Qty = round($stock * 0.4, 2);
            $batch2Qty = round($stock - $batch1Qty, 2);

            // 批次1：较早采购，效期较近
            $batch1No = 'B' . date('Ymd') . '-' . str_pad($drug->id, 4, '0', STR_PAD_LEFT) . 'A';
            $batch1Production = Carbon::now()->subMonths(8);
            $batch1Expiry = Carbon::now()->addMonths(16);

            $batch1Id = DB::table('drug_batches')->insertGetId([
                'clinic_id' => $clinicId,
                'drug_id' => $drug->id,
                'batch_no' => $batch1No,
                'production_date' => $batch1Production->toDateString(),
                'expiry_date' => $batch1Expiry->toDateString(),
                'quantity' => $batch1Qty,
                'purchase_price' => $purchasePrice,
                'sell_price' => $sellPrice,
                'supplier' => $drug->manufacturer,
                'manufacturer' => $drug->manufacturer,
                'status' => 1,
                'maintenance_status' => 'normal',
                'created_at' => $now->copy()->subMonths(6),
                'updated_at' => $now,
            ]);

            // 批次2：较新采购，效期较远
            $batch2No = 'B' . date('Ymd') . '-' . str_pad($drug->id, 4, '0', STR_PAD_LEFT) . 'B';
            $batch2Production = Carbon::now()->subMonths(2);
            $batch2Expiry = Carbon::now()->addMonths(22);

            $batch2Id = DB::table('drug_batches')->insertGetId([
                'clinic_id' => $clinicId,
                'drug_id' => $drug->id,
                'batch_no' => $batch2No,
                'production_date' => $batch2Production->toDateString(),
                'expiry_date' => $batch2Expiry->toDateString(),
                'quantity' => $batch2Qty,
                'purchase_price' => $purchasePrice,
                'sell_price' => $sellPrice,
                'supplier' => $drug->manufacturer,
                'manufacturer' => $drug->manufacturer,
                'status' => 1,
                'maintenance_status' => 'normal',
                'created_at' => $now->copy()->subMonths(1),
                'updated_at' => $now,
            ]);

            $batchCount += 2;

            // 创建对应的入库记录
            $inNo++;
            DB::table('drug_in_stocks')->insert([
                'in_no' => 'IN' . date('Ymd') . str_pad($inNo, 6, '0', STR_PAD_LEFT),
                'clinic_id' => $clinicId,
                'drug_id' => $drug->id,
                'batch_id' => $batch1Id,
                'quantity' => $batch1Qty,
                'price' => $purchasePrice,
                'batch_no' => $batch1No,
                'production_date' => $batch1Production->toDateString(),
                'expiry_date' => $batch1Expiry->toDateString(),
                'manufacturer' => $drug->manufacturer,
                'supplier' => $drug->manufacturer,
                'in_time' => $now->copy()->subMonths(6),
                'operator_id' => $operatorPharmacist,
                'acceptance_status' => 2,
                'acceptance_person_id' => $operatorPharmacist,
                'acceptance_time' => $now->copy()->subMonths(6),
                'appearance_check' => 1,
                'package_check' => 1,
                'label_check' => 1,
                'document_check' => 1,
                'created_at' => $now->copy()->subMonths(6),
                'updated_at' => $now,
            ]);

            $inNo++;
            DB::table('drug_in_stocks')->insert([
                'in_no' => 'IN' . date('Ymd') . str_pad($inNo, 6, '0', STR_PAD_LEFT),
                'clinic_id' => $clinicId,
                'drug_id' => $drug->id,
                'batch_id' => $batch2Id,
                'quantity' => $batch2Qty,
                'price' => $purchasePrice,
                'batch_no' => $batch2No,
                'production_date' => $batch2Production->toDateString(),
                'expiry_date' => $batch2Expiry->toDateString(),
                'manufacturer' => $drug->manufacturer,
                'supplier' => $drug->manufacturer,
                'in_time' => $now->copy()->subMonths(1),
                'operator_id' => $operatorPharmacist,
                'acceptance_status' => 2,
                'acceptance_person_id' => $operatorPharmacist,
                'acceptance_time' => $now->copy()->subMonths(1),
                'appearance_check' => 1,
                'package_check' => 1,
                'label_check' => 1,
                'document_check' => 1,
                'created_at' => $now->copy()->subMonths(1),
                'updated_at' => $now,
            ]);

            $inStockCount += 2;
        }

        $this->command->info("补充了 {$batchCount} 条批次记录，{$inStockCount} 条入库记录");

        // ========== 补充一些出库记录（模拟日常出库） ==========
        $outStockData = [];
        $outNo = 2000;

        // 选几个常用西药做出库
        $outDrugs = [
            ['drug_id' => 64, 'name' => '阿莫西林胶囊', 'qty' => 5],
            ['drug_id' => 66, 'name' => '布洛芬缓释胶囊', 'qty' => 3],
            ['drug_id' => 67, 'name' => '对乙酰氨基酚片', 'qty' => 8],
            ['drug_id' => 69, 'name' => '阿奇霉素片', 'qty' => 2],
            ['drug_id' => 74, 'name' => '复方氨酚烷胺片', 'qty' => 10],
            ['drug_id' => 75, 'name' => '连花清瘟胶囊', 'qty' => 6],
            ['drug_id' => 76, 'name' => '板蓝根颗粒', 'qty' => 12],
            ['drug_id' => 71, 'name' => '奥美拉唑肠溶胶囊', 'qty' => 4],
        ];

        foreach ($outDrugs as $outDrug) {
            // 检查药品是否存在
            $drugExists = DB::table('drug_infos')
                ->where('id', $outDrug['drug_id'])
                ->where('clinic_id', $clinicId)
                ->whereNull('deleted_at')
                ->first();

            if (!$drugExists) {
                continue;
            }

            // 获取该药品最早效期的批次
            $batch = DB::table('drug_batches')
                ->where('drug_id', $outDrug['drug_id'])
                ->where('clinic_id', $clinicId)
                ->where('status', 1)
                ->where('quantity', '>', 0)
                ->whereNull('deleted_at')
                ->orderBy('expiry_date', 'asc')
                ->first();

            if (!$batch || $batch->quantity < $outDrug['qty']) {
                continue;
            }

            $outNo++;
            $outTime = $now->copy()->subDays(rand(1, 14));

            $outStockData[] = [
                'out_no' => 'OUT' . date('Ymd') . str_pad($outNo, 6, '0', STR_PAD_LEFT),
                'clinic_id' => $clinicId,
                'drug_id' => $outDrug['drug_id'],
                'batch_id' => $batch->id,
                'batch_no' => $batch->batch_no,
                'prescription_id' => null,
                'quantity' => $outDrug['qty'],
                'price' => $batch->sell_price,
                'type' => '1',
                'out_time' => $outTime,
                'operator_id' => $operatorPharmacist,
                'recipient_id' => null,
                'remark' => '门诊处方出库',
                'is_near_expiry' => 0,
                'created_at' => $outTime,
                'updated_at' => $outTime,
            ];

            // 扣减批次库存
            DB::table('drug_batches')
                ->where('id', $batch->id)
                ->decrement('quantity', $outDrug['qty']);

            // 扣减药品总库存
            DB::table('drug_infos')
                ->where('id', $outDrug['drug_id'])
                ->decrement('stock', $outDrug['qty']);
        }

        if (!empty($outStockData)) {
            DB::table('drug_out_stocks')->insert($outStockData);
        }

        $this->command->info("补充了 " . count($outStockData) . " 条出库记录");

        // ========== 修正已有入库记录中采购价为0的问题 ==========
        $zeroPriceInStocks = DB::table('drug_in_stocks')
            ->where('price', 0)
            ->whereNull('deleted_at')
            ->get();

        foreach ($zeroPriceInStocks as $inStock) {
            $drug = DB::table('drug_infos')->find($inStock->drug_id);
            if ($drug) {
                $fixedPrice = (float) $drug->purchase_price > 0
                    ? $drug->purchase_price
                    : round((float) $drug->sell_price * 0.6, 2);

                DB::table('drug_in_stocks')
                    ->where('id', $inStock->id)
                    ->update(['price' => $fixedPrice, 'updated_at' => $now]);
            }
        }

        if ($zeroPriceInStocks->count() > 0) {
            $this->command->info("修正了 {$zeroPriceInStocks->count()} 条采购价为0的入库记录");
        }

        $this->command->info('库存数据初始化完成！');
    }
}
