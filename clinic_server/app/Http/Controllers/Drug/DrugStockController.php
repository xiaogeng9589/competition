<?php

namespace App\Http\Controllers\Drug;

use App\Exceptions\InventoryException;
use App\Http\Controllers\Controller;
use App\Services\Inventory\InventoryQueryService;
use App\Services\Inventory\InventoryWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 旧 /api/stocks/* 兼容控制器。
 *
 * 所有写操作已委托统一库存服务；clinic_id/operator_id 等旧客户端字段不再作为权限范围来源。
 */
class DrugStockController extends Controller
{
    public function __construct(
        private readonly InventoryWorkflowService $workflow,
        private readonly InventoryQueryService $queries
    ) {}

    public function stockIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'drug_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'batch_no' => ['required', 'string', 'max:100'],
            'production_date' => ['nullable', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'supplier_id' => ['nullable', 'integer'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
        $itemId = $this->itemId($request, (int) $validated['drug_id']);
        $key = $this->legacyKey($request, 'stock-in', $validated);
        $document = $this->workflow->create($request->user(), 'receipt', [
            'supplier_id' => $validated['supplier_id'] ?? null,
            'remark' => $validated['remark'] ?? null,
            'items' => [[
                'inventory_item_id' => $itemId,
                'quantity' => $validated['quantity'],
                'batch_no' => $validated['batch_no'],
                'production_date' => $validated['production_date'] ?? null,
                'expiry_date' => $validated['expiry_date'],
                'unit_cost' => $validated['purchase_price'],
            ]],
        ], $key);
        if ($document->status === 'draft') {
            $document = $this->workflow->inspectReceipt($request->user(), $document->id, [
                'items' => [[
                    'id' => $document->items->first()->id,
                    'qualified_qty' => (float) $validated['quantity'],
                    'pending_qty' => 0,
                    'unqualified_qty' => 0,
                ]],
            ]);
        }
        if ($document->status === 'inspected') {
            $document = $this->workflow->complete($request->user(), $document->id, 'receipt');
        }

        return $this->success('入库成功（统一库存账本）', $document->toArray());
    }

    public function inStockList(Request $request): JsonResponse
    {
        return $this->success('入库记录获取成功', $this->workflow->paginate($request->user(), 'receipt', $this->pageFilters($request)));
    }

    public function stockOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'drug_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'recipient_id' => ['nullable', 'integer'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
        $itemId = $this->itemId($request, (int) $validated['drug_id']);
        $document = $this->workflow->create($request->user(), 'issue', [
            'receiver_id' => $validated['recipient_id'] ?? null,
            'department_name' => '旧接口领用',
            'signed_at' => now(),
            'remark' => $validated['remark'] ?? null,
            'items' => [['inventory_item_id' => $itemId, 'quantity' => $validated['quantity']]],
        ], $this->legacyKey($request, 'stock-out', $validated));
        if ($document->status === 'draft') {
            $document = $this->workflow->complete($request->user(), $document->id, 'issue');
        }

        return $this->success('出库成功（统一库存账本）', $document->toArray());
    }

    public function outStockList(Request $request): JsonResponse
    {
        return $this->success('出库记录获取成功', $this->workflow->paginate($request->user(), 'issue', $this->pageFilters($request)));
    }

    public function createCheck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.drug_id' => ['required', 'integer'],
            'items.*.actual_stock' => ['required', 'numeric', 'min:0'],
            'items.*.remark' => ['nullable', 'string', 'max:500'],
        ]);
        $lines = [];
        foreach ($validated['items'] as $item) {
            $inventoryItemId = $this->itemId($request, (int) $item['drug_id']);
            $batches = DB::table('inventory_balances as b')
                ->join('inventory_batches as batch', 'batch.id', '=', 'b.batch_id')
                ->where('b.clinic_id', $request->user()->clinic_id)
                ->where('b.inventory_item_id', $inventoryItemId)
                ->whereNull('batch.deleted_at')
                ->orderBy('batch.expiry_date')
                ->lockForUpdate()
                ->get(['batch.id', 'b.available_qty']);
            if ($batches->isEmpty()) {
                throw new InventoryException('待盘点药品没有库存批次', 422, 42270);
            }
            $remaining = (float) $item['actual_stock'];
            foreach ($batches as $index => $batch) {
                $actual = min((float) $batch->available_qty, $remaining);
                $remaining = round($remaining - $actual, 4);
                if ($index === 0 && $remaining > 0 && $batches->count() === 1) {
                    $actual += $remaining;
                    $remaining = 0;
                }
                $lines[] = [
                    'inventory_item_id' => $inventoryItemId,
                    'batch_id' => $batch->id,
                    'quantity' => 1,
                    'actual_qty' => $actual,
                ];
            }
            if ($remaining > 0) {
                $lines[count($lines) - $batches->count()]['actual_qty'] += $remaining;
            }
        }
        $document = $this->workflow->create($request->user(), 'count', ['items' => $lines], $this->legacyKey($request, 'stock-check', $validated));

        return $this->success('盘点单创建成功（统一库存账本）', $document->toArray());
    }

    public function confirmCheck(Request $request, int $id): JsonResponse
    {
        $document = $this->workflow->approve($request->user(), $id, 'count', '旧接口审核');

        return $this->success('盘点确认成功（统一库存账本）', $document->toArray());
    }

    public function checkList(Request $request): JsonResponse
    {
        return $this->success('盘点记录获取成功', $this->workflow->paginate($request->user(), 'count', $this->pageFilters($request)));
    }

    public function expiryAlerts(Request $request): JsonResponse
    {
        return $this->success('效期预警获取成功', $this->queries->alerts($request->user(), [
            'page' => 1,
            'size' => 100,
            'expiry_days' => $request->integer('warning_days', 90),
        ]));
    }

    public function stockAlerts(Request $request): JsonResponse
    {
        return $this->success('库存预警获取成功', $this->queries->alerts($request->user(), $this->pageFilters($request)));
    }

    private function itemId(Request $request, int $drugId): int
    {
        $itemId = DB::table('inventory_items')
            ->where('clinic_id', $request->user()->clinic_id)
            ->where('drug_id', $drugId)
            ->where('enabled', true)
            ->whereNull('deleted_at')
            ->value('id');
        if (! $itemId) {
            throw new InventoryException('药品尚未建立统一库存档案', 422, 42271);
        }

        return (int) $itemId;
    }

    private function legacyKey(Request $request, string $prefix, array $payload): string
    {
        return $request->header('Idempotency-Key')
            ?: $prefix.':'.$request->user()->id.':'.hash('sha256', json_encode($payload).':'.now()->format('YmdHi'));
    }

    private function pageFilters(Request $request): array
    {
        return [
            'page' => $request->integer('page', 1),
            'size' => $request->integer('size', $request->integer('page_size', 20)),
            'status' => $request->input('status'),
            'keyword' => $request->input('keyword'),
        ];
    }
}
