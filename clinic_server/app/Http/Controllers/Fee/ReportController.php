<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Drug\DrugInfo;
use App\Models\Patient\PrescriptionDrugItem;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\DiagnosisOrder;
use App\Models\Fee\SettlementRecord;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\ClinicDepartment;
use App\Models\System\User;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Fee\FeeItem;
use App\Http\Requests\GetDrugSalesReportRequest;
use App\Http\Requests\GetPatientGrowthReportRequest;
use App\Http\Requests\GetPatientDiseaseDistributionReportRequest;
use App\Http\Requests\GetRevenueReportRequest;
use App\Http\Requests\GetClinicComparisonReportRequest;
use App\Http\Requests\GetDoctorVisitReportRequest;
use App\Http\Requests\GetDepartmentVisitReportRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;


class ReportController extends Controller
{
    /**
     * 药品销售报表
     * @param GetDrugSalesReportRequest $request
     * @return JsonResponse
     */
    public function getDrugSalesReport(GetDrugSalesReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 构建查询条件
        $query = PrescriptionDrugItem::query()
            ->selectRaw('drug_id, SUM(quantity) as total_sales, SUM(amount) as total_revenue')
            ->with('drug')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('drug_id');

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 获取药品销售数据
        $salesData = $query->get();

        // 计算库存周转率（假设周转率=销售数量/平均库存）
        $salesData->transform(function ($item) {
            $drug = $item->drug;
            $avgStock = ($drug?->stock ?? 0) / 2; // 简化计算，实际应使用更复杂的平均库存计算
            $item->stock_turnover_rate = $avgStock > 0 ? round($item->total_sales / $avgStock, 2) : 0;
            return $item;
        });

        // 识别热销/滞销药品（按销售额排序）
        $sortedBySales = $salesData->sortByDesc('total_revenue')->values();
        $hotSales = $sortedBySales->take(10); // 前10名热销药品
        $slowSales = $sortedBySales->slice(-10); // 最后10名滞销药品

        // 构建前端需要的排行数据
        $ranking = $sortedBySales->take(10)->map(function ($item) {
            return [
                'name' => $item->drug?->name ?? '未知药品',
                'spec' => $item->drug?->spec ?? '',
                'unit' => $item->drug?->unit ?? '件',
                'sales' => round((float) $item->total_revenue, 2),
                'quantity' => round((float) $item->total_sales, 2),
            ];
        })->values();

        return $this->success('药品销售报表获取成功', [
            'total_drugs' => $salesData->count(),
            'total_sales' => round($salesData->sum('total_revenue'), 2),
            'total_quantity' => $salesData->sum('total_sales'),
            'total_revenue' => round($salesData->sum('total_revenue'), 2),
            'ranking' => $ranking->toArray(),
            'sales_list' => $salesData->toArray(),
            'hot_sales' => $hotSales->toArray(),
            'slow_sales' => $slowSales->toArray(),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
        ]);
    }

    /**
     * 药品库存预警报表
     * @param Request $request
     * @return JsonResponse
     */
    public function getDrugStockAlertReport(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询条件
        $query = DrugInfo::query()->where('status', 1);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 库存低于阈值的药品
        $lowStockDrugs = $query->clone()
            ->whereColumn('stock', '<', 'warning_stock')
            ->orderBy('stock', 'asc')
            ->get();

        // 即将过期的药品（30天内过期）
        $expiringDrugs = $query->clone()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', Carbon::now()->addDays(30))
            ->orderBy('expiry_date', 'asc')
            ->get();

        return $this->success('药品库存预警报表获取成功', [
            'low_stock_drugs' => $lowStockDrugs->toArray(),
            'expiring_drugs' => $expiringDrugs->toArray(),
            'low_stock_count' => $lowStockDrugs->count(),
            'expiring_count' => $expiringDrugs->count(),
        ]);
    }

