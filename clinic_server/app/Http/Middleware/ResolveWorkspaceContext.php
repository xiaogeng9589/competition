<?php

namespace App\Http\Middleware;

use App\Exceptions\WorkspaceAccessException;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspaceContext
{
    public function __construct(private readonly WorkspaceService $workspaces) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        if (! $user) {
            return $next($request);
        }

        try {
            $context = $this->workspaces->resolveRequest($user, $request);

            app()->instance(WorkspaceContext::class, $context);
            // Compatibility bridge for legacy clinic-only services.
            $user->setAttribute('clinic_id', $context->clinicId);
            $user->syncOriginalAttribute('clinic_id', $context->clinicId);
            $request->attributes->set('workspace_context', $context);
            $request->attributes->set('current_workspace_type', $context->type);
            $request->attributes->set('current_workspace_id', $context->id);
            $request->attributes->set('current_organization_id', $context->organizationId);
            $request->attributes->set('current_clinic_id', $context->clinicId);

            return $next($request);
        } catch (WorkspaceAccessException $exception) {
            return response()->json([
                'code' => $exception->errorCode,
                'msg' => $exception->getMessage(),
                'data' => null,
            ], $exception->httpStatus);
        }
    }
}
