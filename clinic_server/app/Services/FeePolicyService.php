<?php

namespace App\Services;

use App\Models\Clinic\ClinicSetting;
use App\Models\Fee\FeeItem;
use App\Models\Fee\SettlementRecord;
use App\Models\Patient\PrescriptionOrder;
use App\Services\Inventory\PrescriptionInventoryService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FeePolicyService
{
    public const FIELDS = ['doctor_price_edit', 'cashier_item_price_edit', 'cashier_total_edit',
        'fee_rounding', 'unpaid_auto_close', 'unpaid_close_hours', 'arrears_enabled', 'refund_return_drugs'];

    public function settings(int $clinicId): array
    {
        return array_intersect_key(ClinicSetting::valuesForClinic($clinicId), array_flip(self::FIELDS));
    }

    public function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public function roundCents(int $cents, string $mode): int
    {
        if ($mode === 'none') return $cents;
        $unit = str_ends_with($mode, 'yuan') ? 100 : 10;
        return match (explode('_', $mode)[0]) {
            'ceil' => intdiv($cents + $unit - 1, $unit) * $unit,
            'floor' => intdiv($cents, $unit) * $unit,
            'round' => intdiv($cents + intdiv($unit, 2), $unit) * $unit,
            default => $cents,
        };
    }

    public function assertCashier(): void
    {
        $context = app(WorkspaceContext::class);
        abort_unless($context->isClinic() && (in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true)
            || $context->hasAnyPermission(['SETTLEMENT_CASH', 'SETTLEMENT_ONLINE', 'SETTLEMENT_INSURANCE'])), 403, '无权限进行收费操作');
    }

    public function assertEditable(FeeItem $fee): void
    {
        $this->closeExpired((int) $fee->clinic_id);
        $fee->refresh();
        if (!in_array($fee->status, [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS], true)) {
            throw ValidationException::withMessages(['fee' => '已付款、退费或关闭的收费单不可修改']);
        }
    }

    public function prescriptions(FeeItem $fee)
    {
        $query = PrescriptionOrder::withoutGlobalScope('workspace_clinic')->where('clinic_id', $fee->clinic_id);
        if ($fee->type !== '药品费' || $fee->service_item_id) return $query->whereRaw('1=0')->get();
        return ($fee->visit_id ? $query->where('visit_id', $fee->visit_id) : $query->whereKey($fee->relate_id))->get();
    }

    public function closeExpired(?int $clinicId = null): int
    {
        $count = 0;
        $settings = ClinicSetting::query()->where('unpaid_auto_close', true)
            ->when($clinicId, fn ($query) => $query->where('clinic_id', $clinicId))->get();
        foreach ($settings as $setting) {
            $fees = FeeItem::withoutGlobalScope('workspace_clinic')->where('clinic_id', $setting->clinic_id)
                ->where('status', FeeItem::STATUS_UNPAID)
                ->where('created_at', '<=', now()->subHours($setting->unpaid_close_hours))->get();
            foreach ($fees as $fee) {
                $count += DB::transaction(function () use ($fee) {
                    $locked = FeeItem::withoutGlobalScope('workspace_clinic')->where('clinic_id', $fee->clinic_id)->whereKey($fee->id)->lockForUpdate()->first();
                    if (!$locked || $locked->status !== FeeItem::STATUS_UNPAID) return 0;
                    // 历史上已经发药的单据保留应收，不自动关闭。
                    $prescriptions = $this->prescriptions($locked);
                    if ($prescriptions->contains('inventory_status', 'dispensed')) return 0;
                    foreach ($prescriptions as $prescription) {
                        if ($prescription->inventory_status === 'reserved') {
                            app(PrescriptionInventoryService::class)->release($prescription, (object) ['id' => $prescription->doctor_id], 'fee-close:'.$locked->id);
                        }
                        $prescription->update(['status' => PrescriptionOrder::STATUS_INVALID, 'invalid_reason' => '收费单超时自动关闭']);
                    }
                    $locked->update(['status' => FeeItem::STATUS_CLOSED, 'is_held' => false]);
                    return 1;
                }, 3);
            }
        }
        return $count;
    }

    public function settle(object $user, array $data): array
    {
        $this->assertCashier();
        $clinicId = (int) app(WorkspaceContext::class)->clinicId;
        $this->closeExpired($clinicId);
        return DB::transaction(function () use ($user, $data, $clinicId) {
            $ids = array_map('intval', $data['fee_item_ids']);
            $fees = FeeItem::query()->where('clinic_id', $clinicId)->where('patient_id', $data['patient_id'])
                ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($fees->count() !== count($ids) || count(array_unique($ids)) !== count($ids) || $fees->isEmpty()) {
                throw ValidationException::withMessages(['fee_item_ids' => '收费项目与当前患者或诊所不匹配']);
            }
            foreach ($fees as $fee) {
                if (!in_array($fee->status, [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS], true)) {
                    throw ValidationException::withMessages(['fee_item_ids' => '收费项目已结算、退费或关闭，请刷新']);
                }
            }
            $policy = $this->settings($clinicId);
            $base = $fees->sum(fn ($fee) => $this->cents($fee->actual_amount));
            $input = isset($data['actual_amount']) ? $this->cents($data['actual_amount']) : $base;
            if ($input !== $base && !$policy['cashier_total_edit']) {
                throw ValidationException::withMessages(['actual_amount' => '诊所禁止修改整单金额']);
            }
            $pay = $this->roundCents($input, $policy['fee_rounding']);
            $payments = $data['payments'] ?? [['method' => '现金', 'amount' => $pay / 100]];
            $received = array_sum(array_map(fn ($payment) => $this->cents($payment['amount']), $payments));
            $change = $received - $pay;
            $cash = array_sum(array_map(fn ($payment) => $payment['method'] === '现金' ? $this->cents($payment['amount']) : 0, $payments));
            if ($change < 0 || $change > $cash) {
                throw ValidationException::withMessages(['payments' => $change < 0 ? '收款金额不足' : '非现金支付金额必须等于应收金额']);
            }
            $remainingChange = $change;
            foreach ($payments as &$payment) {
                if ($payment['method'] === '现金') {
                    $deduction = min($remainingChange, $this->cents($payment['amount']));
                    $payment['amount'] = ($this->cents($payment['amount']) - $deduction) / 100;
                    $remainingChange -= $deduction;
                }
            }
            unset($payment);
            $total = $fees->sum(fn ($fee) => $this->cents($fee->amount));
            $settlement = SettlementRecord::create([
                'clinic_id' => $clinicId, 'patient_id' => $data['patient_id'],
                'no' => 'SET'.now()->format('YmdHis').Str::random(8),
                'total' => $total / 100, 'discount' => ($total - $input) / 100,
                'actual_pay' => $pay / 100, 'rounding_adjustment' => ($pay - $input) / 100,
                'pay_type' => count($payments) > 1 ? '组合支付' : $payments[0]['method'],
                'insurance_pay' => collect($payments)->where('method', '医保')->sum('amount'),
                'personal_pay' => ($pay / 100) - collect($payments)->where('method', '医保')->sum('amount'),
                'payment_breakdown' => $payments, 'pay_no' => $data['pay_no'] ?? null,
                'pay_time' => now(), 'status' => 1, 'operator_id' => $user->id,
            ]);
            // 整单优惠与零头按金额分摊，最后一项补齐到分，保证退费总额等于实收。
            $allocated = 0;
            foreach ($fees as $index => $fee) {
                $share = $index === $fees->count() - 1 ? $pay - $allocated
                    : ($base > 0 ? intdiv($pay * $this->cents($fee->actual_amount), $base) : 0);
                $allocated += $share;
                $fee->update(['status' => FeeItem::STATUS_PAID, 'is_held' => false, 'paid_at' => now(), 'settlement_id' => $settlement->id, 'settled_amount' => $share / 100]);
            }
            return ['settlement' => $settlement->toArray(), 'fee_items' => $fees->toArray(),
                'received_amount' => $received / 100, 'change_amount' => $change / 100];
        }, 3);
    }

    public function updateLine(FeeItem $fee, array $data): void
    {
        $this->assertCashier();
        $this->assertEditable($fee);
        if (!$this->settings((int) $fee->clinic_id)['cashier_item_price_edit']) {
            throw ValidationException::withMessages(['unit_price' => '诊所禁止修改单项价格']);
        }
        DB::transaction(function () use ($fee, $data) {
            $locked = FeeItem::query()->whereKey($fee->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS], true)) {
                throw ValidationException::withMessages(['fee' => '收费单状态已变更']);
            }
            $price = $this->cents($data['unit_price']);
            $delta = 0;
            if ($data['kind'] === 'drug_item' && $locked->type === '药品费' && !$locked->service_item_id) {
                $prescriptionIds = $this->prescriptions($locked)->pluck('id');
                $line = \App\Models\Patient\PrescriptionDrugItem::query()->where('clinic_id', $locked->clinic_id)
                    ->whereIn('prescription_id', $prescriptionIds)->whereKey($data['line_id'])->lockForUpdate()->firstOrFail();
                $amount = (int) round($price * (float) $line->quantity);
                $delta = $amount - $this->cents($line->amount);
                $line->update(['unit_price' => $price / 100, 'amount' => $amount / 100]);
                $prescription = PrescriptionOrder::query()->whereKey($line->prescription_id)->lockForUpdate()->firstOrFail();
                $prescription->update(['amount' => max(0, $this->cents($prescription->amount) + $delta) / 100]);
            } elseif ($data['kind'] === 'examination' && $locked->type === '检查费' && !$locked->service_item_id) {
                $line = \App\Models\Patient\ExaminationOrder::query()->where('clinic_id', $locked->clinic_id)
                    ->where('visit_id', $locked->visit_id)->whereKey($data['line_id'])->lockForUpdate()->firstOrFail();
                $delta = $price - $this->cents($line->fee);
                $line->update(['fee' => $price / 100]);
            } elseif ($data['kind'] === 'fee' && $locked->service_item_id && $data['line_id'] === $locked->id) {
                $delta = $price - $this->cents($locked->amount);
            } else {
                throw ValidationException::withMessages(['line_id' => '该明细不属于当前收费单或不支持修改']);
            }
            $amount = $this->cents($locked->amount) + $delta;
            $actual = $amount - $this->cents($locked->discount);
            if ($amount < 0 || $actual < 0) throw ValidationException::withMessages(['unit_price' => '改价后金额低于已有减免']);
            $locked->update(['amount' => $amount / 100, 'actual_amount' => $actual / 100]);
        }, 3);
    }

    public function arrears(FeeItem $fee): void
    {
        $this->assertCashier();
        $this->assertEditable($fee);
        if (!$this->settings((int) $fee->clinic_id)['arrears_enabled']) {
            throw ValidationException::withMessages(['fee' => '诊所未开启欠费收费']);
        }
        $fee->update(['status' => FeeItem::STATUS_ARREARS, 'is_held' => false]);
    }

    public function refund(FeeItem $fee, object $user, string $reason): FeeItem
    {
        $this->assertCashier();
        return DB::transaction(function () use ($fee, $user, $reason) {
            $locked = FeeItem::query()->whereKey($fee->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== FeeItem::STATUS_PAID) {
                throw ValidationException::withMessages(['fee' => '只有已付款的收费单可以退费']);
            }
            if ($this->settings((int) $locked->clinic_id)['refund_return_drugs']) {
                foreach ($this->prescriptions($locked) as $prescription) {
                    app(PrescriptionInventoryService::class)->returnOnRefund($prescription, $user, 'fee-refund:'.$locked->id);
                    $prescription->update(['status' => PrescriptionOrder::STATUS_INVALID, 'invalid_reason' => $reason ?: '退费同时退药']);
                }
            }
            $amount = $locked->settled_amount ?? $locked->actual_amount;
            SettlementRecord::create([
                'clinic_id' => $locked->clinic_id, 'patient_id' => $locked->patient_id,
                'no' => 'REF'.now()->format('YmdHis').Str::random(8), 'total' => -$locked->amount,
                'discount' => 0, 'actual_pay' => -$amount, 'pay_type' => '退费', 'insurance_pay' => 0,
                'personal_pay' => -$amount, 'pay_time' => now(), 'status' => 1, 'operator_id' => $user->id,
            ]);
            $locked->update(['status' => FeeItem::STATUS_REFUNDED, 'discount_reason' => $reason ?: $locked->discount_reason]);
            return $locked;
        }, 3);
    }
}
