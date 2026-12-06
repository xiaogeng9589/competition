<?php

namespace App\Services;

use App\Models\Clinic\ClinicInfo;
use App\Models\Fee\FeeItem;
use App\Models\Fee\RefundApply;
use App\Models\Fee\SettlementRecord;
use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Patient\RegisterRecord;
use App\Services\Inventory\InventoryQueryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    public function __construct(
        private readonly InventoryQueryService $inventoryQueryService
    ) {}

    public function overview(object $user, int $clinicId, string $range = '7d'): array
    {
        $range = in_array($range, ['7d', '30d', 'year'], true) ? $range : '7d';
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $yesterdayStart = now()->copy()->subDay()->startOfDay();
        $yesterdayEnd = now()->copy()->subDay()->endOfDay();
        $todayStr = today()->toDateString();
        $yesterdayStr = today()->copy()->subDay()->toDateString();

        $clinic = ClinicInfo::query()->find($clinicId);

        // 1. 今日挂号与就诊 KPI
        $todayRegisterRows = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', $todayStr)
            ->where('status', '!=', 4)
            ->get(['id', 'status']);

        $todayRegisters = $todayRegisterRows->count();
        $todayWaiting = $todayRegisterRows->whereIn('status', [1, 5])->count();
        $todayVisited = $todayRegisterRows->whereIn('status', [2, 3])->count();

        $yesterdayRegisters = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', $yesterdayStr)
            ->where('status', '!=', 4)
            ->count();

        // 2. 今日实收营收与待收费单
        $todayRevenue = round((float) SettlementRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->whereBetween('pay_time', [$todayStart, $todayEnd])
            ->sum('actual_pay'), 2);

        $yesterdayRevenue = round((float) SettlementRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->whereBetween('pay_time', [$yesterdayStart, $yesterdayEnd])
            ->sum('actual_pay'), 2);

        $unpaidFeeCount = FeeItem::query()
            ->where('clinic_id', $clinicId)
            ->where('status', FeeItem::STATUS_UNPAID)
            ->where(function ($q) {
                $q->whereNull('is_held')->orWhere('is_held', false);
            })
            ->count();

        // 3. 药房待审方/发药 & 执行待办
        $pendingPharmacyCount = PrescriptionOrder::query()
            ->where('clinic_id', $clinicId)
            ->whereIn('status', [
                PrescriptionOrder::STATUS_PENDING,
                PrescriptionOrder::STATUS_AUDITED,
                PrescriptionOrder::STATUS_DISPENSING,
                PrescriptionOrder::STATUS_READY,
            ])
            ->count();

        $pendingExecutionCount = ExecutionOrder::query()
            ->where('clinic_id', $clinicId)
            ->whereNull('completed_at')
            ->count();

        // 4. 库存与效期预警（直接复用库存查询服务，确保与库存设置阈值口径一致）
        $lowStockCount = 0;
        $expiryAlertCount = 0;
        try {
            $inventoryDashboard = $this->inventoryQueryService->dashboard($user);
            $lowStockCount = (int) ($inventoryDashboard['metrics']['low_stock_count'] ?? 0);
            $expiryAlertCount = (int) ($inventoryDashboard['metrics']['expiry_alert_count'] ?? 0);
        } catch (\Throwable) {
            // 库存未初始化时兜底为 0
        }

        // 5. 接诊量柱状图（近 7 天）+ 患者概览指标
        $visitChart = $this->buildVisitChart($clinicId);

        // 6. 营收趋势折线图（7d / 30d / year）
        $revenueChart = $this->buildRevenueChart($clinicId, $range);

        // 7. 今日就诊队列（若今日暂无挂号则回退展示最近 6 条，保证页面始终有真实数据）
        $todayQueue = $this->buildTodayQueue($clinicId, $todayStr);

        // 8. 诊所实时动态流水
        $recentActivities = $this->buildRecentActivities($clinicId);

        // 9. 待处理事项与预警清单
        $todos = $this->buildTodos(
            $todayWaiting,
            $unpaidFeeCount,
            $pendingPharmacyCount,
            $pendingExecutionCount,
            $lowStockCount,
            $expiryAlertCount
        );

        return [
            'clinic_name' => $clinic?->name ?? '桂诊云诊所',
            'updated_at' => now()->format('H:i:s'),
            'kpis' => [
                'today_registers' => $todayRegisters,
                'today_waiting' => $todayWaiting,
                'today_visited' => $todayVisited,
                'register_change_pct' => $this->calcChangePct($todayRegisters, $yesterdayRegisters),
                'today_revenue' => $todayRevenue,
                'unpaid_fee_count' => $unpaidFeeCount,
                'revenue_change_pct' => $this->calcChangePct($todayRevenue, $yesterdayRevenue),
                'pending_pharmacy_count' => $pendingPharmacyCount,
                'pending_execution_count' => $pendingExecutionCount,
                'low_stock_count' => $lowStockCount,
                'expiry_alert_count' => $expiryAlertCount,
            ],
            'visit_chart' => $visitChart,
            'revenue_chart' => $revenueChart,
            'today_queue' => $todayQueue,
            'recent_activities' => $recentActivities,
            'todos' => $todos,
        ];
    }

    /**
     * 侧边栏各模块未处理事件角标统计（轻量化只做聚合计数）
     */
    public function sidebarBadges(object $user, int $clinicId): array
    {
        $todayStr = today()->toDateString();

        // 1. 门诊：今日待就诊与过号复呼人数；挂号：今日及未来待就诊挂号/预约数
        $todayWaiting = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', $todayStr)
            ->whereIn('status', [1, 5])
            ->count();

        $upcomingRegisterWaiting = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', '>=', $todayStr)
            ->whereIn('status', [1, 5])
            ->count();

        // 2. 患者端留言与咨询已统一收口至右上角消息抽屉，左侧「患者」栏不再单独亮待回复角标
        $patientPending = 0;

        // 3. 药房：待审方 + 待发药处方数（与药房工作台口径完全一致）
        $pharmacyPending = PrescriptionOrder::query()
            ->where('clinic_id', $clinicId)
            ->whereIn('status', [
                PrescriptionOrder::STATUS_PENDING,
                PrescriptionOrder::STATUS_AUDITED,
                PrescriptionOrder::STATUS_DISPENSING,
                PrescriptionOrder::STATUS_READY,
            ])
            ->count();

        // 4. 执行：未完成执行单数
        $executionPending = ExecutionOrder::query()
            ->where('clinic_id', $clinicId)
            ->whereNull('completed_at')
            ->count();

        // 5. 收费：待收费项目 + 待审核退费申请
        $unpaidFeeCount = FeeItem::query()
            ->where('clinic_id', $clinicId)
            ->where('status', FeeItem::STATUS_UNPAID)
            ->where(function ($q) {
                $q->whereNull('is_held')->orWhere('is_held', false);
            })
            ->count();

        $pendingRefundCount = 0;
        if (Schema::hasTable('refund_applies')) {
            $pendingRefundCount = RefundApply::query()
                ->where('clinic_id', $clinicId)
                ->where('status', 0)
                ->count();
        }
        $financePending = $unpaidFeeCount + $pendingRefundCount;

        // 6. 库存：低库存 + 近效期预警
        $inventoryAlerts = 0;
        try {
            $inventoryDashboard = $this->inventoryQueryService->dashboard($user);
            $inventoryAlerts = (int) ($inventoryDashboard['metrics']['low_stock_count'] ?? 0)
                + (int) ($inventoryDashboard['metrics']['expiry_alert_count'] ?? 0);
        } catch (\Throwable) {
            $inventoryAlerts = 0;
        }

        $total = $todayWaiting + $patientPending + $pharmacyPending + $executionPending + $financePending + $inventoryAlerts;

        return [
            'updated_at' => now()->format('H:i:s'),
            'counts' => [
                'patient' => $patientPending,
                'register' => $upcomingRegisterWaiting,
                'outpatient' => $todayWaiting,
                'inventory' => $inventoryAlerts,
                'pharmacy' => $pharmacyPending,
                'execution' => $executionPending,
                'finance' => $financePending,
            ],
            'total' => $total,
        ];
    }

    private function buildVisitChart(int $clinicId): array
    {
        $days = 7;
        $start = now()->copy()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $buckets = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->copy()->subDays($i);
            $buckets[$d->toDateString()] = [
                'label' => $d->format('m-d'),
                'count' => 0,
            ];
        }

        $visits = PatientVisitRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereBetween('visit_time', [$start, $end])
            ->get(['visit_time']);

        foreach ($visits as $v) {
            $key = Carbon::parse($v->visit_time)->toDateString();
            if (isset($buckets[$key])) {
                $buckets[$key]['count']++;
            }
        }

        $currentWeekTotal = array_sum(array_column($buckets, 'count'));
        $prevWeekStart = now()->copy()->subDays($days * 2 - 1)->startOfDay();
        $prevWeekEnd = now()->copy()->subDays($days)->endOfDay();
        $prevWeekTotal = PatientVisitRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereBetween('visit_time', [$prevWeekStart, $prevWeekEnd])
            ->count();

        $totalPatients = PatientInfo::query()->where('clinic_id', $clinicId)->count();
        $monthlyNewPatients = PatientInfo::query()
            ->where('clinic_id', $clinicId)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        // 近 90 天复诊率
        $since90 = now()->copy()->subDays(90)->startOfDay();
        $visitPatientCounts = PatientVisitRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('visit_time', '>=', $since90)
            ->selectRaw('patient_id, COUNT(*) as cnt')
            ->groupBy('patient_id')
            ->get();
        $uniquePatients = $visitPatientCounts->count();
        $returningPatients = $visitPatientCounts->where('cnt', '>', 1)->count();
        $returnRate = $uniquePatients > 0 ? round(($returningPatients / $uniquePatients) * 100, 1) : 0.0;

        // 近 30 天线上预约占比
        $since30 = now()->copy()->subDays(30)->startOfDay();
        $recentRegisters = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', '!=', 4)
            ->where('created_at', '>=', $since30)
            ->get(['register_type']);
        $totalRecentReg = $recentRegisters->count();
        $onlineReg = $recentRegisters->where('register_type', 'appointment')->count();
        $onlineRate = $totalRecentReg > 0 ? round(($onlineReg / $totalRecentReg) * 100, 1) : 0.0;

        return [
            'labels' => array_values(array_column($buckets, 'label')),
            'data' => array_values(array_column($buckets, 'count')),
            'week_change_pct' => $this->calcChangePct($currentWeekTotal, $prevWeekTotal),
            'summary' => [
                'total_patients' => $totalPatients,
                'monthly_new_patients' => $monthlyNewPatients,
                'return_rate' => $returnRate,
                'online_booking_rate' => $onlineRate,
            ],
        ];
    }

    private function buildRevenueChart(int $clinicId, string $range): array
    {
        $buckets = [];
        if ($range === 'year') {
            $start = now()->copy()->startOfYear();
            $end = now()->endOfYear();
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', now()->year, $m);
                $buckets[$key] = ['label' => "{$m}月", 'amount' => 0.0];
            }
            $prevStart = now()->copy()->subYear()->startOfYear();
            $prevEnd = now()->copy()->subYear()->endOfYear();
        } else {
            $days = $range === '30d' ? 30 : 7;
            $start = now()->copy()->subDays($days - 1)->startOfDay();
            $end = now()->endOfDay();
            for ($i = $days - 1; $i >= 0; $i--) {
                $d = now()->copy()->subDays($i);
                $buckets[$d->toDateString()] = ['label' => $d->format('m-d'), 'amount' => 0.0];
            }
            $prevStart = now()->copy()->subDays($days * 2 - 1)->startOfDay();
            $prevEnd = now()->copy()->subDays($days)->endOfDay();
        }

        $records = SettlementRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->whereBetween('pay_time', [$start, $end])
            ->get(['pay_time', 'actual_pay']);

        foreach ($records as $rec) {
            $dt = Carbon::parse($rec->pay_time);
            $key = $range === 'year' ? $dt->format('Y-m') : $dt->toDateString();
            if (isset($buckets[$key])) {
                $buckets[$key]['amount'] = round($buckets[$key]['amount'] + (float) $rec->actual_pay, 2);
            }
        }

        $totalRevenue = round(array_sum(array_column($buckets, 'amount')), 2);
        $prevRevenue = round((float) SettlementRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->whereBetween('pay_time', [$prevStart, $prevEnd])
            ->sum('actual_pay'), 2);

        return [
            'range' => $range,
            'labels' => array_values(array_column($buckets, 'label')),
            'data' => array_values(array_column($buckets, 'amount')),
            'total_revenue' => $totalRevenue,
            'change_pct' => $this->calcChangePct($totalRevenue, $prevRevenue),
        ];
    }

    private function buildTodayQueue(int $clinicId, string $todayStr): array
    {
        $statusLabels = [
            1 => '候诊中',
            2 => '就诊中',
            3 => '已完成',
            4 => '已取消',
            5 => '检查暂挂',
        ];

        $query = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', '!=', 4)
            ->with([
                'patient:id,name,gender,age,age_months,birth_date',
                'doctor:id,real_name,username',
                'department:id,name',
            ]);

        $rows = (clone $query)
            ->whereDate('visit_date', $todayStr)
            ->orderByRaw('CASE status WHEN 2 THEN 0 WHEN 1 THEN 1 WHEN 5 THEN 2 ELSE 3 END')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $isToday = true;
        if ($rows->isEmpty()) {
            $isToday = false;
            $rows = $query->orderByDesc('visit_date')->orderByDesc('id')->limit(6)->get();
        }

        return [
            'is_today' => $isToday,
            'items' => $rows->map(function (RegisterRecord $row) use ($statusLabels) {
                $patient = $row->patient;
                $age = $patient?->real_time_age ?? $patient?->age;
                $ageLabel = $age !== null && $age !== '' ? "{$age}岁" : '—';
                $status = (int) $row->status;

                return [
                    'id' => $row->id,
                    'patient_id' => $row->patient_id,
                    'queue_no' => $row->queue_no ?: ('#' . $row->id),
                    'patient_name' => $patient?->name ?? '未知患者',
                    'gender' => (int) ($patient?->gender ?? 0),
                    'age_label' => $ageLabel,
                    'doctor_name' => $row->doctor?->real_name ?: ($row->doctor?->username ?? '未分配'),
                    'dept_name' => $row->department?->name ?? '全科',
                    'register_type' => $row->register_type ?: 'onsite',
                    'status' => $status,
                    'status_label' => $statusLabels[$status] ?? '待就诊',
                    'visit_date' => $row->visit_date ? Carbon::parse($row->visit_date)->format('m-d') : '',
                    'time_label' => $row->register_time
                        ? Carbon::parse($row->register_time)->format('H:i')
                        : ($row->created_at ? Carbon::parse($row->created_at)->format('H:i') : ''),
                ];
            })->values()->all(),
        ];
    }

    private function buildRecentActivities(int $clinicId): array
    {
        $events = [];

        // 最新挂号/预约
        $registers = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', '!=', 4)
            ->with(['patient:id,name', 'doctor:id,real_name,username'])
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        foreach ($registers as $reg) {
            $ts = $reg->created_at ?? now();
            $isOnline = $reg->register_type === 'appointment';
            $events[] = [
                'id' => 'reg-' . $reg->id,
                'type' => $isOnline ? 'appointment' : 'register',
                'actor' => $reg->patient?->name ?? '患者',
                'action' => $isOnline ? '小程序预约挂号' : '完成现场挂号',
                'target' => ($reg->doctor?->real_name ?: $reg->doctor?->username ?: '接诊医生'),
                'time' => Carbon::parse($ts)->format('m-d H:i'),
                'sort_at' => Carbon::parse($ts)->timestamp,
            ];
        }

        // 最新收费结算
        $settlements = SettlementRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->with(['patient:id,name'])
            ->orderByDesc('pay_time')
            ->limit(4)
            ->get();

        foreach ($settlements as $settle) {
            $ts = $settle->pay_time ?? $settle->created_at ?? now();
            $events[] = [
                'id' => 'settle-' . $settle->id,
                'type' => 'settlement',
                'actor' => $settle->patient?->name ?? '患者',
                'action' => '完成收费结算',
                'target' => '¥' . number_format((float) $settle->actual_pay, 2),
                'time' => Carbon::parse($ts)->format('m-d H:i'),
                'sort_at' => Carbon::parse($ts)->timestamp,
            ];
        }

        // 最新处方/发药
        $prescriptions = PrescriptionOrder::query()
            ->where('clinic_id', $clinicId)
            ->where('status', '!=', PrescriptionOrder::STATUS_INVALID)
            ->with(['patient:id,name', 'doctor:id,real_name,username'])
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get();

        foreach ($prescriptions as $rx) {
            $ts = $rx->dispense_time ?? $rx->updated_at ?? now();
            $isDispensed = (int) $rx->status === PrescriptionOrder::STATUS_DISPENSED;
            $events[] = [
                'id' => 'rx-' . $rx->id,
                'type' => 'pharmacy',
                'actor' => $isDispensed ? '药房' : ($rx->doctor?->real_name ?: '医生'),
                'action' => $isDispensed ? '完成发药出库' : '开具新处方',
                'target' => ($rx->patient?->name ?? '患者') . ' · ' . ($rx->no ?? ''),
                'time' => Carbon::parse($ts)->format('m-d H:i'),
                'sort_at' => Carbon::parse($ts)->timestamp,
            ];
        }

        usort($events, fn (array $a, array $b) => $b['sort_at'] <=> $a['sort_at']);

        return array_slice($events, 0, 7);
    }

    private function buildTodos(
        int $todayWaiting,
        int $unpaidFeeCount,
        int $pendingPharmacyCount,
        int $pendingExecutionCount,
        int $lowStockCount,
        int $expiryAlertCount
    ): array {
        return [
            [
                'key' => 'waiting',
                'title' => '今日待接诊患者',
                'count' => $todayWaiting,
                'desc' => $todayWaiting > 0 ? "当前有 {$todayWaiting} 位患者正在候诊" : '当前无候诊积压',
                'level' => $todayWaiting > 0 ? 'primary' : 'success',
                'route' => '/outpatient/manage',
            ],
            [
                'key' => 'unpaid',
                'title' => '待结算收费项目',
                'count' => $unpaidFeeCount,
                'desc' => $unpaidFeeCount > 0 ? "有 {$unpaidFeeCount} 笔费用待前台收费结算" : '全部费用已结清',
                'level' => $unpaidFeeCount > 0 ? 'warning' : 'success',
                'route' => '/finance/fee',
            ],
            [
                'key' => 'pharmacy',
                'title' => '药房待审方 / 发药',
                'count' => $pendingPharmacyCount,
                'desc' => $pendingPharmacyCount > 0 ? "有 {$pendingPharmacyCount} 张处方待审方或发药" : '药房处方已清零',
                'level' => $pendingPharmacyCount > 0 ? 'primary' : 'success',
                'route' => '/pharmacy/workbench',
            ],
            [
                'key' => 'execution',
                'title' => '待执行治疗 / 输注',
                'count' => $pendingExecutionCount,
                'desc' => $pendingExecutionCount > 0 ? "有 {$pendingExecutionCount} 份执行单待护理执行" : '暂无待执行单据',
                'level' => $pendingExecutionCount > 0 ? 'primary' : 'success',
                'route' => '/execution/workbench',
            ],
            [
                'key' => 'inventory',
                'title' => '库存与近效期预警',
                'count' => $lowStockCount + $expiryAlertCount,
                'desc' => ($lowStockCount + $expiryAlertCount) > 0
                    ? "低库存 {$lowStockCount} 项 · 近效期 {$expiryAlertCount} 批"
                    : '库存数量与药品效期均正常',
                'level' => ($lowStockCount + $expiryAlertCount) > 0 ? 'danger' : 'success',
                'route' => '/inventory/workbench',
            ],
        ];
    }

    private function calcChangePct(float|int $current, float|int $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
