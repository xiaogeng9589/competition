<?php

namespace App\Http\Middleware;

use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireWorkspaceType
{
    public function __construct(private readonly WorkspaceService $workspaces) {}

    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $context = $request->attributes->get('workspace_context');
        if (! $context instanceof WorkspaceContext && $request->user('sanctum')) {
            $context = $this->workspaces->resolveRequest($request->user('sanctum'), $request);
            app()->instance(WorkspaceContext::class, $context);
            $request->attributes->set('workspace_context', $context);
            $request->attributes->set('current_workspace_type', $context->type);
            $request->attributes->set('current_workspace_id', $context->id);
            $request->attributes->set('current_organization_id', $context->organizationId);
            $request->attributes->set('current_clinic_id', $context->clinicId);
        }

        if (! $context instanceof WorkspaceContext || ! in_array($context->type, $types, true)) {
            return response()->json([
                'code' => 40311,
                'msg' => '当前工作空间无权访问该接口',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
