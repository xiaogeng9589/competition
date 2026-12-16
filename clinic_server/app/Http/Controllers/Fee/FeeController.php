<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Fee\FeeItem;
use App\Models\Clinic\ClinicServiceItem;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\RegisterRecord;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Patient\ExaminationOrder;
use App\Models\Patient\ExaminationItem;
use App\Http\Requests\CreateFeeItemRequest;
use App\Http\Requests\UpdateFeeItemRequest;
use App\Http\Requests\DiscountFeeItemRequest;
use App\Http\Requests\GetFeeItemsRequest;
use App\Models\Fee\SettlementRecord;
use App\Filters\GetFeeItemsFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FeeController extends Controller
{
    public function workbenchAction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => 'required|integer',
            'fee_item_ids' => 'required|array|min:1|max:200',
            'fee_item_ids.*' => 'required|integer|distinct',
            'action' => 'required|in:hold,resume,close,arrears',
        ]);
        app(\App\Services\FeeWorkbenchService::class)->apply($request->user('sanctum'), $data);

        return $this->success('收费单已更新');
    }

    public function updateLine(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['kind' => 'required|in:drug_item,examination,fee', 'line_id' => 'required|integer', 'unit_price' => 'required|numeric|between:0,99999999']);
        $fee = FeeItem::findOrFail($id);
        app(\App\Services\FeePolicyService::class)->updateLine($fee, $data);
        return $this->success('单项价格已更新', $fee->fresh()->toArray());
    }

    /**
     * 费用录入
     */
    public function createFeeItem(CreateFeeItemRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        $patient = PatientInfo::find($validated['patient_id']);
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的患者费用', [], 403);
        }

        $visitId = $validated['visit_id'] ?? $request->input('visit_id');
        if (empty($visitId)) {
            $latestVisit = PatientVisitRecord::where('clinic_id', $patient->clinic_id)
                ->where('patient_id', $patient->id)
                ->whereDate('visit_time', today())
                ->latest('visit_time')
                ->first();
            if ($latestVisit) {
                $visit = $latestVisit;
            } else {
                $defaultDeptId = \App\Models\Clinic\ClinicDepartment::where('clinic_id', $patient->clinic_id)->value('id');
                $visit = PatientVisitRecord::create([
                    'clinic_id' => $patient->clinic_id,
                    'patient_id' => $patient->id,
                    'dept_id' => $defaultDeptId,
                    'doctor_id' => $user->id,
                    'visit_time' => now(),
                    'complaint' => '前台快捷收费',
                    'status' => 1,
                ]);
            }
            $visitId = $visit->id;
        } else {
            $visit = PatientVisitRecord::find($visitId);
            if (!$visit || $visit->patient_id !== $patient->id) {
                return $this->error('就诊记录与患者不匹配', [], 422, 422);
            }
            if (!$user->isSuperAdmin() && $visit->clinic_id !== $user->clinic_id) {
                return $this->error('无法操作其他诊所的就诊记录费用', [], 403);
            }
        }

        if (! empty($validated['service_item_id'])) {
            $service = ClinicServiceItem::where('clinic_id', $patient->clinic_id)
                ->where('enabled', true)->find($validated['service_item_id']);
            if (! $service || $service->type !== $validated['type']) {
                return $this->error('诊疗项目不可用于该诊所或费用类别', [], 422);
            }
        }

        $feeItem = FeeItem::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $validated['patient_id'],
            'visit_id' => $visitId,
            'type' => $validated['type'],
            'relate_id' => $validated['relate_id'] ?? null,
            'service_item_id' => $validated['service_item_id'] ?? null,
            'amount' => $validated['amount'],
            'discount' => 0,
            'actual_amount' => $validated['amount'],
        ]);

        $feeItem->load(['patient', 'visit', 'clinic']);
        return $this->created('费用录入成功', $feeItem->toArray());
    }

    /**
     * 费用修改
     */
    public function updateFeeItem(UpdateFeeItemRequest $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        $feeItem = FeeItem::find($id);
        if (!$feeItem) {
            return $this->error('费用记录不存在', [], 404);
        }
        if (!$user->isSuperAdmin() && $feeItem->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的费用记录', [], 403);
        }

        $policy = app(\App\Services\FeePolicyService::class);
        $policy->assertCashier();
        $policy->assertEditable($feeItem);
        if (!$policy->settings((int) $feeItem->clinic_id)['cashier_item_price_edit']) {
            return $this->error('诊所禁止收费员修改单项价格', [], 403, 403);
        }
        $updateData = [];
        if (isset($validated['type'])) {
            $updateData['type'] = $validated['type'];
        }
        if (isset($validated['relate_id'])) {
            $updateData['relate_id'] = $validated['relate_id'];
        }
        if (isset($validated['amount'])) {
            if ($validated['amount'] < $feeItem->discount) {
                return $this->error('修改后的金额不能低于已有减免', [], 422);
            }
            $updateData['amount'] = $validated['amount'];
            $updateData['actual_amount'] = $validated['amount'] - $feeItem->discount;
        }

        $feeItem->update($updateData);
        $feeItem->load(['patient', 'visit', 'clinic']);
        return $this->success('费用修改成功', $feeItem->toArray());
    }

    /**
     * 费用减免
     */
    public function discountFeeItem(DiscountFeeItemRequest $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        $feeItem = FeeItem::find($id);
        if (!$feeItem) {
            return $this->error('费用记录不存在', [], 404);
        }
        if (!$user->isSuperAdmin() && $feeItem->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的费用记录', [], 403);
        }
        $policy = app(\App\Services\FeePolicyService::class);
        $policy->assertCashier();
        $policy->assertEditable($feeItem);
        if (!$policy->settings((int) $feeItem->clinic_id)['cashier_item_price_edit']) {
            return $this->error('诊所禁止收费员修改单项价格', [], 403, 403);
        }
        if ($validated['discount'] > $feeItem->amount) {
            return $this->error('减免金额不能超过原费用金额', [], 400);
        }

        $feeItem->update([
            'discount' => $validated['discount'],
            'actual_amount' => $feeItem->amount - $validated['discount'],
            'discount_reason' => $validated['discount_reason'],
        ]);

        $feeItem->load(['patient', 'visit', 'clinic']);
        return $this->success('费用减免成功', $feeItem->toArray());
    }

    /**
     * 获取费用记录列表
     */
    public function getFeeItems(GetFeeItemsRequest $request): JsonResponse
    {
        app(\App\Services\FeePolicyService::class)->closeExpired((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId);
        $user = $request->user('sanctum');
        $validated = $request->validated();

        $query = FeeItem::filter(new GetFeeItemsFilter(FeeItem::query(), $request->all()))
            ->with(['patient', 'visit', 'clinic']);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        $feeItems = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($feeItems, '费用记录获取成功');
    }

    /**
     * 按患者分组的费用汇总列表（费用管理左侧面板）
     *
     * 数据来源：
     * 1. 有费用记录的患者（从 FeeItem 表）
     * 2. 当天已完成就诊但无费用的患者（从 RegisterRecord 表，status=3）
     */
    public function getPatientFeeList(Request $request): JsonResponse
    {
        app(\App\Services\FeePolicyService::class)->closeExpired((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId);
        $user = $request->user('sanctum');
        $clinicId = $user->isSuperAdmin() ? null : $user->clinic_id;

        // 日期参数 - 不设默认值，由前端控制
        $date = $request->input('date');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $patientName = $request->input('patient_name');
        $tab = $request->input('tab', 'charge');

        // ========== 1. 从费用表获取有费用记录的患者 ==========
        $feeQuery = FeeItem::query();
        if ($tab !== 'history') {
            $feeQuery->where('status', '!=', FeeItem::STATUS_CLOSED);
        }
        if ($clinicId) {
            $feeQuery->where('clinic_id', $clinicId);
        }
        if ($date) {
            $feeQuery->whereDate('created_at', $date);
        }
        if ($startDate) {
            $feeQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $feeQuery->whereDate('created_at', '<=', $endDate);
        }
        if ($patientName) {
            $feeQuery->whereHas('patient', fn($q) => $q->where('name', 'like', "%{$patientName}%"));
        }

        // 费用汇总（同时汇总待收金额与已收金额，保证「已收/历史」卡片不显示 ¥0.00）
        $feeList = (clone $feeQuery)
            ->select('patient_id')
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) THEN actual_amount ELSE 0 END) as total_amount',
                [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN COALESCE(settled_amount, actual_amount) ELSE 0 END) as paid_amount',
                [FeeItem::STATUS_PAID]
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as unpaid_count',
                [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS]
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as paid_count',
                [FeeItem::STATUS_PAID, FeeItem::STATUS_REFUNDED]
            )
            ->selectRaw('MAX(created_at) as latest_time')
            ->selectRaw(
                'MAX(CASE WHEN status IN (?, ?) THEN COALESCE(paid_at, updated_at, created_at) ELSE NULL END) as latest_paid_time',
                [FeeItem::STATUS_PAID, FeeItem::STATUS_REFUNDED]
            )
            ->selectRaw('MIN(status) as min_status')
            ->selectRaw('MAX(CASE WHEN status IN (1, 3) AND is_held = 1 THEN 1 ELSE 0 END) as has_held')
            ->selectRaw('MAX(CASE WHEN status IN (2, 4) THEN 1 ELSE 0 END) as has_history')
            ->groupBy('patient_id')
            ->get()
            ->keyBy('patient_id');

        // ========== 2. 从挂号表获取当天已完成就诊的患者（补充无费用的） ==========
        $registerQuery = RegisterRecord::where('status', 3); // 已完成就诊
        // 只补充尚未生成费用的就诊，不能将已关闭收费单重新当作零费用待收。
        $registerQuery->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('fee_items as billed_fees')
                ->whereColumn('billed_fees.patient_id', 'register_records.patient_id')
                ->whereColumn('billed_fees.clinic_id', 'register_records.clinic_id')
                ->whereNull('billed_fees.deleted_at')
                ->where(function ($fee) {
                    $fee->where(function ($registration) {
                        $registration->where('billed_fees.type', '挂号费')
                            ->whereColumn('billed_fees.relate_id', 'register_records.id');
                    })->orWhereExists(function ($visit) {
                        $visit->selectRaw('1')->from('patient_visit_records as billed_visits')
                            ->whereColumn('billed_visits.id', 'billed_fees.visit_id')
                            ->whereColumn('billed_visits.register_id', 'register_records.id')
                            ->whereColumn('billed_visits.clinic_id', 'register_records.clinic_id')
                            ->whereNull('billed_visits.deleted_at');
                    });
                });
        });
        if ($clinicId) {
            $registerQuery->where('clinic_id', $clinicId);
        }
        if ($date) {
            $registerQuery->whereDate('visit_date', $date);
        }
        if ($startDate) {
            $registerQuery->whereDate('visit_date', '>=', $startDate);
        }
        if ($endDate) {
            $registerQuery->whereDate('visit_date', '<=', $endDate);
        }
        if ($patientName) {
            $registerQuery->whereHas('patient', fn($q) => $q->where('name', 'like', "%{$patientName}%"));
        }

        $completedPatients = $registerQuery
            ->select('patient_id')
            ->selectRaw('MAX(register_time) as latest_time')
            ->groupBy('patient_id')
            ->get()
            ->keyBy('patient_id');

        // ========== 3. 合并两个数据源 ==========
        $allPatientIds = $feeList->keys()->merge($completedPatients->keys())->unique();
        $patients = PatientInfo::whereIn('id', $allPatientIds)->get()->keyBy('id');

        // 获取每个患者的费用状态详情
        $patientFeeStatus = [];
        foreach ($feeList as $patientId => $feeData) {
            // 查询该患者是否有未付款(1)或欠费(3)的费用
            $hasUnpaid = FeeItem::where('patient_id', $patientId)
                ->where('status', 1)
                ->when($date, fn($q) => $q->whereDate('created_at', $date))
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->when($clinicId, fn($q) => $q->where('clinic_id', $clinicId))
                ->exists();

            $hasArrears = FeeItem::where('patient_id', $patientId)
                ->where('status', 3)
                ->when($date, fn($q) => $q->whereDate('created_at', $date))
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->when($clinicId, fn($q) => $q->where('clinic_id', $clinicId))
                ->exists();

            $patientFeeStatus[$patientId] = [
                'has_unpaid' => $hasUnpaid,
                'has_arrears' => $hasArrears,
            ];
        }

        // 批量补充患者费用类别摘要、接诊医生与最近结算方式，避免 N+1 查询
        $patientMeta = [];
        if ($allPatientIds->isNotEmpty()) {
            $recentFees = (clone $feeQuery)
                ->whereIn('patient_id', $allPatientIds)
                ->with(['visit.doctor'])
                ->orderByDesc('created_at')
                ->get(['id', 'patient_id', 'visit_id', 'type', 'status', 'settlement_id', 'created_at']);

            $settlementIds = $recentFees->pluck('settlement_id')->filter()->unique()->values();
            $settlementMap = $settlementIds->isNotEmpty()
                ? SettlementRecord::whereIn('id', $settlementIds)->pluck('pay_type', 'id')
                : collect();

            foreach ($recentFees->groupBy('patient_id') as $pid => $rows) {
                $activeRows = $tab === 'history'
                    ? $rows->whereIn('status', [FeeItem::STATUS_PAID, FeeItem::STATUS_REFUNDED])
                    : $rows->whereIn('status', [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS]);
                $sampleRows = $activeRows->isNotEmpty() ? $activeRows : $rows;
                $firstDoctor = $sampleRows->first(fn ($r) => $r->visit?->doctor)?->visit?->doctor;
                $latestSettlementId = $rows->first(fn ($r) => !empty($r->settlement_id))?->settlement_id;

                $patientMeta[$pid] = [
                    'fee_types' => $sampleRows->pluck('type')->filter()->unique()->values()->take(3)->all(),
                    'doctor_name' => $firstDoctor ? ($firstDoctor->real_name ?? $firstDoctor->username) : null,
                    'latest_pay_type' => $latestSettlementId ? ($settlementMap->get($latestSettlementId) ?: null) : null,
                ];
            }
        }

        $result = [];
        foreach ($allPatientIds as $patientId) {
            $patient = $patients->get($patientId);
            $feeData = $feeList->get($patientId);
            $registerData = $completedPatients->get($patientId);
            $meta = $patientMeta[$patientId] ?? [];

            $unpaidAmount = (float) ($feeData->total_amount ?? 0);
            $paidAmount = (float) ($feeData->paid_amount ?? 0);
            $latestTime = $tab === 'history'
                ? ($feeData->latest_paid_time ?? $feeData->latest_time ?? $registerData->latest_time ?? null)
                : ($feeData->latest_time ?? $registerData->latest_time ?? null);

            $hasUnpaid = $patientFeeStatus[$patientId]['has_unpaid'] ?? false;
            $hasArrears = $patientFeeStatus[$patientId]['has_arrears'] ?? false;
            $hasHistory = (bool) ($feeData->has_history ?? false);

            $result[] = [
                'patient_id' => $patientId,
                'patient_name' => $patient->name ?? '未知',
                'gender' => $patient->gender ?? 0,
                'total_amount' => $tab === 'history' ? $paidAmount : $unpaidAmount,
                'paid_amount' => $paidAmount,
                'item_count' => (int) ($tab === 'history' ? ($feeData->paid_count ?? 0) : ($feeData->unpaid_count ?? 0)),
                'fee_types' => $meta['fee_types'] ?? [],
                'doctor_name' => $meta['doctor_name'] ?? null,
                'latest_pay_type' => $meta['latest_pay_type'] ?? null,
                'latest_time' => $latestTime,
                'has_unpaid' => $hasUnpaid,
                'has_arrears' => $hasArrears,
                'has_held' => (bool) ($feeData->has_held ?? false),
                'has_history' => $hasHistory,
                'has_fee' => $feeData !== null,
            ];
        }

        // 按时间倒序排序
        usort($result, fn($a, $b) => strtotime($b['latest_time'] ?? '1970-01-01') - strtotime($a['latest_time'] ?? '1970-01-01'));

        // ========== 4. 计算各标签页的患者数 ==========
        $allCount = count($result);
        $repayCount = (clone $feeQuery)->where('status', 3)->distinct('patient_id')->count('patient_id');
        $refundCount = (clone $feeQuery)->where('status', 4)->distinct('patient_id')->count('patient_id');
        $historyCount = count(array_filter($result, fn ($item) => $item['has_history']));

        $tabsData = [
            'retail' => 0,
            'charge' => $allCount,
            'refund' => $refundCount,
            'repay' => $repayCount,
            'pending' => count(array_filter($result, fn ($item) => ($item['has_unpaid'] || !$item['has_fee']) && !$item['has_held'] && !$item['has_arrears'])),
            'held' => count(array_filter($result, fn ($item) => $item['has_held'] && !$item['has_arrears'])),
            'history' => $historyCount,
        ];

        // ========== 5. 根据 tab 过滤结果 ==========
        if ($tab === 'history') {
            $result = array_filter($result, fn ($item) => $item['has_history']);
        } elseif ($tab === 'pending') {
            $result = array_filter($result, fn ($item) => ($item['has_unpaid'] || !$item['has_fee']) && !$item['has_held'] && !$item['has_arrears']);
        } elseif ($tab === 'held') {
            $result = array_filter($result, fn ($item) => $item['has_held'] && !$item['has_arrears']);
        } elseif ($tab === 'repay') {
            $repayPatientIds = (clone $feeQuery)->where('status', 3)->pluck('patient_id')->unique()->toArray();
            $result = array_filter($result, fn($item) => in_array($item['patient_id'], $repayPatientIds));
        } elseif ($tab === 'refund') {
            $refundPatientIds = (clone $feeQuery)->where('status', 4)->pluck('patient_id')->unique()->toArray();
            $result = array_filter($result, fn($item) => in_array($item['patient_id'], $refundPatientIds));
        } elseif ($tab === 'retail') {
            return $this->success('获取患者费用列表成功', ['list' => [], 'tabs' => $tabsData]);
        }

        $result = array_values($result);
        $statusCounts = [
            'all' => count($result),
            'paid' => count(array_filter($result, fn($item) => $item['has_fee'] && !$item['has_unpaid'] && !$item['has_arrears'])),
            'unpaid' => count(array_filter($result, fn($item) => $item['has_unpaid'] || $item['has_arrears'])),
        ];

        // ========== 6. 根据状态筛选过滤结果 ==========
        $statusFilter = $request->input('status_filter');
        if ($statusFilter === 'paid') {
            // 已结清：有费用记录且没有未付款/欠费的费用
            $result = array_filter($result, fn($item) => $item['has_fee'] && !$item['has_unpaid'] && !$item['has_arrears']);
        } elseif ($statusFilter === 'unpaid') {
            // 未付款：有未付款或欠费的
            $result = array_filter($result, fn($item) => $item['has_unpaid'] || $item['has_arrears']);
        }

        return $this->success('获取患者费用列表成功', [
            'list' => array_values($result),
            'tabs' => $tabsData,
            'status_counts' => $statusCounts,
        ]);
    }

    /**
     * 获取患者费用明细（费用管理右侧面板）
     */
    public function getPatientFeeDetail(Request $request, int $patientId): JsonResponse
    {
        app(\App\Services\FeePolicyService::class)->closeExpired((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId);
        $user = $request->user('sanctum');

        $patient = PatientInfo::find($patientId);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该患者费用', [], 403);
        }

        $feeQuery = FeeItem::where('patient_id', $patientId)
            ->with(['visit'])
            ->orderBy('created_at', 'desc');

        // 费用管理右侧面板仅展示待收款项（待付款/欠费）
        $feeQuery->whereIn('status', [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS]);

        if (!$user->isSuperAdmin()) {
            $feeQuery->where('clinic_id', $user->clinic_id);
        }

        if ($request->filled('date')) {
            $feeQuery->whereDate('created_at', $request->input('date'));
        }

        $feeItems = $feeQuery->get();

        $groups = [];
        foreach ($feeItems as $fee) {
            $detailItems = $this->getRelateDetailItems($fee);
            $statusTextMap = [
                1 => '待付款',
                2 => '已付款',
                3 => '欠费',
                4 => '已退费',
                5 => '已关闭',
            ];
            $groups[] = [
                'fee_id' => $fee->id,
                'type' => $fee->type,
                'visit_id' => $fee->visit_id,
                'amount' => $fee->amount,
                'discount' => $fee->discount,
                'actual_amount' => $fee->settled_amount ?? $fee->actual_amount,
                'status' => $fee->status,
                'is_held' => $fee->is_held,
                'status_text' => $statusTextMap[$fee->status] ?? '未知',
                'created_at' => $fee->created_at,
                'detail_items' => $detailItems,
            ];
        }

        $settlements = SettlementRecord::where('patient_id', $patientId)
            ->with(['operator'])
            ->orderBy('pay_time', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'no' => $s->no,
                    'total' => $s->total,
                    'actual_pay' => $s->actual_pay,
                    'pay_type' => $s->pay_type,
                    'pay_time' => $s->pay_time,
                    'operator' => $s->operator->real_name ?? $s->operator->username ?? '未知',
                ];
            });

        $visit = $feeItems->first()?->visit ?? PatientVisitRecord::where('patient_id', $patientId)->latest('visit_time')->first();
        $visit?->load(['doctor', 'department']);

        $categorySummary = $feeItems
            ->groupBy('type')
            ->map(fn ($rows, $type) => [
                'type' => $type,
                'count' => $rows->count(),
                'amount' => round((float) $rows->sum(fn ($f) => (float) ($f->settled_amount ?? $f->actual_amount)), 2),
            ])
            ->values()
            ->all();

        return $this->success('获取患者费用明细成功', [
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'gender' => $patient->gender,
                'age' => $patient->real_time_age,
                'age_months' => $patient->age_months,
            ],
            'current_visit' => $visit ? [
                'id' => $visit->id,
                'doctor_name' => $visit->doctor?->real_name ?? $visit->doctor?->username,
                'department_name' => $visit->department?->name,
                'diagnosis' => $visit->diagnosis ?: $visit->complaint,
                'visit_time' => $visit->visit_time,
            ] : null,
            'fee_groups' => $groups,
            'category_summary' => $categorySummary,
            'fee_policy' => app(\App\Services\FeePolicyService::class)->settings((int) $patient->clinic_id),
            'total_amount' => $feeItems->sum('actual_amount'),
            'unpaid_amount' => $feeItems->whereIn('status', [FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS])->sum('actual_amount'),
            'settlements' => $settlements,
        ]);
    }

    /**
     * 获取患者收费历史（所有历史记录，不限日期）
     */
    public function getPatientFeeHistory(Request $request, int $patientId): JsonResponse
    {
        app(\App\Services\FeePolicyService::class)->closeExpired((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId);
        $user = $request->user('sanctum');

        $patient = PatientInfo::find($patientId);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该患者费用', [], 403);
        }

        $feeQuery = FeeItem::where('patient_id', $patientId)
            ->with(['visit'])
            ->orderBy('created_at', 'desc');

        if (!$user->isSuperAdmin()) {
            $feeQuery->where('clinic_id', $user->clinic_id);
        }

        $feeItems = $feeQuery->get();

        $statusTextMap = [
            1 => '待付款',
            2 => '已付款',
            3 => '欠费',
            4 => '已退费',
            5 => '已关闭',
        ];

        $list = [];
        foreach ($feeItems as $fee) {
            $detailItems = $this->getRelateDetailItems($fee);

            // 查找对应的结算记录
            $settlement = null;
            if ($fee->status === 2) {
                $settlementRecord = SettlementRecord::where('patient_id', $patientId)
                    ->when($fee->settlement_id, fn ($query) => $query->whereKey($fee->settlement_id), fn ($query) => $query->whereDate('pay_time', $fee->paid_at ?? $fee->updated_at))
                    ->with(['operator'])
                    ->first();
                if ($settlementRecord) {
                    $settlement = [
                        'pay_type' => $settlementRecord->pay_type,
                        'pay_time' => $settlementRecord->pay_time,
                        'operator' => $settlementRecord->operator->real_name ?? $settlementRecord->operator->username ?? '未知',
                    ];
                }
            }

            $list[] = [
                'id' => $fee->id,
                'type' => $fee->type,
                'visit_id' => $fee->visit_id,
                'amount' => $fee->amount,
                'discount' => $fee->discount,
                'actual_amount' => $fee->settled_amount ?? $fee->actual_amount,
                'status' => $fee->status,
                'status_text' => $statusTextMap[$fee->status] ?? '未知',
                'created_at' => $fee->created_at,
                'detail_items' => $detailItems,
                'settlement' => $settlement,
            ];
        }

        return $this->success('获取患者收费历史成功', [
            'list' => $list,
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
            ],
        ]);
    }

    /**
     * 获取费用记录详情
     */
    public function getFeeItemDetail(Request $request, $id): JsonResponse
    {
        app(\App\Services\FeePolicyService::class)->closeExpired((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId);
        $user = $request->user('sanctum');

        if (!is_numeric($id)) {
            return $this->error('无效的费用ID', [], 400);
        }

        $feeItem = FeeItem::with(['patient', 'visit', 'clinic'])->find((int) $id);
        if (!$feeItem) {
            return $this->error('费用记录不存在', [], 404);
        }
        if (!$user->isSuperAdmin() && $feeItem->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该费用记录', [], 403);
        }

        $result = $feeItem->toArray();
        $result['detail_items'] = $this->getRelateDetailItems($feeItem);
        return $this->success('费用记录详情获取成功', $result);
    }

    /**
     * 根据费用类型获取关联的明细项
     */
    private function getRelateDetailItems(FeeItem $feeItem): array
    {
        if ($feeItem->service_item_id) {
            $service = ClinicServiceItem::withTrashed()->where('clinic_id', $feeItem->clinic_id)
                ->find($feeItem->service_item_id);
            if ($service) {
                return [[
                    'line_id' => $feeItem->id, 'kind' => 'fee',
                    'category' => $service->type ?: $feeItem->type,
                    'name' => $service->name,
                    'detail' => $service->category ?: '',
                    'remark' => $feeItem->discount_reason ?: ($service->type ?: '诊疗服务'),
                    'quantity' => 1,
                    'unit' => '次',
                    'unit_price' => $feeItem->amount,
                    'amount' => $feeItem->actual_amount,
                ]];
            }
        }
        $visitId = $feeItem->visit_id;
        $type = $feeItem->type;

        switch ($type) {
            case '挂号费':
                $register = RegisterRecord::find($feeItem->relate_id);
                if (!$register) {
                    return [];
                }
                $register->load(['department', 'doctor']);
                $doctorName = $register->doctor?->real_name ?? $register->doctor?->username ?? '全科医生';
                $deptName = $register->department?->name ?? '门诊';
                return [[
                    'category' => '挂号费',
                    'name' => ($register->type ?: '普通') . '挂号',
                    'detail' => $deptName . ' · ' . $doctorName,
                    'remark' => $deptName . ' · ' . $doctorName,
                    'quantity' => 1,
                    'unit' => '次',
                    'unit_price' => $register->fee ?: $feeItem->amount,
                    'amount' => $feeItem->actual_amount,
                ]];

            case '药品费':
                $prescriptions = PrescriptionOrder::where('visit_id', $visitId)
                    ->with(['drugItems.drug'])
                    ->get();
                $items = [];
                foreach ($prescriptions as $prescription) {
                    foreach ($prescription->drugItems as $drugItem) {
                        $cleanDosage = $drugItem->dosage !== null
                            ? rtrim(rtrim((string) $drugItem->dosage, '0'), '.')
                            : '';
                        $regimenParts = array_filter([
                            $drugItem->usage,
                            $cleanDosage !== '' ? ($cleanDosage . ($drugItem->dosage_unit ?: '')) : null,
                            $drugItem->frequency,
                            $drugItem->course ? ($drugItem->course . '天') : null,
                        ]);
                        $items[] = [
                            'line_id' => $drugItem->id, 'kind' => 'drug_item',
                            'category' => '药品费',
                            'name' => $drugItem->drug->name ?? '未知药品',
                            'detail' => $drugItem->spec,
                            'remark' => implode(' · ', $regimenParts) ?: ($drugItem->remark ?: '处方药品'),
                            'quantity' => $drugItem->quantity,
                            'unit' => $drugItem->unit,
                            'unit_price' => $drugItem->unit_price,
                            'amount' => $drugItem->amount,
                        ];
                    }
                }
                return $items;

            case '检查费':
                $examinations = ExaminationOrder::where('visit_id', $visitId)->get();
                $items = [];
                foreach ($examinations as $exam) {
                    $items[] = [
                        'line_id' => $exam->id, 'kind' => 'examination',
                        'category' => '检查费',
                        'name' => $this->formatExaminationDisplayName($exam),
                        'detail' => $exam->part ?: '',
                        'remark' => $exam->requirement ?: '门诊检验检查',
                        'quantity' => 1,
                        'unit' => '项',
                        'unit_price' => $exam->fee,
                        'amount' => $exam->fee,
                    ];
                }
                return $items;

            default:
                return [[
                    'category' => $type,
                    'name' => $type,
                    'detail' => '',
                    'remark' => $feeItem->discount_reason ?: '门诊费用',
                    'quantity' => 1,
                    'unit' => '项',
                    'unit_price' => $feeItem->amount,
                    'amount' => $feeItem->actual_amount,
                ]];
        }
    }

    private function formatExaminationDisplayName(ExaminationOrder $exam): string
    {
        $categories = ['检验', '检查', '影像'];
        $type = trim((string) $exam->type);
        $part = $exam->part === null ? '' : trim((string) $exam->part);
        $feeText = $exam->fee !== null ? number_format((float) $exam->fee, 2, '.', '') : '';

        if ($type === '') {
            if ($part !== '') {
                return $feeText !== '' ? ($part . '（¥' . $feeText . '）') : $part;
            }
            return $feeText !== '' ? ('检查项目（¥' . $feeText . '）') : '检查项目';
        }

        if (in_array($type, $categories, true)) {
            if ($part !== '' && !in_array($part, $categories, true)) {
                return $part . '（' . $type . '）';
            }

            $query = ExaminationItem::query()
                ->where('status', 1)
                ->where('type', $type);

            $query->where(function ($q) use ($exam) {
                $q->whereNull('clinic_id')
                    ->orWhere('clinic_id', $exam->clinic_id);
            });

            if ($exam->fee !== null) {
                $query->where('price', $exam->fee);
            }

            $matched = $query->limit(2)->get();
            if ($matched->count() === 1) {
                return $matched->first()->name . '（' . $type . '）';
            }

            return $feeText !== '' ? ($type . '（¥' . $feeText . '）') : $type;
        }

        return $type . ($part !== '' ? '（' . $part . '）' : '');
    }

    /**
     * 标记费用为已付款
     */
    public function markPaid(Request $request, int $id): JsonResponse
    {
        $fee = FeeItem::findOrFail($id);
        $policy = app(\App\Services\FeePolicyService::class);
        $policy->settle($request->user(), ['patient_id' => $fee->patient_id, 'fee_item_ids' => [$fee->id]]);
        return $this->success('收费成功', $fee->fresh()->toArray());
    }

    /**
     * 标记费用为欠费
     */
    public function markArrears(Request $request, int $id): JsonResponse
    {
        $fee = FeeItem::findOrFail($id);
        app(\App\Services\FeePolicyService::class)->arrears($fee);
        return $this->success('标记欠费成功', $fee->fresh()->toArray());
    }

    /**
     * 退费
     */
    public function refund(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:200']);
        $fee = FeeItem::findOrFail($id);
        $result = app(\App\Services\FeePolicyService::class)->refund($fee, $request->user(), $data['reason'] ?? '');
        return $this->success('退费成功', $result->toArray());
    }
}
