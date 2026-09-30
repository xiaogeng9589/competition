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

    public function dispense(PrescriptionOrder $prescription, object $operator, string $idempotencyKey, ?string $remark = null): PrescriptionOrder
    {
        return DB::transaction(function () use ($prescription, $operator, $idempotencyKey, $remark) {
            $locked = PrescriptionOrder::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
            if ($locked->inventory_status === 'dispensed') {
                return $locked;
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
                'dispenser_id' => $operator->id,
                'dispense_time' => now(),
                'dispense_remark' => $remark,
            ]);

            return $locked->fresh(['drugItems.drug', 'patient']);
        }, 3);
    }
}
