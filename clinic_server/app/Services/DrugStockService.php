<?php

namespace App\Services;

use App\Models\Drug\DrugBatch;
use App\Models\Drug\DrugInfo;
use App\Models\Drug\DrugInStock;
use App\Models\Drug\DrugOutStock;
use App\Models\Drug\DrugStockCheck;
use App\Models\Drug\DrugStockCheckItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Exception;

class DrugStockService
{
    /**
     * 药品入库（创建批次并更新库存）
     */
    public function stockIn(array $data)
    {
        return DB::transaction(function () use ($data) {
            $drug = DrugInfo::findOrFail($data['drug_id']);

            // 检查药品是否启用
            if ($drug->status != 1) {
                throw new Exception('药品已禁用，无法入库');
            }

            // 查找或创建批次（加入 clinic_id 隔离）
            $batch = DrugBatch::firstOrCreate(
                [
                    'clinic_id' => $data['clinic_id'],
                    'drug_id' => $data['drug_id'],
                    'batch_no' => $data['batch_no'],
                    'expiry_date' => $data['expiry_date']
                ],
                [
                    'production_date' => $data['production_date'] ?? null,
                    'purchase_price' => $data['purchase_price'],
                    'sell_price' => $data['sell_price'] ?? $drug->sell_price,
                    'supplier' => $data['supplier'] ?? null,
                    'manufacturer' => $data['manufacturer'] ?? $drug->manufacturer,
                    'quantity' => 0,
                    'status' => 1
                ]
            );

            // 同批次重复入库时，更新采购价和供应商（以最新一次入库为准）
            if (!$batch->wasRecentlyCreated) {
                $batch->update([
                    'purchase_price' => $data['purchase_price'],
                    'sell_price' => $data['sell_price'] ?? $batch->sell_price,
                    'supplier' => $data['supplier'] ?? $batch->supplier,
                ]);
            }

            // 更新批次库存
            $batch->increment('quantity', $data['quantity']);

            // 更新药品总库存
            $drug->increment('stock', $data['quantity']);

            $drugUpdates = [];
            if (isset($data['medicare_code'])) {
                $drugUpdates['medicare_code'] = $data['medicare_code'];
            }
            if (isset($data['medicare_type'])) {
                $drugUpdates['medicare_type'] = $data['medicare_type'];
            }
            $drug->update($drugUpdates);

            // 创建入库记录
            $inStock = DrugInStock::create([
                'clinic_id' => $data['clinic_id'],
                'drug_id' => $data['drug_id'],
                'batch_id' => $batch->id,
                'in_no' => $data['in_no'] ?? $this->generateInNo(),
                'quantity' => $data['quantity'],
                'price' => $data['purchase_price'],
                'batch_no' => $data['batch_no'],
                'production_date' => $data['production_date'] ?? null,
                'expiry_date' => $data['expiry_date'],
                'manufacturer' => $data['manufacturer'] ?? $drug->manufacturer,
                'supplier' => $data['supplier'] ?? null,
                'remark' => $data['remark'] ?? null,
                'in_time' => $data['in_time'] ?? now(),
                'operator_id' => $data['operator_id']
            ]);

            return $inStock->load(['drug', 'batch', 'operator']);
        });
    }

