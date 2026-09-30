<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Services\Workspace\OrganizationDashboardService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;

class OrganizationDashboardController extends Controller
{
    public function __invoke(OrganizationDashboardService $dashboard): JsonResponse
    {
        $context = app(WorkspaceContext::class);

        return $this->success('获取总部汇总成功', $dashboard->summary($context->organizationId));
    }
}
