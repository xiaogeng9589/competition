<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryException;
use App\Models\Inventory\InventoryBalance;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryItem;
use App\Models\Inventory\InventoryMovement;
use App\Models\Inventory\Warehouse;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryLedgerService
{
    public function clinicId(object $user): int
    {
        $clinicId = app()->bound(WorkspaceContext::class)
            ? (int) (app(WorkspaceContext::class)->clinicId ?? 0)
            : (int) ($user->clinic_id ?? 0);
        if ($clinicId <= 0) {
            throw new InventoryException('当前工作空间不是可操作库存的诊所', 422, 42201);
        }

        return $clinicId;
    }

    public function defaultWarehouse(int $clinicId): Warehouse
    {
        $warehouse = Warehouse::query()
            ->where('clinic_id', $clinicId)
            ->where('enabled', true)
            ->orderByDesc('is_default')
            ->first();
        if (! $warehouse) {
            throw new InventoryException('当前诊所尚未配置仓库', 422, 42202);
        }

        return $warehouse;
    }

    public function assertItem(int $clinicId, int $itemId): InventoryItem
    {
        $item = InventoryItem::query()->where('clinic_id', $clinicId)->whereKey($itemId)->where('enabled', true)->first();
        if (! $item) {
            throw new InventoryException('库存档案不存在或已停用', 404, 40401);
        }

        return $item;
    }

    /**
     * @return Collection<int, array{batch_id:int,quantity:float}>
     */
    public function allocateFefo(int $clinicId, int $warehouseId, int $itemId, float $quantity): Collection
    {
        if ($quantity <= 0) {
            throw new InventoryException('出库数量必须大于0', 422, 42203);
        }

        $remaining = round($quantity, 4);
        $allocations = collect();
        $rows = InventoryBalance::withoutGlobalScope('workspace_clinic')
            ->from('inventory_balances as balances')
            ->join('inventory_batches as batches', 'batches.id', '=', 'balances.batch_id')
            ->where('balances.clinic_id', $clinicId)
            ->where('balances.warehouse_id', $warehouseId)
            ->where('balances.inventory_item_id', $itemId)
            ->where('batches.quality_status', 'qualified')
            ->where('batches.is_frozen', false)
            ->whereNull('batches.deleted_at')
            ->where(function ($query) {
                $query->whereNull('batches.expiry_date')->orWhereDate('batches.expiry_date', '>=', now()->toDateString());
            })
            ->whereRaw('(balances.available_qty - balances.reserved_qty) > 0')
            ->orderByRaw('batches.expiry_date IS NULL')
            ->orderBy('batches.expiry_date')
            ->orderBy('batches.id')
            ->select(['balances.id', 'balances.batch_id', 'balances.available_qty', 'balances.reserved_qty'])
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            $free = round((float) $row->available_qty - (float) $row->reserved_qty, 4);
            $take = min($free, $remaining);
            if ($take > 0) {
                $allocations->push(['batch_id' => (int) $row->batch_id, 'quantity' => $take]);
                $remaining = round($remaining - $take, 4);
            }
            if ($remaining <= 0) {
                break;
            }
        }

        if ($remaining > 0) {
            $item = $this->assertItem($clinicId, $itemId);
            throw new InventoryException("{$item->name}可用库存不足，缺少{$remaining}{$item->minimum_unit}", 409, 40901);
        }

        return $allocations;
    }

    public function mutate(
        int $clinicId,
        int $batchId,
        float $availableDelta,
        float $frozenDelta,
        float $reservedDelta,
        string $movementType,
        int $operatorId,
        string $idempotencyKey,
        ?int $documentId = null
    ): InventoryMovement {
        $existing = InventoryMovement::query()
            ->where('clinic_id', $clinicId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existing) {
            return $existing;
        }

        $batch = InventoryBatch::query()->where('clinic_id', $clinicId)->whereKey($batchId)->lockForUpdate()->first();
        $balance = InventoryBalance::query()->where('clinic_id', $clinicId)->where('batch_id', $batchId)->lockForUpdate()->first();
        if (! $batch || ! $balance) {
            throw new InventoryException('库存批次或余额不存在', 404, 40402);
        }

        $beforeAvailable = (float) $balance->available_qty;
        $beforeFrozen = (float) $balance->frozen_qty;
        $beforeReserved = (float) $balance->reserved_qty;
        $afterAvailable = round($beforeAvailable + $availableDelta, 4);
        $afterFrozen = round($beforeFrozen + $frozenDelta, 4);
        $afterReserved = round($beforeReserved + $reservedDelta, 4);
        if ($afterAvailable < 0 || $afterFrozen < 0 || $afterReserved < 0 || $afterReserved > $afterAvailable) {
            throw new InventoryException('库存变更将产生负数或预占超过实存，操作已回滚', 409, 40902);
        }

        $balance->fill([
            'available_qty' => $afterAvailable,
            'frozen_qty' => $afterFrozen,
            'reserved_qty' => $afterReserved,
            'lock_version' => (int) $balance->lock_version + 1,
        ])->save();

        $movement = InventoryMovement::query()->create([
            'clinic_id' => $clinicId,
            'inventory_item_id' => $batch->inventory_item_id,
            'batch_id' => $batch->id,
            'warehouse_id' => $batch->warehouse_id,
            'location_id' => $batch->location_id,
            'document_id' => $documentId,
            'movement_type' => $movementType,
            'quantity_delta' => $availableDelta,
            'frozen_delta' => $frozenDelta,
            'reserved_delta' => $reservedDelta,
            'before_available' => $beforeAvailable,
            'after_available' => $afterAvailable,
            'before_frozen' => $beforeFrozen,
            'after_frozen' => $afterFrozen,
            'before_reserved' => $beforeReserved,
            'after_reserved' => $afterReserved,
            'unit_cost' => $batch->unit_cost,
            'idempotency_key' => $idempotencyKey,
            'operator_id' => $operatorId,
            'occurred_at' => now(),
        ]);

        $this->syncDrugStock((int) $batch->inventory_item_id);

        return $movement;
    }

    public function syncDrugStock(int $itemId): void
    {
        $item = InventoryItem::query()->whereKey($itemId)->first();
        if (! $item?->drug_id) {
            return;
        }
        $quantity = (float) DB::table('inventory_balances')
            ->where('clinic_id', $item->clinic_id)
            ->where('inventory_item_id', $item->id)
            ->sum('available_qty');
        DB::table('drug_infos')->where('id', $item->drug_id)->where('clinic_id', $item->clinic_id)->update([
            'stock' => $quantity,
            'last_inventory_sync_at' => now(),
            'inventory_sync_status' => 'synced',
            'updated_at' => now(),
        ]);
    }
}
