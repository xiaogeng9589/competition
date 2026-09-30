<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPlatformDataAccess
{
    /**
     * SUPER 只能访问平台域和自身账号接口，任何诊所业务接口都在控制器执行前拒绝。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        if (! $user?->isSuperAdmin()) {
            return $next($request);
        }

        if ($request->is(
            'api/platform/*',
            'api/auth/workspaces',
            'api/user/info',
            'api/user/profile',
            'api/user/change-password',
            'api/user/logout',
        )) {
            return $next($request);
        }

        return response()->json([
            'code' => 40321,
            'msg' => '平台账号禁止访问客户业务数据',
            'data' => null,
        ], 403);
    }
}
