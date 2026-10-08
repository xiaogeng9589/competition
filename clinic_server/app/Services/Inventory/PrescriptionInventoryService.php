<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryException;
use App\Models\Inventory\InventoryReservation;
use App\Models\Patient\PrescriptionOrder;
use Illuminate\Support\Facades\DB;

class PrescriptionInventoryService
{
    public function __construct(private readonly InventoryLedgerService $ledger) {}

    public function reserve(PrescriptionOrder $prescription, object $operator, string $idempotencyKey): PrescriptionOrder
    {
        return DB::transaction(function () use ($prescription, $operator, $idempotencyKey) {
            $locked = PrescriptionOrder::query()->with('drugItems')->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($locked->inventory_status === 'reserved') {
                return $locked;
            }
            if (in_array($locked->inventory_status, ['dispensed', 'released'], true)) {
                throw new InventoryException('处方当前库存状态不允许预占', 409, 40960);
            }
            $warehouse = $this->ledger->defaultWarehouse((int) $locked->clinic_id);
            foreach ($locked->drugItems as $drugLine) {
                $item = DB::table('inventory_items')
                    ->where('clinic_id', $locked->clinic_id)
                    ->where('drug_id', $drugLine->drug_id)
                    ->where('enabled', true)
                    ->whereNull('deleted_at')
                    ->first();
                if (! $item) {
                    throw new InventoryException("处方药品{$drugLine->drug_id}未建立库存档案", 409, 40961);
                }
                $allocations = $this->ledger->allocateFefo((int) $locked->clinic_id, (int) $warehouse->id, (int) $item->id, (float) $drugLine->quantity);
                foreach ($allocations as $index => $allocation) {
                    $reservationKey = "{$idempotencyKey}:{$drugLine->id}:{$index}";
                    $this->ledger->mutate((int) $locked->clinic_id, $allocation['batch_id'], 0, 0, $allocation['quantity'], 'reserve', (int) $operator->id, 'reserve:'.$reservationKey);
                    InventoryReservation::query()->firstOrCreate([
                        'prescription_id' => $locked->id,
                        'batch_id' => $allocation['batch_id'],
                        'idempotency_key' => $reservationKey,
                    ], [
                        'clinic_id' => $locked->clinic_id,
                        'prescription_item_id' => $drugLine->id,
                        'inventory_item_id' => $item->id,
                        'quantity' => $allocation['quantity'],
                        'status' => 'active',
                        'reserved_at' => now(),
                        'expires_at' => now()->addMinutes((int) config('inventory.reservation_ttl_minutes', 120)),
                    ]);
                }
            }
            $locked->update(['inventory_status' => 'reserved', 'inventory_message' => null, 'inventory_reserved_at' => now()]);

            return $locked->fresh('drugItems');
        }, 3);
    }

    public function release(PrescriptionOrder $prescription, object $operator, string $idempotencyKey): PrescriptionOrder
    {
        return DB::transaction(function () use ($prescription, $operator, $idempotencyKey) {
            $locked = PrescriptionOrder::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->inventory_status, ['released', 'unreserved', 'shortage'], true)) {
                return $locked;
            }
            if ($locked->inventory_status === 'dispensed') {
                throw new InventoryException('已发药处方不能释放库存', 409, 40962);
            }
            $reservations = InventoryReservation::query()->where('prescription_id', $locked->id)->where('status', 'active')->lockForUpdate()->get();
            foreach ($reservations as $reservation) {
                $this->ledger->mutate((int) $locked->clinic_id, (int) $reservation->batch_id, 0, 0, -(float) $reservation->quantity, 'release', (int) $operator->id, "release:{$idempotencyKey}:{$reservation->id}");
                $reservation->update(['status' => 'released', 'released_at' => now()]);
            }
            $locked->update(['inventory_status' => 'released', 'inventory_message' => null]);

            return $locked;
        }, 3);
    }

    public function dispense(PrescriptionOrder $prescription, object $operator, string $idempotencyKey, ?string $remark = null, ?array $staff = null): PrescriptionOrder
    {
        return DB::transaction(function () use ($prescription, $operator, $idempotencyKey, $remark, $staff) {
            $locked = PrescriptionOrder::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($locked->inventory_status === 'dispensed') {
                return $locked;
            }
            app(\App\Services\FeePolicyService::class)->closeExpired((int) $locked->clinic_id);
            $fee = \App\Models\Fee\FeeItem::query()->where('clinic_id', $locked->clinic_id)
                ->where('visit_id', $locked->visit_id)->where('type', '药品费')->whereNull('service_item_id')->first();
            $arrearsAllowed = \App\Models\Clinic\ClinicSetting::valuesForClinic((int) $locked->clinic_id)['arrears_enabled'];
            if (!$fee || !($fee->status === \App\Models\Fee\FeeItem::STATUS_PAID
                || ($arrearsAllowed && $fee->status === \App\Models\Fee\FeeItem::STATUS_ARREARS))) {
                throw new InventoryException('处方尚未缴费，不能发药', 409, 40965);
            }
            if ($locked->inventory_status !== 'reserved') {
                throw new InventoryException('处方未成功预占库存，不能发药', 409, 40963);
            }
            $reservations = InventoryReservation::query()->where('prescription_id', $locked->id)->where('status', 'active')->lockForUpdate()->get();
            if ($reservations->isEmpty()) {
                throw new InventoryException('处方有效预占明细不存在', 409, 40964);
            }
            foreach ($reservations as $reservation) {
                $quantity = (float) $reservation->quantity;
                $this->ledger->mutate((int) $locked->clinic_id, (int) $reservation->batch_id, -$quantity, 0, -$quantity, 'dispense', (int) $operator->id, "dispense:{$idempotencyKey}:{$reservation->id}");
                $reservation->update(['status' => 'consumed', 'consumed_at' => now()]);
            }
            $locked->update([
                'status' => PrescriptionOrder::STATUS_DISPENSED,
                'inventory_status' => 'dispensed',
                'inventory_message' => null,
                'dispense_staff' => $staff ?? app(\App\Services\PharmacyStaffService::class)->actor($operator),
                'dispense_operator' => app(\App\Services\PharmacyStaffService::class)->actor($operator),
                'dispenser_id' => $operator->id,
                'dispense_time' => now(),
                'dispense_remark' => $remark,
            ]);

            return $locked->fresh(['drugItems.drug', 'patient']);
        }, 3);
    }
    public function returnOnRefund(PrescriptionOrder $prescription, object $operator, string $key): void
    {
        DB::transaction(function () use ($prescription, $operator, $key) {
            $locked = PrescriptionOrder::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($locked->inventory_status === 'returned') return;
            if ($locked->inventory_status !== 'dispensed') {
                $this->release($locked, $operator, $key);
                return;
            }
            $rows = InventoryReservation::query()->where('clinic_id', $locked->clinic_id)
                ->where('prescription_id', $locked->id)->where('status', 'consumed')->lockForUpdate()->get();
            if ($rows->isEmpty()) throw new InventoryException('找不到发药批次，无法自动退药', 409, 40966);
            foreach ($rows as $row) {
                // 退回药品进入冻结库存，保留批次追溯，待质量确认后方可重新发放。
                $this->ledger->mutate((int) $locked->clinic_id, (int) $row->batch_id, 0, (float) $row->quantity, 0,
                    'prescription_return', (int) $operator->id, $key.':'.$row->id);
                $row->update(['status' => 'returned', 'released_at' => now()]);
            }
            $locked->update(['inventory_status' => 'returned', 'inventory_message' => '退费退药入冻结库存']);
        }, 3);
    }

}
