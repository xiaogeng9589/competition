<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['nullable', 'in:7d,30d,year'],
        ]);

        $context = app(WorkspaceContext::class);
        abort_unless(
            in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true)
            && $context->hasAnyPermission(['REPORT_REVENUE']),
            403,
            '当前岗位无经营概览权限'
        );
        $data = $this->dashboardService->overview(
            $request->user('sanctum'),
            $context->clinicId,
            $validated['range'] ?? '7d'
        );

        return $this->success('工作台数据获取成功', $data);
    }

    public function sidebarBadges(Request $request): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        $data = $this->dashboardService->sidebarBadges(
            $request->user('sanctum'),
            $context->clinicId
        );

        $permissions = [
            'register' => 'REGISTER_LIST',
            'outpatient' => 'OUTPATIENT',
            'inventory' => 'INVENTORY_OVERVIEW',
            'pharmacy' => 'DRUG_MANAGE',
            'execution' => 'EXECUTION_VIEW',
            'finance' => 'FEE_LIST',
        ];
        foreach ($permissions as $key => $permission) {
            if (! $context->hasAnyPermission([$permission])) {
                $data['counts'][$key] = 0;
            }
        }
        // 挂号包含未来预约，与今日候诊重叠，不计入总数。
        $data['total'] = array_sum($data['counts']) - $data['counts']['register'];

        return $this->success('侧边栏角标数据获取成功', $data);
    }
}
