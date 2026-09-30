<?php

namespace App\Http\Controllers\Drug;

use App\Exceptions\InventoryException;
use App\Filters\GetDrugInStocksFilter;
use App\Filters\GetDrugOutStocksFilter;
use App\Filters\GetStockChecksFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddStockCheckItemRequest;
use App\Http\Requests\AuditStockCheckRequest;
use App\Http\Requests\CreateDrugInStockRequest;
use App\Http\Requests\CreateDrugOutStockRequest;
use App\Http\Requests\CreateStockCheckRequest;
use App\Models\Drug\DrugInfo;
use App\Models\Drug\DrugInStock;
use App\Models\Drug\DrugOutStock;
use App\Models\Drug\DrugStockCheck;
use App\Models\Drug\DrugStockCheckItem;
use App\Models\Patient\PrescriptionOrder;
use App\Services\Inventory\InventoryWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function __construct(private readonly InventoryWorkflowService $inventoryWorkflow) {}

    /**
     * 药品入库
     */
    public function createDrugInStock(CreateDrugInStockRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（药剂师/药房管理员、库管/采购可以入库）
        if (! $this->canManageStock($user)) {
            return $this->error('无权限进行药品入库操作', [], 403);
        }

        // 查找药品
        $drug = DrugInfo::find($validated['drug_id']);

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的药品', [], 403);
        }

        return DrugInStock::transaction(function () use ($validated, $drug, $user) {
            // 创建入库记录
            $inStock = DrugInStock::create([
                'clinic_id' => $drug->clinic_id,
                'drug_id' => $validated['drug_id'],
                'quantity' => $validated['quantity'],
                'price' => $validated['price'],
                'batch_no' => $validated['batch_no'],
                'expiry_date' => $validated['expiry_date'],
                'manufacturer' => $validated['manufacturer'],
                'in_time' => $validated['in_time'] ?? now(),
                'operator_id' => $user->id,
            ]);

            // 更新药品库存
            $drug->update([
                'stock' => $drug->stock + $validated['quantity'],
                'purchase_price' => $validated['price'],
                'batch_no' => $validated['batch_no'],
                'expiry_date' => $validated['expiry_date'],
                'manufacturer' => $validated['manufacturer'],
            ]);

            // 加载关联数据
            $inStock->load(['drug', 'operator']);

            return $this->created('药品入库成功', $inStock->toArray());
        });
    }

    /**
     * 获取药品入库记录列表
     */
    public function getDrugInStocks(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询
        $query = DrugInStock::with(['drug', 'operator']);

        // 非超级管理员只能查看自己诊所的记录
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器
        $filter = new GetDrugInStocksFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $inStocks = $query->orderBy('in_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($inStocks, '药品入库记录获取成功');
    }

    /**
     * 药品出库
     */
    public function createDrugOutStock(CreateDrugOutStockRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（药剂师/药房管理员、库管/采购可以出库）
        if (! $this->canManageStock($user)) {
            return $this->error('无权限进行药品出库操作', [], 403);
        }

        // 查找药品
        $drug = DrugInfo::find($validated['drug_id']);

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的药品', [], 403);
        }

        // 检查库存是否充足
        if ($drug->stock < $validated['quantity']) {
            return $this->error('药品库存不足，当前库存：'.$drug->stock, [], 400);
        }

        // 验证处方单（如果有）
        $prescription = null;
        if ($validated['prescription_id']) {
            $prescription = PrescriptionOrder::find($validated['prescription_id']);
            if (! $prescription) {
                return $this->error('处方单不存在', [], 404);
            }

            // 验证处方单所属诊所
            if (! $user->isSuperAdmin() && $prescription->clinic_id !== $user->clinic_id) {
                return $this->error('无法操作其他诊所的处方单', [], 403);
            }
        }

        return DrugOutStock::transaction(function () use ($validated, $drug, $user) {
            // 创建出库记录
            $outStock = DrugOutStock::create([
                'clinic_id' => $drug->clinic_id,
                'drug_id' => $validated['drug_id'],
                'prescription_id' => $validated['prescription_id'] ?? null,
                'quantity' => $validated['quantity'],
                'price' => $drug->sell_price,
                'type' => $validated['type'],
                'out_time' => $validated['out_time'] ?? now(),
                'operator_id' => $user->id,
                'recipient_id' => $validated['recipient_id'] ?? null,
            ]);

            // 更新药品库存
            $drug->update([
                'stock' => $drug->stock - $validated['quantity'],
            ]);

            // 加载关联数据
            $outStock->load(['drug', 'operator', 'recipient', 'prescription']);

            return $this->created('药品出库成功', $outStock->toArray());
        });
    }

    /**
     * 获取药品出库记录列表
     */
    public function getDrugOutStocks(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询
        $query = DrugOutStock::with(['drug', 'operator', 'recipient', 'prescription']);

        // 非超级管理员只能查看自己诊所的记录
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器
        $filter = new GetDrugOutStocksFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $outStocks = $query->orderBy('out_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($outStocks, '药品出库记录获取成功');
    }

    /**
     * 创建库存盘点记录
     */
    public function createStockCheck(CreateStockCheckRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（药剂师/药房管理员、库管/采购可以创建盘点记录）
        if (! $this->canManageStock($user)) {
            return $this->error('无权限创建库存盘点记录', [], 403);
        }

        // 创建盘点记录
        $stockCheck = DrugStockCheck::create([
            'clinic_id' => $user->clinic_id,
            'check_date' => $validated['check_date'],
            'checker_id' => $user->id,
            'auditor_id' => null,
            'status' => 1, // 1-待盘点
        ]);

        return $this->created('库存盘点记录创建成功', $stockCheck->toArray());
    }

    /**
     * 添加盘点明细
     */
    public function addStockCheckItem(AddStockCheckItemRequest $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找盘点记录
        $stockCheck = DrugStockCheck::find($id);
        if (! $stockCheck) {
            return $this->error('库存盘点记录不存在', [], 404);
        }

        // 验证权限（只能由创建人添加明细）
        if (! $user->isSuperAdmin() && $stockCheck->checker_id !== $user->id) {
            return $this->error('无权限添加该盘点记录的明细', [], 403);
        }

        // 验证盘点记录状态（只有待盘点状态可以添加明细）
        if ($stockCheck->status !== 1) {
            return $this->error('该盘点记录已提交或已审核，无法添加明细', [], 400);
        }

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找药品
        $drug = DrugInfo::find($validated['drug_id']);

        // 验证诊所所有权
        if ($drug->clinic_id !== $stockCheck->clinic_id) {
            return $this->error('无法盘点其他诊所的药品', [], 403);
        }

        // 计算盘盈/盘亏数量
        $diffQuantity = $validated['actual_quantity'] - $drug->stock;

        // 创建盘点明细
        $stockCheckItem = DrugStockCheckItem::create([
            'check_id' => $id,
            'drug_id' => $validated['drug_id'],
            'system_quantity' => $drug->stock,
            'actual_quantity' => $validated['actual_quantity'],
            'diff_quantity' => $diffQuantity,
            'reason' => $validated['reason'] ?? '',
        ]);

        // 加载关联数据
        $stockCheckItem->load(['drug']);

        return $this->created('盘点明细添加成功', $stockCheckItem->toArray());
    }

    /**
     * 提交盘点记录
     */
    public function submitStockCheck(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找盘点记录
        $stockCheck = DrugStockCheck::find($id);
        if (! $stockCheck) {
            return $this->error('库存盘点记录不存在', [], 404);
        }

        // 验证权限（只能由创建人提交）
        if (! $user->isSuperAdmin() && $stockCheck->checker_id !== $user->id) {
            return $this->error('无权限提交该盘点记录', [], 403);
        }

        // 验证盘点记录状态（只有待盘点状态可以提交）
        if ($stockCheck->status !== 1) {
            return $this->error('该盘点记录已提交或已审核', [], 400);
        }

        // 验证是否有盘点明细
        if ($stockCheck->items()->count() === 0) {
            return $this->error('请先添加盘点明细', [], 400);
        }

        // 更新盘点记录状态
        $stockCheck->update([
            'status' => 2, // 2-待审核
        ]);

        return $this->success('库存盘点记录提交成功，等待审核', $stockCheck->toArray());
    }

    /**
     * 审核盘点记录
     */
    public function auditStockCheck(AuditStockCheckRequest $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();
        $stockCheck = DrugStockCheck::with(['checker', 'items'])->find($id);
        if (! $stockCheck) {
            return $this->error('库存盘点记录不存在', [], 404);
        }
        if (! $this->canAuditStock($user)) {
            return $this->error('无权限审核库存盘点记录', [], 403);
        }
        if ($stockCheck->status !== 2) {
            return $this->error('该盘点记录未提交或已审核', [], 400);
        }

        return DB::transaction(function () use ($validated, $stockCheck, $user) {
            if ((int) $validated['audit_status'] !== 3) {
                $stockCheck->update(['auditor_id' => $user->id, 'status' => $validated['audit_status']]);

                return $this->success('库存盘点记录审核不通过', $stockCheck->toArray());
            }
            $checker = $stockCheck->checker;
            if (! $checker || (int) $checker->id === (int) $user->id) {
                throw new InventoryException('盘点人与审核人必须为不同人员', 409, 40972);
            }

            $lines = [];
            foreach ($stockCheck->items as $legacyItem) {
                $inventoryItemId = DB::table('inventory_items')
                    ->where('clinic_id', $stockCheck->clinic_id)
                    ->where('drug_id', $legacyItem->drug_id)
                    ->whereNull('deleted_at')
                    ->value('id');
                if (! $inventoryItemId) {
                    throw new InventoryException('旧盘点明细中的药品尚未建立统一库存档案', 422, 42273);
                }
                $batches = DB::table('inventory_balances as balance')
                    ->join('inventory_batches as batch', 'batch.id', '=', 'balance.batch_id')
                    ->where('balance.clinic_id', $stockCheck->clinic_id)
                    ->where('balance.inventory_item_id', $inventoryItemId)
                    ->whereNull('batch.deleted_at')
                    ->orderBy('batch.expiry_date')
                    ->get(['batch.id', 'balance.available_qty']);
                if ($batches->isEmpty()) {
                    throw new InventoryException('旧盘点明细中的药品没有可盘点批次', 422, 42274);
                }
                $remaining = (float) $legacyItem->actual_quantity;
                $start = count($lines);
                foreach ($batches as $batch) {
                    $actual = min((float) $batch->available_qty, $remaining);
                    $remaining = round($remaining - $actual, 4);
                    $lines[] = [
                        'inventory_item_id' => (int) $inventoryItemId,
                        'batch_id' => (int) $batch->id,
                        'quantity' => 1,
                        'actual_qty' => $actual,
                    ];
                }
                if ($remaining > 0) {
                    $lines[$start]['actual_qty'] += $remaining;
                }
            }

            $document = $this->inventoryWorkflow->create($checker, 'count', [
                'remark' => '由旧盘点单 #'.$stockCheck->id.' 迁移审核',
                'items' => $lines,
            ], 'legacy-stock-check:'.$stockCheck->id);
            if (in_array($document->status, ['draft', 'rejected'], true)) {
                $document = $this->inventoryWorkflow->submit($checker, $document->id, 'count');
            }
            if ($document->status === 'submitted') {
                $document = $this->inventoryWorkflow->approve($user, $document->id, 'count', '旧接口审核通过');
            }
            $stockCheck->update(['auditor_id' => $user->id, 'status' => 3]);

            return $this->success('库存盘点记录审核通过，已由统一库存账本调整', [
                'legacy_check' => $stockCheck->toArray(),
                'inventory_document' => $document->toArray(),
            ]);
        }, 3);
    }

    /**
     * 获取盘点记录列表
     */
    public function getStockChecks(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询
        $query = DrugStockCheck::with(['checker', 'auditor']);

        // 非超级管理员只能查看自己诊所的记录
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器
        $filter = new GetStockChecksFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $stockChecks = $query->orderBy('check_date', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($stockChecks, '库存盘点记录获取成功');
    }

    /**
     * 获取盘点记录详情
     */
    public function getStockCheckDetail(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找盘点记录
        $stockCheck = DrugStockCheck::with(['checker', 'auditor', 'items.drug'])->find($id);
        if (! $stockCheck) {
            return $this->error('库存盘点记录不存在', [], 404);
        }

        // 验证权限（只能查看自己诊所的记录）
        if (! $user->isSuperAdmin() && $stockCheck->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该库存盘点记录', [], 403);
        }

        return $this->success('库存盘点记录详情获取成功', $stockCheck->toArray());
    }

    /**
     * 获取库存预警
     */
    public function getStockAlerts(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询
        $query = DrugInfo::query();

        // 非超级管理员只能查看自己诊所的记录
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 库存不足的药品（低于预警阈值）
        $lowStockDrugs = $query->clone()
            ->whereColumn('stock', '<', 'warning_stock')
            ->where('status', 1)
            ->orderBy('stock', 'asc')
            ->get();

        // 即将过期的药品（30天内过期）
        $expiringDrugs = $query->clone()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', Carbon::now()->addDays(30))
            ->where('status', 1)
            ->orderBy('expiry_date', 'asc')
            ->get();

        return $this->success('库存预警获取成功', [
            'low_stock_drugs' => $lowStockDrugs,
            'expiring_drugs' => $expiringDrugs,
        ]);
    }

    private function canManageStock($user): bool
    {
        return $user->isSuperAdmin()
            || $user->isClinicAdmin()
            || $user->hasRole('PHARMACIST')
            || $user->hasRole('STOCK_MANAGER');
    }

    private function canAuditStock($user): bool
    {
        return $this->canManageStock($user)
            || $user->hasRole('COMPLIANCE');
    }
}
