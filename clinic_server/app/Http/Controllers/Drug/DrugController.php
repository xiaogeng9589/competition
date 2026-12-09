<?php

namespace App\Http\Controllers\Drug;

use App\Filters\GetDrugListFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateDrugRequest;
use App\Http\Requests\GetDrugListRequest;
use App\Http\Requests\UpdateDrugRequest;
use App\Models\Drug\DrugInfo;
use App\Models\Drug\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrugController extends Controller
{
    /**
     * 药品建档
     *
     * @return JsonResponse
     */
    public function createDrug(CreateDrugRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        $validated = $request->validated();

        // 验证权限（药剂师/药房管理员、库管/采购可以建档）
        if (! $this->canManageDrugArchive($user)) {
            return $this->error('无权限创建药品档案', [], 403);
        }

        // 确定诊所ID
        // 超级管理员必须指定 clinic_id，普通用户使用自己的 clinic_id
        if ($user->isSuperAdmin()) {
            if (empty($validated['clinic_id'])) {
                return $this->error('超级管理员创建药品必须指定诊所ID', [], 400);
            }
            $clinicId = $validated['clinic_id'];
        } else {
            $clinicId = $user->clinic_id;
        }

        // 检查该诊所是否已添加过此档案药品
        $exists = DrugInfo::where('clinic_id', $clinicId)
            ->where('medicine_id', $validated['medicine_id'])
            ->exists();
        if ($exists) {
            return $this->error('该药品档案已添加到本诊所药品列表中', [], 400);
        }

        // 获取关联的药品档案信息
        $medicine = Medicine::find($validated['medicine_id']);

        // 自动生成诊所药品编码
        $code = $this->generateDrugCode($clinicId);

        // 创建药品（库存初始为0，通过入库流程增加）
        $drug = DrugInfo::create([
            'clinic_id' => $clinicId,
            'medicine_id' => $validated['medicine_id'],
            'category_id' => $validated['category_id'] ?? null,
            'code' => $code,
            'name' => $validated['name'],
            'generic_name' => $validated['generic_name'] ?? null,
            'spec' => $validated['spec'],
            'unit' => $validated['unit'] ?? $medicine->pack_unit ?? '盒',
            'manufacturer' => $validated['manufacturer'] ?? null,
            'purchase_price' => $validated['purchase_price'],
            'sell_price' => $validated['sell_price'],
            'allow_split_sale' => $validated['allow_split_sale'] ?? $medicine->allow_split_sale ?? 0,
            'split_price' => $validated['split_price'] ?? $medicine->split_price,
            'min_pack_qty' => $validated['min_pack_qty'] ?? $medicine->min_pack_qty,
            'min_pack_unit' => $validated['min_pack_unit'] ?? $medicine->min_pack_unit,
            'usage' => $validated['usage'] ?? $medicine->default_usage,
            'dosage' => $validated['dosage'] ?? $medicine->default_dosage,
            'dosage_unit' => $validated['dosage_unit'] ?? $medicine->default_dosage_unit,
            'frequency' => $validated['frequency'] ?? $medicine->default_frequency,
            'default_days' => $validated['default_days'] ?? $medicine->default_days,
            'remark' => $validated['remark'] ?? $medicine->default_remark,
            'stock' => 0,
            'type' => $validated['type'] ?? null,
            'warning_stock' => $validated['warning_stock'] ?? 0,
            'min_stock' => $validated['min_stock'] ?? 0,
            'max_stock' => $validated['max_stock'] ?? 0,
            'status' => 1,
            'medicare_code' => $validated['medicare_code'] ?? null,
            'medicare_type' => $validated['medicare_type'] ?? null,
        ]);

        return $this->created('药品建档成功', $drug->toArray());
    }

    /**
     * 修改药品档案
     *
     * @return JsonResponse
     */
    public function updateDrug(UpdateDrugRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找药品
        $drug = DrugInfo::find($id);
        if (! $drug) {
            return $this->error('药品不存在', [], 404);
        }

        // 验证权限（药剂师/药房管理员、库管/采购可以修改）
        if (! $this->canManageDrugArchive($user)) {
            return $this->error('无权限修改药品档案', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的药品', [], 403);
        }

        $validated = $request->validated();

        // 更新药品档案
        $drug->update($validated);

        return $this->success('药品档案修改成功', $drug->toArray());
    }

    /**
     * 药品下架
     *
     * @return JsonResponse
     */
    public function offlineDrug(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找药品
        $drug = DrugInfo::find($id);
        if (! $drug) {
            return $this->error('药品不存在', [], 404);
        }

        // 验证权限（药剂师/药房管理员、库管/采购可以下架）
        if (! $this->canManageDrugArchive($user)) {
            return $this->error('无权限下架药品', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的药品', [], 403);
        }

        // 更新药品状态为下架
        $drug->update(['status' => 0]);

        return $this->success('药品下架成功', $drug->toArray());
    }

    /**
     * 药品上架
     *
     * @return JsonResponse
     */
    public function onlineDrug(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找药品
        $drug = DrugInfo::find($id);
        if (! $drug) {
            return $this->error('药品不存在', [], 404);
        }

        // 验证权限（药剂师/药房管理员、库管/采购可以上架）
        if (! $this->canManageDrugArchive($user)) {
            return $this->error('无权限上架药品', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的药品', [], 403);
        }

        // 更新药品状态为上架
        $drug->update(['status' => 1]);

        return $this->success('药品上架成功', $drug->toArray());
    }

    /**
     * 获取药品列表
     *
     * @return JsonResponse
     */
    public function getDrugList(GetDrugListRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 使用过滤器构建查询
        $query = DrugInfo::filter(new GetDrugListFilter(DrugInfo::query(), $request->all()));

        // 非超级管理员只能查看自己诊所的药品
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 分页查询
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $allowedSorts = ['created_at', 'stock', 'sell_price', 'purchase_price', 'name'];
        if (! in_array($sortBy, $allowedSorts)) {
            $sortBy = 'created_at';
        }
        $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';

        if ($request->filled('prescription_kind') || $request->filled('catalog_group')) {
            $query->withMin(['batches as nearest_expiry_date' => function ($batch) {
                $batch->whereNull('drug_batches.deleted_at')->where('status', 1)->where('quantity', '>', 0)->whereDate('expiry_date', '>=', today());
            }], 'expiry_date');
        }
        $deprioritizeIds = collect(explode(',', (string) $request->input('deprioritize_ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(200)
            ->values()
            ->all();
        if ($deprioritizeIds !== []) {
            $placeholders = implode(',', array_fill(0, count($deprioritizeIds), '?'));
            $query->orderByRaw("CASE WHEN drug_infos.id IN ({$placeholders}) THEN 1 ELSE 0 END ASC", $deprioritizeIds);
        }
        $drugs = $query->with(['category', 'medicine'])->orderBy($sortBy, $sortOrder)
            ->paginate($request->input('size', 20));
        if (($request->filled('prescription_kind') || $request->filled('catalog_group')) && ! app(\App\Services\Inventory\InventorySettingsService::class)->settings((int) $user->clinic_id)['split_sale_enabled']) {
            $drugs->getCollection()->each(fn ($drug) => $drug->setAttribute('allow_split_sale', 0));
        }

        return $this->paginateData($drugs, '获取药品列表成功');
    }

    /**
     * 获取药品详情
     *
     * @return JsonResponse
     */
    public function getDrugDetail(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找药品
        $drug = DrugInfo::find($id);
        if (! $drug) {
            return $this->error('药品不存在', [], 404);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $drug->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的药品', [], 403);
        }

        return $this->success('获取药品详情成功', $drug->toArray());
    }

    /**
     * 自动生成诊所药品编码
     * 格式: DRG + 日期 + 4位序号，如 DRG202602110001
     */
    private function generateDrugCode(int $clinicId): string
    {
        $prefix = 'DRG';
        $date = date('Ymd');
        $last = DrugInfo::withTrashed()
            ->where('clinic_id', $clinicId)
            ->where('code', 'like', "{$prefix}{$date}%")
            ->orderBy('code', 'desc')
            ->value('code');

        if ($last) {
            $seq = intval(substr($last, -4)) + 1;
        } else {
            $seq = 1;
        }

        return $prefix.$date.str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function canManageDrugArchive($user): bool
    {
        return $user->isSuperAdmin()
            || $user->isClinicAdmin()
            || $user->hasRole('PHARMACIST')
            || $user->hasRole('STOCK_MANAGER');
    }
}
