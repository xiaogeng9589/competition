<?php

namespace App\Http\Middleware;

use App\Support\Workspace\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permCodes): Response
    {
        $user = $request->user('sanctum');
        if (! $user) {
            return response()->json([
                'code' => 401,
                'msg' => '未登录或登录已过期',
                'data' => null,
            ], 401);
        }

        $context = $request->attributes->get('workspace_context');
        if (! $context instanceof WorkspaceContext) {
            return response()->json([
                'code' => 40311,
                'msg' => '缺少有效工作空间上下文',
                'data' => null,
            ], 403);
        }

        if (! $context->hasAnyPermission($permCodes)) {
            return response()->json([
                'code' => 40313,
                'msg' => '当前工作空间无此操作权限',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
