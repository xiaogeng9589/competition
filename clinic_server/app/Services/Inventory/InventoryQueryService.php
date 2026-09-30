<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class InventoryQueryService
{
    public function __construct(private readonly InventoryLedgerService $ledger) {}

    public function dashboard(object $user): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $base = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->where('b.clinic_id', $clinicId)
            ->whereNull('batch.deleted_at');
        $metrics = (clone $base)->selectRaw(
            'COALESCE(SUM(b.available_qty),0) as available_quantity,
             COALESCE(SUM(b.reserved_qty),0) as reserved_quantity,
             COALESCE(SUM(b.frozen_qty),0) as frozen_quantity,
             COALESCE(SUM((b.available_qty + b.frozen_qty) * batch.unit_cost),0) as inventory_value'
        )->first();

        $lowStockCount = DB::query()->fromSub(
            DB::table('inventory_items as i')
                ->leftJoin('inventory_balances as b', 'b.inventory_item_id', '=', 'i.id')
                ->where('i.clinic_id', $clinicId)
                ->whereNull('i.deleted_at')
                ->where('i.enabled', true)
                ->groupBy('i.id', 'i.warning_quantity')
                ->havingRaw('COALESCE(SUM(b.available_qty - b.reserved_qty),0) <= i.warning_quantity')
                ->select('i.id'),
            'low_items'
        )->count();

        $expiryCount = (clone $base)
            ->where('b.available_qty', '>', 0)
            ->whereNotNull('batch.expiry_date')
            ->whereDate('batch.expiry_date', '<=', now()->addDays((int) config('inventory.expiry_alert_days', 90))->toDateString())
            ->count();
        $pendingCounts = DB::table('inventory_documents')
            ->where('clinic_id', $clinicId)
            ->whereIn('status', ['draft', 'inspected', 'submitted', 'approved'])
            ->whereNull('deleted_at')
            ->selectRaw('document_type, COUNT(*) as aggregate')
            ->groupBy('document_type')
            ->pluck('aggregate', 'document_type');

        $recentDocuments = DB::table('inventory_documents')
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'document_no', 'document_type', 'status', 'total_amount', 'created_at']);
        $recentMovements = DB::table('inventory_movements as m')
            ->join('inventory_items as i', 'i.id', '=', 'm.inventory_item_id')
            ->join('inventory_batches as batch', 'batch.id', '=', 'm.batch_id')
            ->where('m.clinic_id', $clinicId)
            ->orderByDesc('m.id')
            ->limit(10)
            ->get(['m.id', 'm.movement_type', 'm.quantity_delta', 'm.frozen_delta', 'm.reserved_delta', 'm.occurred_at', 'i.name as item_name', 'i.minimum_unit', 'batch.batch_no']);

        return [
            'metrics' => [
                'available_quantity' => (float) $metrics->available_quantity,
                'reserved_quantity' => (float) $metrics->reserved_quantity,
                'frozen_quantity' => (float) $metrics->frozen_quantity,
                'inventory_value' => round((float) $metrics->inventory_value, 2),
                'low_stock_count' => $lowStockCount,
                'expiry_alert_count' => $expiryCount,
            ],
            'pending' => [
                'receipt' => (int) ($pendingCounts['receipt'] ?? 0),
                'issue' => (int) ($pendingCounts['issue'] ?? 0),
                'damage' => (int) ($pendingCounts['damage'] ?? 0),
                'count' => (int) ($pendingCounts['count'] ?? 0),
            ],
            'recent_documents' => $recentDocuments,
            'recent_movements' => $recentMovements,
        ];
    }

    public function items(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('inventory_items as i')
            ->leftJoin('inventory_item_units as u', function ($join) {
                $join->on('u.inventory_item_id', '=', 'i.id')->where('u.is_base', true);
            })
            ->where('i.clinic_id', $clinicId)
            ->whereNull('i.deleted_at')
            ->when($filters['item_type'] ?? null, fn ($q, $type) => $q->where('i.item_type', $type))
            ->when($filters['keyword'] ?? null, function ($q, $keyword) {
                $q->where(fn ($inner) => $inner->where('i.name', 'like', "%{$keyword}%")->orWhere('i.item_code', 'like', "%{$keyword}%"));
            })
            ->orderBy('i.name')
            ->select(['i.*', 'u.conversion_to_minimum']);

        return $this->paginate($query, $filters);
    }

    public function stocks(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('inventory_items as i')
            ->leftJoin('inventory_balances as b', 'b.inventory_item_id', '=', 'i.id')
            ->leftJoin('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->where('i.clinic_id', $clinicId)
            ->whereNull('i.deleted_at')
            ->when($filters['item_type'] ?? null, fn ($q, $type) => $q->where('i.item_type', $type))
            ->when($filters['keyword'] ?? null, function ($q, $keyword) {
                $q->where(fn ($inner) => $inner->where('i.name', 'like', "%{$keyword}%")->orWhere('i.item_code', 'like', "%{$keyword}%"));
            })
            ->groupBy('i.id', 'i.item_code', 'i.name', 'i.item_type', 'i.specification', 'i.minimum_unit', 'i.warning_quantity')
            ->selectRaw('i.id, i.item_code, i.name, i.item_type, i.specification, i.minimum_unit, i.warning_quantity,
                COALESCE(SUM(b.available_qty),0) as available_qty,
                COALESCE(SUM(b.reserved_qty),0) as reserved_qty,
                COALESCE(SUM(b.frozen_qty),0) as frozen_qty,
                COALESCE(SUM((b.available_qty + b.frozen_qty) * batch.unit_cost),0) as stock_value,
                COUNT(batch.id) as batch_count,
                MIN(CASE WHEN b.available_qty > 0 THEN batch.expiry_date END) as nearest_expiry_date')
            ->orderBy('i.name');

        return $this->paginate($query, $filters);
    }

    public function batchStocks(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.clinic_id', $clinicId)
            ->whereNull('batch.deleted_at')
            ->whereNull('i.deleted_at')
            ->when($filters['keyword'] ?? null, fn ($q, $keyword) => $q->where(fn ($inner) => $inner->where('i.name', 'like', "%{$keyword}%")->orWhere('batch.batch_no', 'like', "%{$keyword}%")))
            ->orderBy('i.name')
            ->orderBy('batch.expiry_date')
            ->select([
                'batch.id as batch_id', 'b.inventory_item_id', 'i.name as item_name', 'i.item_code',
                'i.minimum_unit', 'batch.batch_no', 'batch.expiry_date', 'b.available_qty',
                'b.reserved_qty', 'b.frozen_qty',
            ]);

        return $this->paginate($query, $filters);
    }

    public function alerts(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $days = (int) ($filters['expiry_days'] ?? config('inventory.expiry_alert_days', 90));
        $stocks = collect($this->stocks($user, ['page' => 1, 'size' => 1000])['list']);
        $low = $stocks->filter(fn ($row) => (float) $row->available_qty - (float) $row->reserved_qty <= (float) $row->warning_quantity)
            ->map(fn ($row) => ['alert_type' => 'low_stock', 'level' => (float) $row->available_qty <= 0 ? 'critical' : 'warning', 'item_id' => $row->id, 'item_name' => $row->name, 'message' => '可用库存低于预警线', 'quantity' => (float) $row->available_qty, 'date' => null]);
        $expiry = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.clinic_id', $clinicId)
            ->where('b.available_qty', '>', 0)
            ->whereNotNull('batch.expiry_date')
            ->whereDate('batch.expiry_date', '<=', now()->addDays($days)->toDateString())
            ->whereNull('batch.deleted_at')
            ->orderBy('batch.expiry_date')
            ->get(['i.id as item_id', 'i.name as item_name', 'batch.batch_no', 'batch.expiry_date', 'b.available_qty'])
            ->map(fn ($row) => ['alert_type' => 'expiry', 'level' => $row->expiry_date < now()->toDateString() ? 'critical' : 'warning', 'item_id' => $row->item_id, 'item_name' => $row->item_name, 'message' => "批次{$row->batch_no}临近或已超过有效期", 'quantity' => (float) $row->available_qty, 'date' => $row->expiry_date]);
        $all = $low->concat($expiry)->values();
        $page = max(1, (int) ($filters['page'] ?? 1));
        $size = min(100, max(1, (int) ($filters['size'] ?? 20)));

        return ['list' => $all->forPage($page, $size)->values(), 'page' => $page, 'size' => $size, 'total' => $all->count()];
    }

    public function movements(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('inventory_movements as m')
            ->join('inventory_items as i', 'i.id', '=', 'm.inventory_item_id')
            ->join('inventory_batches as batch', 'batch.id', '=', 'm.batch_id')
            ->leftJoin('inventory_documents as d', 'd.id', '=', 'm.document_id')
            ->where('m.clinic_id', $clinicId)
            ->when($filters['movement_type'] ?? null, fn ($q, $type) => $q->where('m.movement_type', $type))
            ->when($filters['item_id'] ?? null, fn ($q, $itemId) => $q->where('m.inventory_item_id', $itemId))
            ->orderByDesc('m.id')
            ->select(['m.*', 'i.name as item_name', 'i.minimum_unit', 'batch.batch_no', 'd.document_no']);

        return $this->paginate($query, $filters);
    }

    private function paginate($query, array $filters): array
    {
        $size = min(100, max(1, (int) ($filters['size'] ?? 20)));
        $page = $query->paginate($size, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1)));

        return ['list' => $page->items(), 'page' => $page->currentPage(), 'size' => $page->perPage(), 'total' => $page->total()];
    }
}