    /**
     * 患者增长报表
     * @param GetPatientGrowthReportRequest $request
     * @return JsonResponse
     */

    public function getPatientGrowthReport(GetPatientGrowthReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 构建患者查询条件
        $patientQuery = PatientInfo::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $patientQuery->where('clinic_id', $user->clinic_id);
        }

        // 构建就诊记录查询条件
        $visitQuery = PatientVisitRecord::query()
            ->whereBetween('visit_time', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $visitQuery->where('clinic_id', $user->clinic_id);
        }

        // 按日或月分组统计新增患者数量
        if ($validated['type'] === 'daily') {
            $dateFormat = '%Y-%m-%d';
        } else {
            $dateFormat = '%Y-%m';
        }

        // 先用 clone 获取总数，避免 groupBy 污染查询
        $totalPatients = (clone $patientQuery)->count();
        $totalVisits = (clone $visitQuery)->count();

        // 统计新增患者趋势
        $trend = (clone $patientQuery)
            ->selectRaw("DATE_FORMAT(created_at, '{$dateFormat}') as date, COUNT(*) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // 统计本月新增患者
        $monthlyBase = PatientInfo::query()
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month);
        if (!$user->isSuperAdmin()) {
            $monthlyBase->where('clinic_id', $user->clinic_id);
        }
        $monthlyNew = $monthlyBase->count();

        // 统计复诊率（周期内就诊患者中，有多次就诊记录的比例）
        $uniqueVisitPatients = (clone $visitQuery)->distinct('patient_id')->count('patient_id');
        $returningPatients = (clone $visitQuery)->select('patient_id')
            ->groupBy('patient_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        $returnRate = $uniqueVisitPatients > 0
            ? round(($returningPatients / $uniqueVisitPatients) * 100, 1)
            : 0;

        return $this->success('患者增长报表获取成功', [
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_patients' => $totalPatients,
            'monthly_new' => $monthlyNew,
            'total_visits' => $totalVisits,
            'returning_patients' => $returningPatients,
            'return_rate' => $returnRate,
            'trend' => $trend->toArray(),
        ]);
    }


    /**
     * 患者疾病分布报表
     * @param GetPatientDiseaseDistributionReportRequest $request
     * @return JsonResponse
     */
    public function getPatientDiseaseDistributionReport(GetPatientDiseaseDistributionReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 构建诊断查询条件
        $diagnosisQuery = DiagnosisOrder::query()
            ->selectRaw('diagnosis_name as diagnosis, COUNT(*) as count')
            ->with('visit.patient')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('diagnosis_name');

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $diagnosisQuery->where('clinic_id', $user->clinic_id);
        }

        // 获取疾病类型分布
        $diseaseDistribution = $diagnosisQuery->get();

        // 按年龄段分布统计
        $ageGroups = [
            '0-18' => 0,
            '19-35' => 0,
            '36-55' => 0,
            '56-75' => 0,
            '76+' => 0
        ];

        // 获取患者年龄段分布
        $visitIds = DiagnosisOrder::query()
            ->whereBetween('created_at', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $visitIds->where('clinic_id', $user->clinic_id);
        }

        $visitIds = $visitIds->pluck('visit_id');

        $patients = PatientVisitRecord::whereIn('id', $visitIds)
            ->with('patient')
            ->get();

        // 统计年龄段分布
        $patients->each(function ($visit) use (&$ageGroups) {
            $age = $visit->patient->age;
            if ($age <= 18) {
                $ageGroups['0-18']++;
            } elseif ($age <= 35) {
                $ageGroups['19-35']++;
            } elseif ($age <= 55) {
                $ageGroups['36-55']++;
            } elseif ($age <= 75) {
                $ageGroups['56-75']++;
            } else {
                $ageGroups['76+']++;
            }
        });

