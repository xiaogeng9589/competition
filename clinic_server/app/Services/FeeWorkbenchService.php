<?php

namespace App\Services;

use App\Models\Fee\FeeItem;
use App\Models\Patient\PrescriptionOrder;
use App\Services\Inventory\PrescriptionInventoryService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeWorkbenchService
{
    public function apply(object $user, array $data): void
    {
        $policy = app(FeePolicyService::class);
        $policy->assertCashier();
        $clinicId = (int) app(WorkspaceContext::class)->clinicId;
        $policy->closeExpired($clinicId);

        DB::transaction(function () use ($user, $data, $policy, $clinicId) {
            $ids = $data['fee_item_ids'];
            $fees = FeeItem::where('clinic_id', $clinicId)->where('patient_id', $data['patient_id'])
                ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($fees->count() !== count($ids) || $fees->isEmpty()) {
                throw ValidationException::withMessages(['fee_item_ids' => '收费单与当前患者或诊所不匹配']);
            }
            foreach ($fees as $fee) {
                if (!in_array($fee->status, [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS], true)) {
                    throw ValidationException::withMessages(['fee_item_ids' => '收费单已结算、退费或关闭，请刷新']);
                }
            }
            if ($data['action'] === 'arrears' && ! $policy->settings($clinicId)['arrears_enabled']) {
                throw ValidationException::withMessages(['action' => '诊所未开启欠费收费']);
            }
            // 先验证整批单据，避免部分关闭或关闭已发药的应收账款。
            $prescriptions = [];
            if ($data['action'] === 'close') {
                foreach ($fees as $fee) {
                    $prescriptions[$fee->id] = PrescriptionOrder::where('clinic_id', $clinicId)
                        ->whereIn('id', $policy->prescriptions($fee)->modelKeys())->orderBy('id')->lockForUpdate()->get();
                    if ($fee->status === FeeItem::STATUS_ARREARS || $prescriptions[$fee->id]->contains('inventory_status', 'dispensed')) {
                        throw ValidationException::withMessages(['action' => '欠费单或已发药单不可关闭']);
                    }
                }
            }
            foreach ($fees as $fee) {
                if ($data['action'] === 'close') {
                    foreach ($prescriptions[$fee->id] as $prescription) {
                        if ($prescription->inventory_status === 'reserved') {
                            app(PrescriptionInventoryService::class)->release($prescription, $user, 'fee-close:'.$fee->id);
                        }
                        $prescription->update(['status' => PrescriptionOrder::STATUS_INVALID, 'invalid_reason' => '收费单手动关闭']);
                    }
                    $fee->update(['status' => FeeItem::STATUS_CLOSED, 'is_held' => false]);
                } elseif ($data['action'] === 'arrears') {
                    $fee->update(['status' => FeeItem::STATUS_ARREARS, 'is_held' => false]);
                } else {
                    $fee->update(['is_held' => $data['action'] === 'hold']);
                }
            }
        }, 3);
    }
}
