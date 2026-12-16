<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\InventoryException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CreateSettlementRequest;
use App\Http\Requests\Inventory\DispensePrescriptionRequest;
use App\Http\Requests\Inventory\ImportNhsaCatalogRequest;
use App\Http\Requests\Inventory\InspectReceiptRequest;
use App\Http\Requests\Inventory\InventoryActionRequest;
use App\Http\Requests\Inventory\MapNhsaCatalogRequest;
use App\Http\Requests\Inventory\SaveInventoryItemRequest;
use App\Http\Requests\Inventory\SaveSupplierRequest;
use App\Http\Requests\Inventory\StoreInventoryDocumentRequest;
use App\Http\Requests\Inventory\SubmitTraceRequest;
use App\Http\Requests\Inventory\UpdateInventoryDetailRequest;
use App\Models\Patient\PrescriptionOrder;
use App\Services\Drug\MarketDrugCatalogService;
use App\Services\Inventory\InventoryComplianceService;
use App\Services\Inventory\InventoryQueryService;
use App\Services\Inventory\InventoryWorkflowService;
use App\Services\Inventory\PrescriptionInventoryService;
use App\Services\Inventory\PurchaseReceiptImportService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryQueryService $queries,
        private readonly InventoryWorkflowService $workflow,
        private readonly InventoryComplianceService $compliance,
        private readonly PrescriptionInventoryService $prescriptions,
        private readonly MarketDrugCatalogService $marketCatalog,
        private readonly PurchaseReceiptImportService $receiptImport
    ) {}

    public function searchMarketDrugs(Request $request): JsonResponse
    {
        $keyword = (string) $request->input('keyword', '');
        $limit = (int) $request->input('limit', 20);

        return $this->success('市场药品匹配成功', $this->marketCatalog->search($request->user(), $keyword, $limit));
    }

    public function ensureMarketDrug(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'catalog_key' => 'nullable|string|max:80',
            'medicine_id' => 'nullable|integer|min:1',
            'approval_number' => 'nullable|string|max:50',
            'generic_name' => 'nullable|string|max:120',
        ]);

        return $this->success('药品档案匹配建档成功', $this->marketCatalog->ensureForClinic($request->user(), $validated));
    }

    public function createClinicDrug(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_code' => 'nullable|string|max:64',
            'name' => 'required|string|max:120',
            'generic_name' => 'nullable|string|max:120',
            'type' => 'nullable|string|max:40',
            'specification' => 'nullable|string|max:120',
            'manufacturer' => 'nullable|string|max:120',
            'minimum_unit' => 'required|string|max:20',
            'reference_cost' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'warning_quantity' => 'nullable|numeric|min:0',
            'storage_condition' => 'nullable|string|max:60',
            'usage' => 'nullable|string|max:60',
            'dosage' => 'nullable|string|max:40',
            'dosage_unit' => 'nullable|string|max:20',
            'frequency' => 'nullable|string|max:60',
            'default_days' => 'nullable|integer|min:1|max:90',
            'units' => 'nullable|array',
            'units.*.unit_name' => 'required_with:units|string|max:20',
            'units.*.conversion_to_minimum' => 'required_with:units|numeric|gt:0',
        ]);

        $item = $this->receiptImport->createClinicDrug($request->user(), $validated);

        return $this->success('药品库存档案创建成功', $item->toArray());
    }

    public function visionStatus(): JsonResponse
    {
        return $this->success('视觉 AI 状态获取成功', $this->receiptImport->visionStatus());
    }

    public function recognizeReceiptPhoto(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
            'demo_sample' => 'nullable|boolean',
        ]);

        $result = $this->receiptImport->recognizePhoto(
            $request->user(),
            $request->file('image'),
            (bool) ($validated['demo_sample'] ?? false)
        );

        return $this->success('采购单识别完成', $result);
    }

    public function matchReceiptLines(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_name' => 'nullable|string|max:120',
            'invoice_no' => 'nullable|string|max:80',
            'receipt_date' => 'nullable|string|max:32',
            'items' => 'required|array|min:1|max:200',
            'items.*.name' => 'required|string|max:160',
            'items.*.specification' => 'nullable|string|max:120',
            'items.*.manufacturer' => 'nullable|string|max:120',
            'items.*.approval_number' => 'nullable|string|max:60',
            'items.*.batch_no' => 'nullable|string|max:64',
            'items.*.expiry_date' => 'nullable|string|max:32',
            'items.*.quantity' => 'nullable|numeric|gt:0',
            'items.*.unit' => 'nullable|string|max:20',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
        ]);

        $result = $this->receiptImport->matchImportedLines(
            $request->user(),
            $validated['supplier_name'] ?? null,
            $validated['items'],
            $validated['invoice_no'] ?? null,
            $validated['receipt_date'] ?? null,
            'excel'
        );

        return $this->success('采购单明细匹配完成', $result);
    }

    public function dashboard(Request $request): JsonResponse
    {
        return $this->success('库存总览获取成功', $this->queries->dashboard($request->user()));
    }

    public function items(Request $request): JsonResponse
    {
        return $this->success('库存档案获取成功', $this->queries->items($request->user(), $request->only(['page', 'size', 'keyword', 'item_type'])));
    }

    public function saveItem(SaveInventoryItemRequest $request, ?int $id = null): JsonResponse
    {
        $item = $this->compliance->saveItem($request->user(), $request->validated(), $id);

        return $this->success($id ? '库存档案更新成功' : '库存档案创建成功', $item->toArray());
    }

    public function itemDetail(Request $request, int $id): JsonResponse
    {
        return $this->success('库存详情获取成功', $this->queries->itemDetail($request->user(), $id));
    }

    public function updateItemDetail(UpdateInventoryDetailRequest $request, int $id): JsonResponse
    {
        $this->compliance->updateItemDetail($request->user(), $id, $request->validated());
        return $this->success('库存详情保存成功', $this->queries->itemDetail($request->user(), $id));
    }

    public function stocks(Request $request): JsonResponse
    {
        return $this->success('库存余额获取成功', $this->queries->stocks($request->user(), $request->only(['page', 'size', 'keyword', 'item_type', 'drug_type', 'manufacturer', 'movement_type', 'warning', 'status'])));
    }

    public function batchStocks(Request $request): JsonResponse
    {
        return $this->success('库存批次余额获取成功', $this->queries->batchStocks($request->user(), $request->only(['page', 'size', 'keyword', 'item_id'])));
    }

    public function alerts(Request $request): JsonResponse
    {
        return $this->success('库存预警获取成功', $this->queries->alerts($request->user(), $request->only(['page', 'size', 'expiry_days'])));
    }

    public function movements(Request $request): JsonResponse
    {
        return $this->success('库存流水获取成功', $this->queries->movements($request->user(), $request->only(['page', 'size', 'movement_type', 'item_id'])));
    }

    public function documents(Request $request, string $type): JsonResponse
    {
        return $this->success('库存单据获取成功', $this->workflow->paginate($request->user(), $type, $request->only(['page', 'size', 'keyword', 'status'])));
    }

    public function document(Request $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据详情获取成功', $this->workflow->show($request->user(), $id, $type)->toArray());
    }

    public function storeDocument(StoreInventoryDocumentRequest $request, string $type): JsonResponse
    {
        $validated = $request->validated();
        $document = $this->workflow->create($request->user(), $type, $validated, $this->idempotencyKey($request, $validated));

        return $this->created('库存单据创建成功', $document->toArray());
    }

    public function inspectReceipt(InspectReceiptRequest $request, int $id): JsonResponse
    {
        return $this->success('到货验收成功', $this->workflow->inspectReceipt($request->user(), $id, $request->validated())->toArray());
    }

    public function completeDocument(InventoryActionRequest $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据完成成功', $this->workflow->complete($request->user(), $id, $type)->toArray());
    }

    public function submitDocument(InventoryActionRequest $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据提交成功', $this->workflow->submit($request->user(), $id, $type)->toArray());
    }

    public function approveDocument(InventoryActionRequest $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据审核通过', $this->workflow->approve($request->user(), $id, $type, $request->validated('remark'))->toArray());
    }

    public function rejectDocument(InventoryActionRequest $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据已驳回', $this->workflow->reject($request->user(), $id, $type, (string) $request->validated('remark'))->toArray());
    }

    public function cancelDocument(InventoryActionRequest $request, int $id, string $type): JsonResponse
    {
        return $this->success('库存单据已取消', $this->workflow->cancel($request->user(), $id, $type)->toArray());
    }

    public function suppliers(Request $request): JsonResponse
    {
        return $this->success('供应商获取成功', $this->compliance->suppliers($request->user(), $request->only(['page', 'size', 'keyword'])));
    }

    public function saveSupplier(SaveSupplierRequest $request, ?int $id = null): JsonResponse
    {
        $validated = $request->validated();
        $supplier = $this->compliance->saveSupplier(
            $request->user(),
            $validated,
            $id,
            $id ? null : $this->idempotencyKey($request, $validated)
        );

        return $this->success($id ? '供应商更新成功' : '供应商创建成功', (array) $supplier);
    }

    public function settlements(Request $request): JsonResponse
    {
        return $this->success('供应商结算获取成功', $this->compliance->settlements($request->user(), $request->only(['page', 'size', 'status'])));
    }

    public function createSettlement(CreateSettlementRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return $this->created('结算单创建成功', (array) $this->compliance->createSettlement(
            $request->user(),
            $validated,
            $this->idempotencyKey($request, $validated)
        ));
    }

    public function settlementAction(InventoryActionRequest $request, int $id, string $action): JsonResponse
    {
        return $this->success('结算操作成功', (array) $this->compliance->settlementAction($request->user(), $id, $action, $request->validated()));
    }

    public function catalogs(Request $request): JsonResponse
    {
        return $this->success('医保目录获取成功', $this->compliance->catalogs($request->user(), $request->only(['page', 'size', 'keyword', 'version'])));
    }

    public function importCatalog(ImportNhsaCatalogRequest $request): JsonResponse
    {
        return $this->success('医保目录导入成功', $this->compliance->importCatalog($request->user(), $request->validated()));
    }

    public function mapCatalog(MapNhsaCatalogRequest $request): JsonResponse
    {
        return $this->success('医保目录对码成功', (array) $this->compliance->mapCatalog($request->user(), $request->validated()));
    }

    public function traceJobs(Request $request): JsonResponse
    {
        return $this->success('追溯任务获取成功', $this->compliance->traceJobs($request->user(), $request->only(['page', 'size', 'status'])));
    }

    public function submitTrace(SubmitTraceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return $this->created('追溯任务创建成功', (array) $this->compliance->submitTrace($request->user(), $validated, $this->idempotencyKey($request, $validated)));
    }

    public function retryTrace(InventoryActionRequest $request, int $id): JsonResponse
    {
        return $this->success('追溯任务已重试', (array) $this->compliance->retryTrace($request->user(), $id));
    }

    public function dispense(DispensePrescriptionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $prescription = PrescriptionOrder::query()
            ->where('clinic_id', app(WorkspaceContext::class)->clinicId)
            ->findOrFail($validated['prescription_id']);
        $result = $this->prescriptions->dispense($prescription, $user, $this->idempotencyKey($request, $validated), $validated['remark'] ?? null, isset($validated['dispense_staff_id']) ? app(\App\Services\PharmacyStaffService::class)->selected((int) $prescription->clinic_id, (int) $validated['dispense_staff_id']) : null);

        return $this->success('处方发药成功', $result->toArray());
    }

    private function idempotencyKey(Request $request, array $validated): string
    {
        $key = trim((string) ($request->header('Idempotency-Key') ?: ($validated['idempotency_key'] ?? '')));
        if ($key === '') {
            throw new InventoryException('写操作必须提供 Idempotency-Key', 422, 42290);
        }

        return $key;
    }
}
