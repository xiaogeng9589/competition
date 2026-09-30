<?php

namespace App\Http\Middleware;

use App\Services\Workspace\EditionEntitlementService;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceWorkspaceWriteAccess
{
    public function __construct(
        private readonly EditionEntitlementService $entitlements,
        private readonly WorkspaceService $workspaces,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (
            in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || $request->is(
                'api/organization/commercial/*',
                'api/user/logout',
                'api/user/change-password',
                'api/user/profile',
            )
        ) {
            return $next($request);
        }

        $context = $request->attributes->get('workspace_context');
        if (! $context instanceof WorkspaceContext && $request->user('sanctum')) {
            $context = $this->workspaces->resolveRequest($request->user('sanctum'), $request);
            app()->instance(WorkspaceContext::class, $context);
            $request->attributes->set('workspace_context', $context);
        }
        if (! $context instanceof WorkspaceContext || ! $context->organizationId) {
            return $next($request);
        }

        $clinicId = $context->clinicId ?: (int) $request->input('clinic_id', 0);
        if ($clinicId > 0) {
            $this->entitlements->assertClinicWritable($context->organizationId, $clinicId);
        }

        return $next($request);
    }
}
