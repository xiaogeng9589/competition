<?php

namespace App\Http\Controllers\Patient;

use App\Exceptions\InventoryException;
use App\Filters\GetPatientPrescriptionsFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuditPrescriptionRequest;
use App\Http\Requests\CreatePrescriptionRequest;
use App\Http\Requests\GetPrescriptionsRequest;
use App\Http\Requests\InvalidatePrescriptionRequest;
use App\Models\Drug\DrugInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PrescriptionDrugItem;
use App\Models\Patient\PrescriptionOrder;
use App\Services\Inventory\PrescriptionInventoryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrescriptionController extends Controller
{
    /**
     * 开具处方
     *
     * @return JsonResponse
     */
    public function createPrescription(CreatePrescriptionRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        $validated = $request->validated();

        // 验证就诊记录
        $visit = PatientVisitRecord::find($validated['visit_id']);
        if (! $visit) {
            return $this->error('就诊记录不存在', [], 404);
        }

        // 验证权限（只有医生可以开具处方）
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasRole('DOCTOR')) {
            return $this->error('无权限开具处方', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $visit->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的处方', [], 403);
        }

        // 生成处方单号（如 CF20251230001）
        $prescriptionNo = 'CF'.Carbon::now()->format('Ymd').Str::padLeft(PrescriptionOrder::count() + 1, 3, '0');

        // 计算处方总金额
        $totalAmount = 0;
        $splitEnabled = app(\App\Services\Inventory\InventorySettingsService::class)->settings((int) $visit->clinic_id)['split_sale_enabled'];
        foreach ($validated['drug_items'] as &$item) {
            $drug = DrugInfo::find($item['drug_id']);
            if (! $splitEnabled && ! empty($item['is_split_sale'])) {
                return $this->error('当前诊所仅支持整包装售卖，请关闭拆零选项', [], 422, 422);
            }

            // 判断是否使用拆零单价
            $isSplitSale = isset($item['is_split_sale']) && $item['is_split_sale'] && $drug->allow_split_sale && $drug->split_price;
            if ($isSplitSale) {
                $item['unit_price'] = $drug->split_price;
            } else {
                $item['unit_price'] = $drug->sell_price;
            }

            $item['amount'] = $item['unit_price'] * $item['quantity'];
            $totalAmount += $item['amount'];
            $item['clinic_id'] = $visit->clinic_id;
            $item['medicare_type'] = $drug->medicare_type;
        }

        if (isset($validated['amount'])) {
            $policy = app(\App\Services\FeePolicyService::class);
            if (! $policy->settings((int) $visit->clinic_id)['doctor_price_edit']
                && $policy->cents($validated['amount']) !== $policy->cents($totalAmount)) {
                return $this->error('诊所禁止医生修改处方金额', [], 403, 403);
            }
            $totalAmount = $validated['amount'];
        }

        // 创建处方单
        $prescription = PrescriptionOrder::create([
            'clinic_id' => $visit->clinic_id,
            'visit_id' => $validated['visit_id'],
            'patient_id' => $visit->patient_id,
            'doctor_id' => $user->id,
            'no' => $prescriptionNo,
            'status' => 1, // 未审核
            'amount' => $totalAmount,
        ]);

        // 创建处方药品明细
        foreach ($validated['drug_items'] as $item) {
            PrescriptionDrugItem::create([
                'prescription_id' => $prescription->id,
                'clinic_id' => $item['clinic_id'],
                'drug_id' => $item['drug_id'],
                'spec' => $item['spec'],
                'dosage' => $item['dosage'],
                'dosage_unit' => $item['dosage_unit'] ?? null,
                'usage' => $item['usage'] ?? null,
                'group_no' => ($item['group_no'] ?? 0) ?: null,
                'remark' => $item['remark'] ?? null,
                'drop_rate' => $item['drop_rate'] ?? null,
                'skin_test' => $item['skin_test'] ?? null,
                'unit' => $item['unit'],
                'frequency' => $item['frequency'],
                'course' => $item['course'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'amount' => $item['amount'],
                'medicare_type' => $item['medicare_type'] ?? null,
                'is_split_sale' => $item['is_split_sale'] ?? false,
            ]);
        }

        // 加载关联数据
        $prescription->refresh()->load(['clinic', 'visit', 'patient', 'doctor', 'drugItems.drug']);

        return $this->created('处方开具成功', $prescription->toArray());
    }

    public function pharmacyStaff()
    {
        return $this->success('药房人员获取成功', ['list' => app(\App\Services\PharmacyStaffService::class)->staff((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId)]);
    }

    /** 审核处方 */
    public function auditPrescription(AuditPrescriptionRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        $validated = $request->validated();

        // 查找处方
        $prescription = PrescriptionOrder::find($id);
        if (! $prescription) {
            return $this->error('处方不存在', [], 404);
        }

        // 验证处方审核权限
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasPermission('PRESCRIPTION_AUDIT')) {
            return $this->error('无权限审核处方', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $prescription->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的处方', [], 403);
        }

        // 验证处方状态
        if ($prescription->status !== 1) {
            return $this->error('处方已审核或已执行，无法再次审核', [], 400);
        }

        // 更新处方状态
        try {
            DB::transaction(function () use ($prescription, $validated, $user, $request) {
                $locked = PrescriptionOrder::query()->whereKey($prescription->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== PrescriptionOrder::STATUS_PENDING) {
                    abort(409, '处方状态已变更，请刷新后重试');
                }
                $staffService = app(\App\Services\PharmacyStaffService::class);
                $reviewStaff = isset($validated['review_staff_id']) ? $staffService->selected((int) $locked->clinic_id, (int) $validated['review_staff_id']) : $staffService->actor($user);
                if ((int) $validated['audit_status'] === PrescriptionOrder::STATUS_AUDITED) {
                    app(PrescriptionInventoryService::class)->reserve(
                        $locked,
                        $user,
                        $request->header('Idempotency-Key', 'prescription-audit:'.$locked->id)
                    );
                }
                $locked->update([
                    'status' => $validated['audit_status'],
                    'review_staff' => $reviewStaff,
                    'reviewer_id' => $user->id,
                    'reviewer_name' => $user->real_name ?: $user->username,
                    'reviewer_username' => $user->username,
                    'reviewer_role_name' => \App\Models\System\Role::find($request->attributes->get('workspace_context')->roleId)?->name,
                    'reviewed_at' => now(),
                    'invalid_reason' => (int) $validated['audit_status'] === PrescriptionOrder::STATUS_REJECTED
                        ? $validated['remark'] : null,
                    'inventory_status' => (int) $validated['audit_status'] === PrescriptionOrder::STATUS_REJECTED
                        ? 'unreserved' : 'reserved',
                    'inventory_message' => null,
                ]);
            }, 3);
        } catch (InventoryException $exception) {
            $prescription->update([
                'inventory_status' => 'shortage',
                'inventory_message' => $exception->getMessage(),
            ]);
            throw $exception;
        }

        // 加载关联数据
        $prescription->refresh()->load(['clinic', 'visit', 'patient', 'doctor', 'drugItems.drug']);

        $message = $validated['audit_status'] == 2 ? '处方审核通过' : '处方已退回医生';

        return $this->success($message, $prescription->toArray());
    }

    /**
     * 获取处方详情（用于打印）
     *
     * @return JsonResponse
     */
    public function getPrescriptionDetail(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找处方
        $prescription = PrescriptionOrder::with(['clinic', 'visit', 'patient', 'doctor', 'dispenser', 'drugItems.drug.category'])
            ->find($id);

        if (! $prescription) {
            return $this->error('处方不存在', [], 404);
        }

        // 验证权限（医生/护士/前台可以查看）
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasPermission('PRESCRIPTION_VIEW')) {
            return $this->error('无权限查看处方', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $prescription->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的处方', [], 403);
        }

        return $this->success('获取处方详情成功', $prescription->toArray());
    }

    /**
     * 作废处方
     *
     * @return JsonResponse
     */
    public function invalidatePrescription(InvalidatePrescriptionRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        $validated = $request->validated();

        // 查找处方
        $prescription = PrescriptionOrder::find($id);
        if (! $prescription) {
            return $this->error('处方不存在', [], 404);
        }

        // 验证权限（医生/诊所管理员可以作废）
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasRole('DOCTOR')) {
            return $this->error('无权限作废处方', [], 403);
        }

        // 验证诊所所有权
        if (! $user->isSuperAdmin() && $prescription->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的处方', [], 403);
        }

        DB::transaction(function () use ($prescription, $validated, $user, $request) {
            app(PrescriptionInventoryService::class)->release(
                $prescription,
                $user,
                $request->header('Idempotency-Key', 'prescription-invalidate:'.$prescription->id)
            );
            $prescription->update([
                'status' => PrescriptionOrder::STATUS_INVALID,
                'invalid_reason' => $validated['invalid_reason'],
            ]);
        }, 3);

        // 加载关联数据
        $prescription->refresh()->load(['clinic', 'visit', 'patient', 'doctor', 'drugItems.drug']);

        return $this->success('处方作废成功', $prescription->toArray());
    }

    /**
     * 获取处方列表（支持多条件筛选）
     *
     * @return JsonResponse
     */
    public function getPrescriptions(GetPrescriptionsRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasPermission('PRESCRIPTION_LIST')) {
            return $this->error('无权限查看处方列表', [], 403);
        }

        // 构建查询
        $query = PrescriptionOrder::with(['clinic', 'visit', 'patient', 'doctor', 'dispenser', 'drugItems.drug.category']);

        // 非超级管理员只能查看自己诊所的处方
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 医生只查看自己开具的处方，诊所管理员、护士、前台可查看本诊所处方
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && $user->hasRole('DOCTOR')) {
            $query->where('doctor_id', $user->id);
        }

        // 应用过滤器
        $filter = new GetPatientPrescriptionsFilter($query, $request->all());
        $query = $filter->apply();

        // 获取处方列表
        $prescriptions = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($prescriptions, '处方列表获取成功');
    }

    /**
     * 获取患者处方列表
     *
     * @param  int  $patientId
     * @return JsonResponse
     */
    public function getPatientPrescriptions(Request $request, int|string $patientId)
    {
        $patientId = (int) $patientId;
        if ($patientId <= 0) {
            return $this->error('无效的患者ID', [], 400);
        }

        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限
        if (! $user->isSuperAdmin() && ! $user->isClinicAdmin() && ! $user->hasPermission('PRESCRIPTION_LIST')) {
            return $this->error('无权限查看患者处方', [], 403);
        }

        // 构建查询
        $query = PrescriptionOrder::with(['clinic', 'visit', 'doctor', 'drugItems.drug.category'])
            ->where('patient_id', $patientId);

        // 非超级管理员只能查看自己诊所的处方
        if (! $user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器
        $filter = new GetPatientPrescriptionsFilter($query, $request->all());
        $query = $filter->apply();

        // 获取处方列表
        $prescriptions = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($prescriptions, '获取患者处方列表成功');
    }
}