    /**
     * 药品出库（先进先出，扣减批次库存）
     */
    public function stockOut(array $data)
    {
        return DB::transaction(function () use ($data) {
            $drug = DrugInfo::findOrFail($data['drug_id']);

            // 检查药品是否启用
            if ($drug->status != 1) {
                throw new Exception('药品已禁用，无法出库');
            }

            // 检查总库存
            if ($drug->stock < $data['quantity']) {
                throw new Exception('库存不足，当前库存：' . $drug->stock);
            }

            $remainingQty = $data['quantity'];
            $outRecords = [];

            // 获取可用批次（先进先出：按效期升序）
            $batches = DrugBatch::where('drug_id', $data['drug_id'])
                ->where('clinic_id', $data['clinic_id'])
                ->where('status', 1)
                ->where('quantity', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->get();

            if ($batches->isEmpty()) {
                throw new Exception('没有可用的批次库存');
            }

            foreach ($batches as $batch) {
                if ($remainingQty <= 0) break;

                // 检查批次是否过期
                if ($batch->isExpired()) {
                    continue;
                }

                // 计算本批次出库数量
                $outQty = min($remainingQty, $batch->quantity);

                // 扣减批次库存
                $batch->decrement('quantity', $outQty);

                // 创建出库记录
                $outRecord = DrugOutStock::create([
                    'clinic_id' => $data['clinic_id'],
                    'drug_id' => $data['drug_id'],
                    'batch_id' => $batch->id,
                    'out_no' => $data['out_no'] ?? $this->generateOutNo(),
                    'batch_no' => $batch->batch_no,
                    'prescription_id' => $data['prescription_id'] ?? null,
                    'quantity' => $outQty,
                    'price' => $batch->sell_price,
                    'type' => $data['type'] ?? 1,
                    'remark' => $data['remark'] ?? null,
                    'out_time' => $data['out_time'] ?? now(),
                    'operator_id' => $data['operator_id'],
                    'recipient_id' => $data['recipient_id'] ?? null
                ]);

                $outRecords[] = $outRecord;
                $remainingQty -= $outQty;
            }

            if ($remainingQty > 0) {
                throw new Exception('可用批次库存不足，还需：' . $remainingQty);
            }

            // 更新药品总库存
            $drug->decrement('stock', $data['quantity']);

            return $outRecords;
        });
    }

    /**
     * 库存盘点
     */
    public function stockCheck(array $data)
    {
        return DB::transaction(function () use ($data) {
            // 创建盘点单
            $check = DrugStockCheck::create([
                'clinic_id' => $data['clinic_id'],
                'check_date' => $data['check_date'] ?? now(),
                'checker_id' => $data['checker_id'],
                'status' => 1 // 1盘点中
            ]);

            // 创建盘点明细
            foreach ($data['items'] as $item) {
                $drug = DrugInfo::find($item['drug_id']);

                DrugStockCheckItem::create([
                    'check_id' => $check->id,
                    'drug_id' => $item['drug_id'],
                    'system_stock' => $drug->stock,
                    'actual_stock' => $item['actual_stock'],
                    'difference' => $item['actual_stock'] - $drug->stock,
                    'remark' => $item['remark'] ?? null
                ]);
            }

            return $check->load('items.drug');
        });
    }

    /**
     * 确认盘点（更新库存）
     */
    public function confirmCheck($checkId, $auditorId)
    {
        return DB::transaction(function () use ($checkId, $auditorId) {
            $check = DrugStockCheck::with('items')->findOrFail($checkId);

            if ($check->status != 1) {
                throw new Exception('盘点单状态不正确');
            }

            foreach ($check->items as $item) {
                $drug = DrugInfo::find($item->drug_id);
                $difference = $item->actual_stock - $drug->stock;

                // 更新药品库存为实际库存
                $drug->update(['stock' => $item->actual_stock]);

                // 同步调整批次库存，按 FIFO 顺序分摊差异
                if ($difference != 0) {
                    $batches = DrugBatch::where('drug_id', $item->drug_id)
                        ->where('clinic_id', $check->clinic_id)
                        ->where('status', 1)
                        ->where('quantity', '>', 0)
                        ->orderBy('expiry_date', 'asc')
                        ->get();

                    if ($difference < 0) {
                        // 盘亏：从最早效期批次扣减
                        $remaining = abs($difference);
                        foreach ($batches as $batch) {
                            if ($remaining <= 0) {
                                break;
                            }
                            $deduct = min($remaining, $batch->quantity);
                            $batch->decrement('quantity', $deduct);
                            $remaining -= $deduct;
                        }
                    } else {
                        // 盘盈：加到最新效期批次（如果有批次的话）
                        $latestBatch = DrugBatch::where('drug_id', $item->drug_id)
                            ->where('clinic_id', $check->clinic_id)
                            ->where('status', 1)
                            ->orderBy('expiry_date', 'desc')
                            ->first();
                        if ($latestBatch) {
                            $latestBatch->increment('quantity', $difference);
                        }
                    }
                }

                // 标记盘点明细已调整
                $item->update(['is_adjusted' => 1]);
            }

            // 更新盘点单状态
            $check->update([
                'status' => 2, // 2已完成
                'auditor_id' => $auditorId
            ]);

            return $check;
        });
    }

    /**
     * 获取效期预警列表
     */
    public function getExpiryAlerts($clinicId, $warningDays = 90)
    {
        return DrugBatch::with(['drug', 'clinic'])
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->where('quantity', '>', 0)
            ->nearExpiry($warningDays)
            ->orderBy('expiry_date', 'asc')
            ->get()
            ->map(function ($batch) {
                return [
                    'id' => $batch->id,
                    'drug_name' => $batch->drug->name,
                    'drug_code' => $batch->drug->code,
                    'batch_no' => $batch->batch_no,
                    'quantity' => $batch->quantity,
                    'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                    'remaining_days' => $batch->remaining_days,
                    'manufacturer' => $batch->manufacturer,
                    'alert_level' => $batch->remaining_days <= 30 ? 'danger' : 'warning'
                ];
            });
    }

    /**
     * 获取库存预警列表（库存不足/超量）
     */
    public function getStockAlerts($clinicId)
    {
        $lowStock = DrugInfo::with('category')
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->lowStock()
            ->get()
            ->map(function ($drug) {
                return [
                    'type' => 'low',
                    'drug_id' => $drug->id,
                    'drug_name' => $drug->name,
                    'drug_code' => $drug->code,
                    'category' => $drug->category->name ?? '-',
                    'current_stock' => $drug->stock,
                    'min_stock' => $drug->min_stock,
                    'difference' => $drug->min_stock - $drug->stock
                ];
            });

        $overStock = DrugInfo::with('category')
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->overStock()
            ->get()
            ->map(function ($drug) {
                return [
                    'type' => 'over',
                    'drug_id' => $drug->id,
                    'drug_name' => $drug->name,
                    'drug_code' => $drug->code,
                    'category' => $drug->category->name ?? '-',
                    'current_stock' => $drug->stock,
                    'max_stock' => $drug->max_stock,
                    'difference' => $drug->stock - $drug->max_stock
                ];
            });

        return $lowStock->concat($overStock);
    }

    /**
     * 生成入库单号
     */
    private function generateInNo()
    {
        return 'IN' . date('YmdHis') . rand(1000, 9999);
    }

    /**
     * 生成出库单号
     */
    private function generateOutNo()
    {
        return 'OUT' . date('YmdHis') . rand(1000, 9999);
    }
}
