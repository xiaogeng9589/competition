<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryException;
use App\Models\Inventory\InventoryBalance;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryDocument;
use App\Models\Inventory\InventoryDocumentItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryWorkflowService
{
    public function __construct(private readonly InventoryLedgerService $ledger) {}

    public function paginate(object $user, string $type, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $size = min(100, max(1, (int) ($filters['size'] ?? 20)));
        $query = InventoryDocument::query()
            ->with(['items'])
            ->where('clinic_id', $clinicId)
            ->where('document_type', $type)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['keyword'] ?? null, function ($q, $keyword) {
                $q->where(function ($inner) use ($keyword) {
                    $inner->where('document_no', 'like', "%{$keyword}%")
                        ->orWhere('department_name', 'like', "%{$keyword}%");
                });
            })
            ->orderByDesc('id');

        return $this->page($query->paginate($size, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1))));
    }

    public function show(object $user, int $id, ?string $type = null): InventoryDocument
    {
        $clinicId = $this->ledger->clinicId($user);

        return InventoryDocument::query()
            ->with('items')
            ->where('clinic_id', $clinicId)
            ->when($type, fn ($q) => $q->where('document_type', $type))
            ->findOrFail($id);
    }

    public function create(object $user, string $type, array $payload, string $idempotencyKey): InventoryDocument
    {
        $allowed = ['receipt', 'issue', 'damage', 'count'];
        if (! in_array($type, $allowed, true)) {
            throw new InventoryException('不支持的库存单据类型', 422, 42210);
        }
        $clinicId = $this->ledger->clinicId($user);
        $operatorId = (int) $user->id;

        return DB::transaction(function () use ($clinicId, $operatorId, $type, $payload, $idempotencyKey) {
            $existing = InventoryDocument::query()
                ->where('clinic_id', $clinicId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                if ($existing->document_type !== $type) {
                    throw new InventoryException('幂等键已被其他业务占用', 409, 40910);
                }

                return $existing->load('items');
            }

            $warehouse = $this->ledger->defaultWarehouse($clinicId);
            $items = $payload['items'] ?? [];
            if (! $items) {
                throw new InventoryException('单据至少需要一条明细', 422, 42211);
            }
            if (! empty($payload['supplier_id'])) {
                $supplierExists = DB::table('suppliers')->where('clinic_id', $clinicId)->where('id', $payload['supplier_id'])->where('status', 1)->exists();
                if (! $supplierExists) {
                    throw new InventoryException('供应商不存在、已停用或不属于当前诊所', 422, 42212);
                }
            }

            $totalAmount = 0.0;
            $approvalRequired = false;
            $normalized = [];
            foreach ($items as $line) {
                $item = $this->ledger->assertItem($clinicId, (int) $line['inventory_item_id']);
                $quantity = round((float) ($line['quantity'] ?? $line['requested_qty'] ?? 0), 4);
                if ($type !== 'count' && $quantity <= 0) {
                    throw new InventoryException("{$item->name}数量必须大于0", 422, 42213);
                }
                $unitCost = round((float) ($line['unit_cost'] ?? $item->reference_cost), 4);
                $lineAmount = round($quantity * $unitCost, 2);
                $totalAmount += $lineAmount;
                if ($type === 'damage' && ($item->is_special || $item->trace_required)) {
                    $approvalRequired = true;
                }

                $systemQty = null;
                $actualQty = isset($line['actual_qty']) ? round((float) $line['actual_qty'], 4) : null;
                if ($type === 'count') {
                    $batch = InventoryBatch::query()->where('clinic_id', $clinicId)->where('inventory_item_id', $item->id)->find($line['batch_id'] ?? 0);
                    if (! $batch) {
                        throw new InventoryException("{$item->name}盘点批次不存在", 422, 42214);
                    }
                    $balance = InventoryBalance::query()->where('batch_id', $batch->id)->lockForUpdate()->firstOrFail();
                    $systemQty = (float) $balance->available_qty;
                    if ($actualQty === null || $actualQty < 0) {
                        throw new InventoryException("{$item->name}实盘数量必须大于等于0", 422, 42215);
                    }
                    if (abs($actualQty - $systemQty) > 0.00001) {
                        $approvalRequired = true;
                    }
                }

                $normalized[] = compact('item', 'quantity', 'unitCost', 'lineAmount', 'systemQty', 'actualQty') + ['line' => $line];
            }
            if ($type === 'damage' && $totalAmount >= (float) config('inventory.damage_approval_threshold', 500)) {
                $approvalRequired = true;
            }

            $document = InventoryDocument::query()->create([
                'clinic_id' => $clinicId,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $payload['supplier_id'] ?? null,
                'document_no' => $this->documentNo($type, $clinicId),
                'document_type' => $type,
                'status' => 'draft',
                'idempotency_key' => $idempotencyKey,
                'department_name' => $payload['department_name'] ?? null,
                'applicant_id' => $payload['applicant_id'] ?? null,
                'receiver_id' => $payload['receiver_id'] ?? null,
                'signed_at' => $payload['signed_at'] ?? null,
                'total_amount' => round($totalAmount, 2),
                'approval_required' => $approvalRequired,
                'created_by' => $operatorId,
                'remark' => $payload['remark'] ?? null,
            ]);

            foreach ($normalized as $entry) {
                $line = $entry['line'];
                InventoryDocumentItem::query()->create([
                    'document_id' => $document->id,
                    'inventory_item_id' => $entry['item']->id,
                    'batch_id' => $line['batch_id'] ?? null,
                    'location_id' => $line['location_id'] ?? null,
                    'batch_no' => $line['batch_no'] ?? null,
                    'production_date' => $line['production_date'] ?? null,
                    'expiry_date' => $line['expiry_date'] ?? null,
                    'requested_qty' => $entry['quantity'],
                    'qualified_qty' => $type === 'receipt' ? (float) ($line['qualified_qty'] ?? 0) : 0,
                    'pending_qty' => $type === 'receipt' ? (float) ($line['pending_qty'] ?? 0) : 0,
                    'unqualified_qty' => $type === 'receipt' ? (float) ($line['unqualified_qty'] ?? 0) : 0,
                    'actual_qty' => $entry['actualQty'],
                    'system_qty' => $entry['systemQty'],
                    'unit_cost' => $entry['unitCost'],
                    'tax_rate' => (float) ($line['tax_rate'] ?? 0),
                    'line_amount' => $entry['lineAmount'],
                    'snapshot' => [
                        'item_code' => $entry['item']->item_code,
                        'name' => $entry['item']->name,
                        'specification' => $entry['item']->specification,
                        'minimum_unit' => $entry['item']->minimum_unit,
                    ],
                ]);
            }

            return $document->load('items');
        }, 3);
    }

    public function inspectReceipt(object $user, int $id, array $payload): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $payload) {
            $document = $this->lockedDocument($user, $id, 'receipt', ['draft']);
            $updates = collect($payload['items'] ?? [])->keyBy('id');
            foreach ($document->items as $item) {
                $input = $updates->get($item->id);
                if (! $input) {
                    throw new InventoryException('验收结果必须覆盖全部入库明细', 422, 42220);
                }
                $qualified = round((float) ($input['qualified_qty'] ?? 0), 4);
                $pending = round((float) ($input['pending_qty'] ?? 0), 4);
                $unqualified = round((float) ($input['unqualified_qty'] ?? 0), 4);
                if (min($qualified, $pending, $unqualified) < 0 || abs($qualified + $pending + $unqualified - (float) $item->requested_qty) > 0.0001) {
                    throw new InventoryException('合格、待处理和不合格数量之和必须等于到货数量', 422, 42221);
                }
                $item->update(['qualified_qty' => $qualified, 'pending_qty' => $pending, 'unqualified_qty' => $unqualified]);
            }
            $document->update(['status' => 'inspected']);

            return $document->fresh('items');
        }, 3);
    }

    public function complete(object $user, int $id, string $type): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $type) {
            $allowedStates = $type === 'receipt' ? ['inspected'] : ['draft'];
            $document = $this->lockedDocument($user, $id, $type, $allowedStates);
            $clinicId = (int) $document->clinic_id;
            $operatorId = (int) $user->id;

            if ($type === 'receipt') {
                foreach ($document->items as $line) {
                    if ((float) $line->qualified_qty + (float) $line->pending_qty <= 0) {
                        continue;
                    }
                    if (! $line->batch_no || ! $line->expiry_date) {
                        throw new InventoryException('入库完成前必须填写批号和有效期', 422, 42222);
                    }
                    if ((string) $line->expiry_date < now()->toDateString()) {
                        throw new InventoryException('过期批次不能完成入库', 422, 42223);
                    }
                    $batch = InventoryBatch::query()->firstOrCreate([
                        'warehouse_id' => $document->warehouse_id,
                        'inventory_item_id' => $line->inventory_item_id,
                        'batch_no' => $line->batch_no,
                    ], [
                        'clinic_id' => $clinicId,
                        'location_id' => $line->location_id ?: DB::table('warehouse_locations')->where('warehouse_id', $document->warehouse_id)->orderByDesc('is_default')->value('id'),
                        'supplier_id' => $document->supplier_id,
                        'production_date' => $line->production_date,
                        'expiry_date' => $line->expiry_date,
                        'unit_cost' => $line->unit_cost,
                        'quality_status' => (float) $line->pending_qty > 0 && (float) $line->qualified_qty <= 0 ? 'pending' : 'qualified',
                        'is_frozen' => (float) $line->qualified_qty <= 0 && (float) $line->pending_qty > 0,
                        'source_document_no' => $document->document_no,
                    ]);
                    InventoryBalance::query()->firstOrCreate(['batch_id' => $batch->id], [
                        'clinic_id' => $clinicId,
                        'inventory_item_id' => $batch->inventory_item_id,
                        'warehouse_id' => $batch->warehouse_id,
                        'location_id' => $batch->location_id,
                    ]);
                    $this->ledger->mutate($clinicId, $batch->id, (float) $line->qualified_qty, (float) $line->pending_qty, 0, 'receipt', $operatorId, "receipt:{$document->id}:{$line->id}", $document->id);
                    $line->update(['batch_id' => $batch->id]);
                }
            } elseif ($type === 'issue' || $type === 'damage') {
                foreach ($document->items as $line) {
                    $allocations = $this->ledger->allocateFefo($clinicId, (int) $document->warehouse_id, (int) $line->inventory_item_id, (float) $line->requested_qty);
                    foreach ($allocations as $index => $allocation) {
                        $this->ledger->mutate($clinicId, $allocation['batch_id'], -$allocation['quantity'], 0, 0, $type, $operatorId, "{$type}:{$document->id}:{$line->id}:{$index}", $document->id);
                    }
                }
            } else {
                throw new InventoryException('该单据不能直接完成', 409, 40920);
            }

            $document->update(['status' => 'completed', 'completed_by' => $operatorId, 'completed_at' => now()]);

            return $document->fresh('items');
        }, 3);
    }

    public function submit(object $user, int $id, string $type): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $type) {
            if (! in_array($type, ['damage', 'count'], true)) {
                throw new InventoryException('该单据不支持提交审核', 422, 42230);
            }
            $document = $this->lockedDocument($user, $id, $type, ['draft', 'rejected']);
            if (! $document->approval_required) {
                if ($type === 'damage') {
                    return $this->complete($user, $id, 'damage');
                }

                return $this->completeCount($document, (int) $user->id);
            }
            $document->update(['status' => 'submitted', 'submitted_by' => $user->id, 'submitted_at' => now()]);

            return $document->fresh('items');
        }, 3);
    }

    public function approve(object $user, int $id, string $type, ?string $remark = null): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $type, $remark) {
            $document = $this->lockedDocument($user, $id, $type, ['submitted']);
            if ((int) $document->created_by === (int) $user->id || (int) $document->submitted_by === (int) $user->id) {
                throw new InventoryException('经办人与审核人必须为不同人员', 409, 40930);
            }
            $document->update(['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now(), 'approval_remark' => $remark]);
            if ($type === 'damage') {
                return $this->completeApprovedDamage($document, (int) $user->id);
            }
            if ($type === 'count') {
                return $this->completeCount($document, (int) $user->id);
            }

            return $document->fresh('items');
        }, 3);
    }

    public function reject(object $user, int $id, string $type, string $remark): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $type, $remark) {
            $document = $this->lockedDocument($user, $id, $type, ['submitted']);
            if ((int) $document->submitted_by === (int) $user->id) {
                throw new InventoryException('提交人与审核人必须为不同人员', 409, 40931);
            }
            $document->update(['status' => 'rejected', 'approved_by' => $user->id, 'approved_at' => now(), 'approval_remark' => $remark]);

            return $document->fresh('items');
        }, 3);
    }

    public function cancel(object $user, int $id, string $type): InventoryDocument
    {
        return DB::transaction(function () use ($user, $id, $type) {
            $document = $this->lockedDocument($user, $id, $type, ['draft', 'inspected', 'submitted', 'rejected']);
            $document->update(['status' => 'cancelled']);

            return $document->fresh('items');
        }, 3);
    }

    private function completeApprovedDamage(InventoryDocument $document, int $operatorId): InventoryDocument
    {
        foreach ($document->items as $line) {
            $allocations = $this->ledger->allocateFefo((int) $document->clinic_id, (int) $document->warehouse_id, (int) $line->inventory_item_id, (float) $line->requested_qty);
            foreach ($allocations as $index => $allocation) {
                $this->ledger->mutate((int) $document->clinic_id, $allocation['batch_id'], -$allocation['quantity'], 0, 0, 'damage', $operatorId, "damage:{$document->id}:{$line->id}:{$index}", $document->id);
            }
        }
        $document->update(['status' => 'completed', 'completed_by' => $operatorId, 'completed_at' => now()]);

        return $document->fresh('items');
    }

    private function completeCount(InventoryDocument $document, int $operatorId): InventoryDocument
    {
        foreach ($document->items as $line) {
            $balance = InventoryBalance::query()->where('batch_id', $line->batch_id)->lockForUpdate()->firstOrFail();
            $delta = round((float) $line->actual_qty - (float) $balance->available_qty, 4);
            if ($delta !== 0.0) {
                $type = $delta > 0 ? 'count_gain' : 'count_loss';
                $this->ledger->mutate((int) $document->clinic_id, (int) $line->batch_id, $delta, 0, 0, $type, $operatorId, "count:{$document->id}:{$line->id}", $document->id);
            }
        }
        $document->update(['status' => 'completed', 'completed_by' => $operatorId, 'completed_at' => now()]);

        return $document->fresh('items');
    }

    private function lockedDocument(object $user, int $id, string $type, array $states): InventoryDocument
    {
        $clinicId = $this->ledger->clinicId($user);
        $document = InventoryDocument::query()
            ->with('items')
            ->where('clinic_id', $clinicId)
            ->where('document_type', $type)
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
        if (! $document) {
            throw new InventoryException('库存单据不存在', 404, 40410);
        }
        if (! in_array($document->status, $states, true)) {
            throw new InventoryException("单据状态{$document->status}不允许当前操作", 409, 40911);
        }

        return $document;
    }

    private function documentNo(string $type, int $clinicId): string
    {
        $prefix = ['receipt' => 'RK', 'issue' => 'LY', 'damage' => 'BS', 'count' => 'PD'][$type];

        return $prefix.now()->format('YmdHis').str_pad((string) $clinicId, 3, '0', STR_PAD_LEFT).strtoupper(Str::random(4));
    }

    private function page(LengthAwarePaginator $page): array
    {
        return ['list' => $page->items(), 'page' => $page->currentPage(), 'size' => $page->perPage(), 'total' => $page->total()];
    }
}
