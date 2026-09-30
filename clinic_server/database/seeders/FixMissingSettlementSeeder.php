<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Fee\SettlementRecord;
use App\Models\Fee\FeeItem;
use Illuminate\Support\Str;

/**
 * 补建缺失的结算记录
 * fee_item id=16 在 markPaid 修复前已标记为已付款，但没有对应的结算记录
 */
class FixMissingSettlementSeeder extends Seeder
{
    public function run(): void
    {
        $feeItem = FeeItem::find(16);
        if (!$feeItem || $feeItem->status !== FeeItem::STATUS_PAID) {
            $this->command->info('fee_item #16 不存在或未付款，跳过');
            return;
        }

        // 检查是否已有结算记录（避免重复执行）
        $exists = SettlementRecord::where('patient_id', $feeItem->patient_id)
            ->where('actual_pay', $feeItem->actual_amount)
            ->where('pay_time', $feeItem->paid_at)
            ->exists();

        if ($exists) {
            $this->command->info('fee_item #16 的结算记录已存在，跳过');
            return;
        }

        SettlementRecord::create([
            'clinic_id' => $feeItem->clinic_id,
            'patient_id' => $feeItem->patient_id,
            'no' => 'SET' . now()->format('YmdHis') . Str::random(6),
            'total' => $feeItem->amount,
            'discount' => $feeItem->discount,
            'actual_pay' => $feeItem->actual_amount,
            'pay_type' => '现金',
            'insurance_pay' => 0,
            'personal_pay' => $feeItem->actual_amount,
            'pay_no' => null,
            'pay_time' => $feeItem->paid_at,
            'status' => 1,
            'operator_id' => 2,
        ]);

        $this->command->info('已为 fee_item #16 补建结算记录');
    }
}
