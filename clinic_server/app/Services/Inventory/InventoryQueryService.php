<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryException;
use App\Models\Drug\DrugInfo;
use App\Models\Inventory\InventoryItem;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class InventoryQueryService
{
    public function __construct(private readonly InventoryLedgerService $ledger) {}

    public function dashboard(object $user): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $metrics = $this->balanceQuery($clinicId)->selectRaw(
            'COALESCE(SUM(b.available_qty),0) as available_quantity,
             COALESCE(SUM(b.reserved_qty),0) as reserved_quantity,
             COALESCE(SUM(b.frozen_qty),0) as frozen_quantity,
             COALESCE(SUM((b.available_qty + b.frozen_qty) * batch.unit_cost),0) as inventory_value'
        )->first();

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
                ...$this->alertsForClinic($clinicId),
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

    /** @return array{low_stock_count: int, expiry_alert_count: int} */
    public function alertCounts(object $user, int $clinicId): array
    {
        if ($this->ledger->clinicId($user) !== $clinicId) {
            throw new InventoryException('库存与工作台诊所不一致', 403);
        }

        return $this->alertsForClinic($clinicId);
    }

    private function balanceQuery(int $clinicId): Builder
    {
        return DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->where('b.clinic_id', $clinicId)
            ->whereNull('batch.deleted_at');
    }

    private function alertsForClinic(int $clinicId): array
    {
        $policyService = app(InventorySettingsService::class);
        $policy = $policyService->settings($clinicId);
        $threshold = $policyService->thresholdExpression($clinicId);
        $warningMeasure = "COALESCE(SUM(CASE WHEN low_batch.quality_status = 'qualified' AND low_batch.is_frozen = 0 AND low_batch.deleted_at IS NULL AND (low_batch.expiry_date IS NULL OR low_batch.expiry_date >= ?) THEN GREATEST(b.available_qty - b.reserved_qty, 0) ELSE 0 END), 0)";
        $warningBindings = [today()->toDateString()];
        if ($policy['stock_warning_mode'] === 'turnover') {
            $warningMeasure .= " / NULLIF((SELECT SUM(-m.quantity_delta) / 30 FROM inventory_movements m WHERE m.inventory_item_id = i.id AND m.clinic_id = $clinicId AND m.movement_type IN ('issue', 'dispense') AND m.quantity_delta < 0 AND m.occurred_at >= ? AND m.occurred_at <= ?), 0)";
            $warningBindings[] = now()->subDays(30)->toDateTimeString();
            $warningBindings[] = now()->toDateTimeString();
        }
        $lowStockCount = DB::query()->fromSub(
            DB::table('inventory_items as i')
                ->leftJoin('drug_infos as d', 'd.id', '=', 'i.drug_id')
                ->leftJoin('inventory_balances as b', 'b.inventory_item_id', '=', 'i.id')
                ->leftJoin('inventory_batches as low_batch', 'low_batch.id', '=', 'b.batch_id')
                ->where('i.clinic_id', $clinicId)
                ->whereNull('i.deleted_at')
                ->when(! $policy['stock_warning_include_disabled'], fn ($q) => $q->where('i.enabled', true))
                ->when(! $policy['stock_warning_enabled'], fn ($q) => $q->whereRaw('1 = 0'))
                ->groupBy('i.id', 'i.warning_quantity')
                ->havingRaw("$warningMeasure <= MAX($threshold)", $warningBindings)
                ->select('i.id'),
            'low_items'
        )->count();

        $expiryCount = $this->balanceQuery($clinicId)
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->whereNull('i.deleted_at')
            ->when(! $policy['expiry_warning_include_disabled'], fn ($q) => $q->where('i.enabled', true))
            ->when(! $policy['expiry_warning_enabled'], fn ($q) => $q->whereRaw('1 = 0'))
            ->where('b.available_qty', '>', 0)
            ->whereNotNull('batch.expiry_date')
            ->whereDate('batch.expiry_date', '<=', now()->addDays($policy['expiry_warning_days'])->toDateString())
            ->count();

        return ['low_stock_count' => $lowStockCount, 'expiry_alert_count' => $expiryCount];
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
        $policyService = app(InventorySettingsService::class);
        $policy = $policyService->settings($clinicId);
        $threshold = $policyService->thresholdExpression($clinicId);
        $balances = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->where('b.clinic_id', $clinicId)->where('batch.clinic_id', $clinicId)
            ->whereNull('batch.deleted_at')
            ->groupBy('b.inventory_item_id')
            ->selectRaw('b.inventory_item_id,
                SUM(b.available_qty) as available_qty, SUM(b.reserved_qty) as reserved_qty,
                SUM(b.frozen_qty) as frozen_qty, SUM(b.available_qty + b.frozen_qty) as total_qty,
                SUM((b.available_qty + b.frozen_qty) * batch.unit_cost) as stock_value,
                SUM(CASE WHEN batch.quality_status = ? AND batch.is_frozen = 0
                    AND (batch.expiry_date IS NULL OR batch.expiry_date >= ?)
                    THEN GREATEST(b.available_qty - b.reserved_qty, 0) ELSE 0 END) as saleable_qty,
                COUNT(batch.id) as batch_count,
                MIN(CASE WHEN b.available_qty + b.frozen_qty > 0 THEN batch.expiry_date END) as nearest_expiry_date',
                ['qualified', now()->toDateString()]);
        $consumption = DB::table('inventory_movements')->where('clinic_id', $clinicId)
            ->whereIn('movement_type', ['issue', 'dispense'])->where('quantity_delta', '<', 0)
            ->where('occurred_at', '>=', now()->subDays(30))->where('occurred_at', '<=', now())
            ->groupBy('inventory_item_id')
            ->selectRaw('inventory_item_id, -SUM(quantity_delta) / 30 as daily_consumption');
        $query = DB::table('inventory_items as i')
            ->leftJoinSub($balances, 'stock', 'stock.inventory_item_id', '=', 'i.id')
            ->leftJoinSub($consumption, 'usage', 'usage.inventory_item_id', '=', 'i.id')
            ->leftJoin('drug_infos as d', function ($join) use ($clinicId) {
                $join->on('d.id', '=', 'i.drug_id')->where('d.clinic_id', $clinicId)->whereNull('d.deleted_at');
            })
            ->leftJoin('medicines as med', function ($join) {
                $join->on('med.id', '=', 'd.medicine_id')->whereNull('med.deleted_at');
            })
            ->where('i.clinic_id', $clinicId)->whereNull('i.deleted_at')
            ->when($filters['item_type'] ?? null, fn ($q, $type) => $q->where('i.item_type', $type))
            ->when($filters['drug_type'] ?? null, fn ($q, $type) => $q->where('d.type', $type))
            ->when($filters['manufacturer'] ?? null, fn ($q, $value) => $q->where('i.manufacturer', $value))
            ->when($filters['status'] ?? null, function ($q, $status) {
                if ($status === 'enabled') {
                    $q->where('i.enabled', true);
                } elseif ($status === 'disabled') {
                    $q->where('i.enabled', false);
                }
            })
            ->when($filters['keyword'] ?? null, function ($q, $keyword) {
                $q->where(function ($inner) use ($keyword) {
                    foreach (['i.name', 'i.item_code', 'i.generic_name', 'i.manufacturer', 'med.barcode', 'med.approval_number', 'd.medicare_code'] as $field) {
                        $inner->orWhere($field, 'like', "%{$keyword}%");
                    }
                });
            })
            ->when($filters['movement_type'] ?? null, function ($q, $type) use ($clinicId) {
                $q->whereExists(fn ($sub) => $sub->selectRaw('1')->from('inventory_movements as m')
                    ->whereColumn('m.inventory_item_id', 'i.id')->where('m.clinic_id', $clinicId)->where('m.movement_type', $type));
            });
        $warning = $filters['warning'] ?? null;
        if ($warning === 'low_stock') {
            $measure = $policy['stock_warning_mode'] === 'turnover'
                ? 'COALESCE(stock.saleable_qty, 0) / NULLIF(usage.daily_consumption, 0)'
                : 'COALESCE(stock.saleable_qty, 0)';
            $query->whereRaw("$measure <= $threshold")
                ->when(! $policy['stock_warning_include_disabled'], fn ($q) => $q->where('i.enabled', true))
                ->when(! $policy['stock_warning_enabled'], fn ($q) => $q->whereRaw('1 = 0'));
        } elseif ($warning === 'expiry') {
            $query->where('stock.nearest_expiry_date', '<=', now()->addDays($policy['expiry_warning_days'])->toDateString())
                ->when(! $policy['expiry_warning_include_disabled'], fn ($q) => $q->where('i.enabled', true))
                ->when(! $policy['expiry_warning_enabled'], fn ($q) => $q->whereRaw('1 = 0'));
        } elseif ($warning === 'expired') {
            $query->where('stock.nearest_expiry_date', '<', now()->toDateString());
        }
        $query->selectRaw("i.id, i.drug_id, i.enabled, i.item_code, i.name, i.item_type, i.specification,
            i.minimum_unit, i.manufacturer, $threshold as warning_quantity, i.reference_cost,
            CASE WHEN i.item_type = 'consumable' THEN '医疗耗材' ELSE COALESCE(d.type, '药品') END as type_label,
            COALESCE(stock.available_qty, 0) as available_qty, COALESCE(stock.reserved_qty, 0) as reserved_qty,
            COALESCE(stock.frozen_qty, 0) as frozen_qty, COALESCE(stock.total_qty, 0) as total_qty,
            COALESCE(stock.saleable_qty, 0) as saleable_qty, COALESCE(stock.stock_value, 0) as stock_value,
            COALESCE(stock.batch_count, 0) as batch_count, stock.nearest_expiry_date,
            d.sell_price as retail_price, CASE WHEN d.allow_split_sale = 1 THEN d.split_price END as split_price,
            d.unit as retail_unit,
            CASE WHEN d.unit <> i.minimum_unit AND d.min_pack_qty > 1 THEN d.sell_price / d.min_pack_qty ELSE d.sell_price END as unit_retail_price,
            COALESCE(usage.daily_consumption, 0) as daily_consumption,
            CASE WHEN usage.daily_consumption > 0 THEN ROUND(COALESCE(stock.saleable_qty, 0) / usage.daily_consumption, 1) END as turnover_days")
            ->selectSub(DB::table('inventory_batches as latest')->select('latest.unit_cost')
                ->whereColumn('latest.inventory_item_id', 'i.id')->where('latest.clinic_id', $clinicId)
                ->whereNull('latest.deleted_at')->orderByDesc('latest.id')->limit(1), 'latest_purchase_price');

        // Summary covers all filtered rows, rather than only the current page.
        $summary = DB::query()->fromSub(clone $query, 'rows')->selectRaw('
            SUM(CASE WHEN enabled = 1 THEN 1 ELSE 0 END) as item_count,
            SUM(CASE WHEN enabled = 0 THEN 1 ELSE 0 END) as disabled_count,
            COALESCE(SUM(stock_value), 0) as stock_value,
            COALESCE(SUM(total_qty * COALESCE(unit_retail_price, 0)), 0) as retail_value')->first();
        $this->applyStockPriorityOrder($query, $policy, $threshold);
        $result = $this->paginate($query, $filters);
        $result['summary'] = [
            'item_count' => (int) $summary->item_count,
            'disabled_count' => (int) ($summary->disabled_count ?? 0),
            'stock_value' => round((float) $summary->stock_value, 2),
            'retail_value' => round((float) $summary->retail_value, 2),
        ];
        $result['manufacturers'] = DB::table('inventory_items')->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')->whereNotNull('manufacturer')->where('manufacturer', '!=', '')
            ->distinct()->orderBy('manufacturer')->pluck('manufacturer');

        return $result;
    }

    public function itemDetail(object $user, int $id): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $item = InventoryItem::where('clinic_id', $clinicId)->with('units')->findOrFail($id);
        $drug = $item->drug_id ? DrugInfo::where('clinic_id', $clinicId)->with('medicine')->find($item->drug_id) : null;

        return ['item' => $item->toArray(), 'drug' => $drug?->toArray(), 'medicine' => $drug?->medicine?->toArray()];
    }

    public function batchStocks(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.clinic_id', $clinicId)
            ->when($filters['item_id'] ?? null, fn ($q, $id) => $q->where('b.inventory_item_id', $id))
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
        $policy = app(InventorySettingsService::class)->settings($clinicId);
        $days = (int) ($filters['expiry_days'] ?? $policy['expiry_warning_days']);
        $stocks = collect($this->stocks($user, ['page' => 1, 'size' => 1000])['list']);
        $low = $stocks->filter(function ($row) use ($policy) {
            $quantity = $policy['stock_warning_mode'] === 'turnover'
                ? ((float) $row->daily_consumption > 0 ? (float) $row->saleable_qty / (float) $row->daily_consumption : null)
                : $row->saleable_qty;

            return $policy['stock_warning_enabled'] && ($policy['stock_warning_include_disabled'] || $row->enabled)
                && $quantity !== null && (float) $quantity <= (float) $row->warning_quantity;
        })
            ->map(fn ($row) => ['alert_type' => 'low_stock', 'level' => (float) $row->available_qty <= 0 ? 'critical' : 'warning', 'item_id' => $row->id, 'item_name' => $row->name, 'message' => '可用库存低于预警线', 'quantity' => (float) $row->available_qty, 'date' => null]);
        $expiry = DB::table('inventory_balances as b')
            ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
            ->join('inventory_items as i', 'i.id', '=', 'b.inventory_item_id')
            ->where('b.clinic_id', $clinicId)
            ->whereNull('i.deleted_at')
            ->when(! $policy['expiry_warning_include_disabled'], fn ($q) => $q->where('i.enabled', true))
            ->when(! $policy['expiry_warning_enabled'], fn ($q) => $q->whereRaw('1 = 0'))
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

    private function applyStockPriorityOrder($query, array $policy, string $threshold): void
    {
        $today = now()->toDateString();
        $expiryCutoff = $policy['expiry_warning_enabled']
            ? now()->addDays((int) $policy['expiry_warning_days'])->toDateString()
            : $today;

        $measure = $policy['stock_warning_mode'] === 'turnover'
            ? 'COALESCE(stock.saleable_qty, 0) / NULLIF(usage.daily_consumption, 0)'
            : 'COALESCE(stock.saleable_qty, 0)';
        $lowStockCondition = $policy['stock_warning_enabled']
            ? "($measure <= $threshold)"
            : '0 = 1';
        $nearExpiryCondition = $policy['expiry_warning_enabled']
            ? '(stock.nearest_expiry_date IS NOT NULL AND stock.nearest_expiry_date >= ? AND stock.nearest_expiry_date <= ?)'
            : '0 = 1';

        $priorityBindings = [$today];
        if ($policy['expiry_warning_enabled']) {
            $priorityBindings[] = $today;
            $priorityBindings[] = $expiryCutoff;
        }

        $query
            ->orderByRaw('CASE WHEN i.enabled = 1 THEN 0 ELSE 1 END ASC')
            ->orderByRaw(
                "CASE
                    WHEN stock.nearest_expiry_date IS NOT NULL AND stock.nearest_expiry_date < ? THEN 1
                    WHEN $lowStockCondition AND COALESCE(stock.saleable_qty, 0) <= 0 THEN 2
                    WHEN $lowStockCondition THEN 3
                    WHEN $nearExpiryCondition THEN 4
                    WHEN COALESCE(stock.frozen_qty, 0) > 0 THEN 5
                    ELSE 6
                END ASC",
                $priorityBindings
            )
            ->orderByRaw(
                "CASE WHEN stock.nearest_expiry_date IS NOT NULL AND stock.nearest_expiry_date <= ? THEN stock.nearest_expiry_date ELSE '9999-12-31' END ASC",
                [$expiryCutoff]
            )
            ->orderByRaw("CASE WHEN $lowStockCondition THEN COALESCE(stock.saleable_qty, 0) ELSE 999999999 END ASC")
            ->orderByDesc('i.id');
    }

    private function paginate($query, array $filters): array
    {
        $size = min(100, max(1, (int) ($filters['size'] ?? 20)));
        $page = $query->paginate($size, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1)));

        return ['list' => $page->items(), 'page' => $page->currentPage(), 'size' => $page->perPage(), 'total' => $page->total()];
    }
}
