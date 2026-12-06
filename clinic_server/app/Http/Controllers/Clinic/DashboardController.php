<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $clinicId = $this->resolveClinicId($context);
        $data = $this->dashboardService->overview(
            $request->user('sanctum'),
            $clinicId,
            $validated['range'] ?? '7d'
        );

        return $this->success('工作台数据获取成功', $data);
    }

    public function sidebarBadges(Request $request): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        $clinicId = $this->resolveClinicId($context);
        $data = $this->dashboardService->sidebarBadges(
            $request->user('sanctum'),
            $clinicId
        );

        return $this->success('侧边栏角标数据获取成功', $data);
    }

    private function resolveClinicId(WorkspaceContext $context): int
    {
        if ($context->isClinic() && $context->clinicId) {
            return (int) $context->clinicId;
        }

        $clinicId = DB::table('clinic_infos')
            ->where('organization_id', $context->organizationId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->value('id');

        abort_unless($clinicId, 422, '当前工作空间下暂无可用诊所');

        return (int) $clinicId;
    }
}