        return $this->success('患者疾病分布报表获取成功', [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'disease_distribution' => $diseaseDistribution->toArray(),
            'age_distribution' => $ageGroups,
            'total_patients' => $patients->count(),
        ]);
    }

    /**
     * 日/月/年营收报表
     * @param GetRevenueReportRequest $request
     * @return JsonResponse
     */
    public function getRevenueReport(GetRevenueReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 设置默认值（规范到当日 00:00:00 ~ 23:59:59，避免截断结束日当天记录）
        $type = $validated['type'] ?? 'monthly'; // 默认按月统计
        $startDate = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();
        $endDate = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->endOfDay()
            : Carbon::now()->endOfDay();

        // 按时间类型设置分组格式
        switch ($type) {
            case 'daily':
                $dateFormat = '%Y-%m-%d';
                break;
            case 'monthly':
                $dateFormat = '%Y-%m';
                break;
            case 'yearly':
                $dateFormat = '%Y';
                break;
            default:
                $dateFormat = '%Y-%m-%d';
        }

        // 构建有效结算记录查询条件
        $settlementQuery = SettlementRecord::query()
            ->where('status', 1)
            ->whereBetween('pay_time', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $settlementQuery->where('clinic_id', $user->clinic_id);
        }

        // 统计营收数据（按时间段）
        $revenueData = (clone $settlementQuery)
            ->selectRaw("DATE_FORMAT(pay_time, '{$dateFormat}') as period, SUM(actual_pay) as total_revenue, COUNT(*) as order_count")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // 按支付方式统计
        $payTypeData = (clone $settlementQuery)
            ->selectRaw("pay_type, SUM(actual_pay) as amount, COUNT(*) as count")
            ->groupBy('pay_type')
            ->orderByDesc('amount')
            ->get();

        // 构建已支付费用明细查询条件（按费用类型：挂号费/药品费/诊疗费/治疗费等）
        $feeQuery = FeeItem::query()
            ->where('status', FeeItem::STATUS_PAID)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$startDate, $endDate]);

        if (!$user->isSuperAdmin()) {
            $feeQuery->where('clinic_id', $user->clinic_id);
        }

        // 按费用类型统计
        $feeTypeData = (clone $feeQuery)
            ->selectRaw("type, SUM(actual_amount) as amount")
            ->groupBy('type')
            ->get();

        // 计算当前周期总营收与核心指标
        $currentTotal = round((float) (clone $settlementQuery)->sum('actual_pay'), 2);
        $settlementCount = (clone $settlementQuery)->count();
        $avgOrderValue = $settlementCount > 0 ? round($currentTotal / $settlementCount, 2) : 0;
        $periodDays = max(1, (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1);
        $dailyAvgRevenue = round($currentTotal / $periodDays, 2);

        // 计算环比（与上一周期对比）
        $prevStartDate = $startDate->copy()->subDays($periodDays)->startOfDay();
        $prevEndDate = $startDate->copy()->subDay()->endOfDay();

        $prevQuery = SettlementRecord::query()
            ->where('status', 1)
            ->whereBetween('pay_time', [$prevStartDate, $prevEndDate]);
        if (!$user->isSuperAdmin()) {
            $prevQuery->where('clinic_id', $user->clinic_id);
        }
        $prevTotal = round((float) $prevQuery->sum('actual_pay'), 2);

        $monthOnMonth = $prevTotal > 0 ? round((($currentTotal - $prevTotal) / $prevTotal) * 100, 1) : null;

        // 计算同比（与去年同期对比）
        $lastYearStartDate = $startDate->copy()->subYear()->startOfDay();
        $lastYearEndDate = $endDate->copy()->subYear()->endOfDay();

        $lastYearQuery = SettlementRecord::query()
            ->where('status', 1)
            ->whereBetween('pay_time', [$lastYearStartDate, $lastYearEndDate]);
        if (!$user->isSuperAdmin()) {
            $lastYearQuery->where('clinic_id', $user->clinic_id);
        }
        $lastYearTotal = round((float) $lastYearQuery->sum('actual_pay'), 2);

        $yearOnYear = $lastYearTotal > 0 ? round((($currentTotal - $lastYearTotal) / $lastYearTotal) * 100, 1) : null;

        return $this->success('营收报表获取成功', [
            'type' => $type,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_revenue' => $currentTotal,
            'settlement_count' => $settlementCount,
            'avg_order_value' => $avgOrderValue,
            'daily_avg_revenue' => $dailyAvgRevenue,
            'revenue_data' => $revenueData->toArray(),
            'pay_type_data' => $payTypeData->toArray(),
            'fee_type_data' => $feeTypeData->toArray(),
            'comparison_data' => [
                'month_on_month' => $monthOnMonth,
                'year_on_year' => $yearOnYear,
                'prev_period_total' => $prevTotal,
                'last_year_total' => $lastYearTotal,
            ],
        ]);
    }

    /**
     * 诊所对比报表（仅超级管理员）
     * @param GetClinicComparisonReportRequest $request
     * @return JsonResponse
     */
    public function getClinicComparisonReport(GetClinicComparisonReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限（只有系统超级管理员可以查看诊所对比报表）
        if (!$user->isSuperAdmin()) {
            return $this->error('无权限查看诊所对比报表', [], 403);
        }

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 获取所有诊所
        $clinics = ClinicInfo::where('status', 1)->get();

        // 统计各诊所营收
        $clinicRevenue = SettlementRecord::query()
            ->whereBetween('pay_time', [$startDate, $endDate])
            ->selectRaw('clinic_id, SUM(actual_pay) as total_revenue, COUNT(*) as settlement_count')
            ->groupBy('clinic_id')
            ->get()
            ->keyBy('clinic_id');

        // 统计各诊所就诊量
        $clinicVisitCount = PatientVisitRecord::query()
            ->whereBetween('visit_time', [$startDate, $endDate])
            ->selectRaw('clinic_id, COUNT(*) as visit_count')
            ->groupBy('clinic_id')
            ->get()
            ->keyBy('clinic_id');

        // 统计各诊所新增患者数
        $clinicNewPatients = PatientInfo::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('clinic_id, COUNT(*) as new_patient_count')
            ->groupBy('clinic_id')
            ->get()
            ->keyBy('clinic_id');

        // 构建诊所对比数据
        $comparisonData = [];
        $totalRevenue = 0;
        $totalVisits = 0;

        foreach ($clinics as $clinic) {
            $revenue = $clinicRevenue->get($clinic->id)?->total_revenue ?? 0;
            $visits = $clinicVisitCount->get($clinic->id)?->visit_count ?? 0;
            $newPatients = $clinicNewPatients->get($clinic->id)?->new_patient_count ?? 0;
            $settlementCount = $clinicRevenue->get($clinic->id)?->settlement_count ?? 0;

            // 计算平均客单价
            $avgOrderValue = $settlementCount > 0 ? round($revenue / $settlementCount, 2) : 0;

            $comparisonData[] = [
                'clinic' => [
                    'id' => $clinic->id,
                    'name' => $clinic->name,
                    'address' => $clinic->address,
                ],
                'total_revenue' => $revenue,
                'visit_count' => $visits,
                'new_patient_count' => $newPatients,
                'settlement_count' => $settlementCount,
                'avg_order_value' => $avgOrderValue,
            ];

            $totalRevenue += $revenue;
            $totalVisits += $visits;
        }

        // 按营收排序
        usort($comparisonData, function ($a, $b) {
            return $b['total_revenue'] - $a['total_revenue'];
        });

        // 添加排名
        foreach ($comparisonData as $index => &$item) {
            $item['rank'] = $index + 1;
            $item['revenue_percentage'] = $totalRevenue > 0
                ? round(($item['total_revenue'] / $totalRevenue) * 100, 2)
                : 0;
        }

        return $this->success('诊所对比报表获取成功', [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_revenue' => $totalRevenue,
            'total_visits' => $totalVisits,
            'clinic_count' => count($comparisonData),
            'comparison_data' => $comparisonData,
        ]);
    }

    /**
     * 医生接诊量报表
     * @param GetDoctorVisitReportRequest $request
     * @return JsonResponse
     */
    public function getDoctorVisitReport(GetDoctorVisitReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 构建查询条件
        $visitQuery = PatientVisitRecord::query()
            ->whereBetween('visit_time', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $visitQuery->where('clinic_id', $user->clinic_id);
        }

        // 统计医生接诊量
        $doctorVisitData = (clone $visitQuery)
            ->selectRaw('doctor_id, COUNT(*) as visit_count')
            ->groupBy('doctor_id')
            ->orderByDesc('visit_count')
            ->get();

        // 获取医生信息和诊断类型分布
        $doctorData = [];
        foreach ($doctorVisitData as $item) {
            $doctor = User::with('role')->find($item->doctor_id);
            if (!$doctor) continue;

            // 统计医生诊断类型分布（前10名）
            $diagnosisDistribution = DiagnosisOrder::query()
                ->where('doctor_id', $item->doctor_id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('diagnosis_name as diagnosis, COUNT(*) as count')
                ->groupBy('diagnosis_name')
                ->orderByDesc('count')
                ->limit(10)
                ->get();

            // 统计医生开具处方数量
            $prescriptionCount = PrescriptionOrder::query()
                ->where('doctor_id', $item->doctor_id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            // 统计处方通过率
            $prescriptionPassCount = PrescriptionOrder::query()
                ->where('doctor_id', $item->doctor_id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->where('status', 2) // 审核通过
                ->count();

            $prescriptionPassRate = $prescriptionCount > 0
                ? round(($prescriptionPassCount / $prescriptionCount) * 100, 2)
                : 0;

            $doctorData[] = [
                'doctor' => [
                    'id' => $doctor->id,
                    'username' => $doctor->username,
                    'real_name' => $doctor->real_name,
                    'role' => $doctor->role?->name,
                ],
                'visit_count' => $item->visit_count,
                'prescription_count' => $prescriptionCount,
                'prescription_pass_rate' => $prescriptionPassRate,
                'diagnosis_distribution' => $diagnosisDistribution->toArray(),
            ];
        }

        // 构建前端需要的排行数据
        $totalVisits = $doctorVisitData->sum('visit_count');
        $doctorCount = count($doctorData);
        $avgVisits = $doctorCount > 0 ? round($totalVisits / $doctorCount, 1) : 0;

        $ranking = collect($doctorData)->map(function ($item) {
            return [
                'name' => $item['doctor']['real_name'] ?? $item['doctor']['username'],
                'visits' => $item['visit_count'],
            ];
        })->sortByDesc('visits')->values()->take(10);

        return $this->success('医生接诊量报表获取成功', [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_visits' => $totalVisits,
            'avg_visits' => $avgVisits,
            'doctor_count' => $doctorCount,
            'ranking' => $ranking->toArray(),
            'doctor_data' => $doctorData,
        ]);
    }

    /**
     * 科室就诊量报表
     * @param GetDepartmentVisitReportRequest $request
     * @return JsonResponse
     */
    public function getDepartmentVisitReport(GetDepartmentVisitReportRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();

        // 按时间类型设置分组格式
        $dateFormat = $validated['type'] === 'daily' ? '%Y-%m-%d' : '%Y-%m';

        // 构建查询条件
        $visitQuery = PatientVisitRecord::query()
            ->whereBetween('visit_time', [$startDate, $endDate]);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $visitQuery->where('clinic_id', $user->clinic_id);
        }

        // 统计科室就诊量（按时间段）
        $departmentVisitData = (clone $visitQuery)
            ->selectRaw("dept_id, DATE_FORMAT(visit_time, '{$dateFormat}') as period, COUNT(*) as visit_count")
            ->groupBy('dept_id', 'period')
            ->orderBy('dept_id')
            ->orderBy('period')
            ->get();

        // 统计科室总就诊量
        $departmentTotalData = (clone $visitQuery)
            ->selectRaw("dept_id, COUNT(*) as total_count")
            ->groupBy('dept_id')
            ->get();

        // 获取科室信息和疾病类型分布
        $departmentData = [];
        foreach ($departmentTotalData as $item) {
            $department = ClinicDepartment::find($item->dept_id);
            if (!$department) continue;

            // 统计该科室的疾病类型分布
            $diseaseDistribution = DiagnosisOrder::query()
                ->whereHas('visit', function ($q) use ($item, $startDate, $endDate) {
                    $q->where('dept_id', $item->dept_id)
                        ->whereBetween('visit_time', [$startDate, $endDate]);
                })
                ->selectRaw('diagnosis_name as diagnosis, COUNT(*) as count')
                ->groupBy('diagnosis_name')
                ->orderByDesc('count')
                ->limit(10)
                ->get();

            // 获取该科室按时间段的就诊数据
            $periodData = $departmentVisitData->where('dept_id', $item->dept_id)->values();

            $departmentData[] = [
                'department' => $department->toArray(),
                'total_count' => $item->total_count,
                'period_data' => $periodData->toArray(),
                'disease_distribution' => $diseaseDistribution->toArray(),
            ];
        }

        // 按总就诊量排序
        usort($departmentData, function ($a, $b) {
            return $b['total_count'] - $a['total_count'];
        });

        return $this->success('科室就诊量报表获取成功', [
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'department_data' => $departmentData,
            'total_visits' => $departmentTotalData->sum('total_count'),
        ]);
    }

    /**
     * 近期疾病排名
     * @param Request $request
     * @return JsonResponse
     */
    public function getDiseaseRanking(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取时间周期参数
        $period = $request->input('period', 'month'); // week, month, year

        // 根据周期设置时间范围
        switch ($period) {
            case 'week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                $prevStartDate = Carbon::now()->subWeek()->startOfWeek();
                $prevEndDate = Carbon::now()->subWeek()->endOfWeek();
                break;
            case 'year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                $prevStartDate = Carbon::now()->subYear()->startOfYear();
                $prevEndDate = Carbon::now()->subYear()->endOfYear();
                break;
            case 'month':
            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $prevStartDate = Carbon::now()->subMonth()->startOfMonth();
                $prevEndDate = Carbon::now()->subMonth()->endOfMonth();
                break;
        }

        // 构建诊断查询条件
        $diagnosisQuery = DiagnosisOrder::query()
            ->selectRaw('diagnosis_name as disease_name, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('diagnosis_name')
            ->where('diagnosis_name', '!=', '');

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $diagnosisQuery->where('clinic_id', $user->clinic_id);
        }

        // 获取疾病排名（前10名）
        $diseaseRanking = $diagnosisQuery
            ->groupBy('diagnosis_name')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        // 计算当前周期总诊断数
        $currentTotal = $diseaseRanking->sum('count');

        // 计算上一周期总诊断数（用于计算增长率）
        $prevQuery = DiagnosisOrder::query()
            ->whereBetween('created_at', [$prevStartDate, $prevEndDate])
            ->whereNotNull('diagnosis_name')
            ->where('diagnosis_name', '!=', '');

        if (!$user->isSuperAdmin()) {
            $prevQuery->where('clinic_id', $user->clinic_id);
        }

        $prevTotal = $prevQuery->count();

        // 计算增长率
        $growthRate = $prevTotal > 0
            ? round((($currentTotal - $prevTotal) / $prevTotal) * 100, 2)
            : 0;

        return $this->success('近期疾病排名获取成功', [
            'period' => $period,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'list' => $diseaseRanking->toArray(),
            'total_count' => $currentTotal,
            'growth_rate' => $growthRate,
        ]);
    }
}
