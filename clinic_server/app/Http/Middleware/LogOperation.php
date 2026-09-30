<?php

namespace App\Http\Middleware;

use App\Helpers\LogHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogOperation
{
    /**
     * 记录API操作日志
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 执行请求
        $response = $next($request);

        // 只记录已认证的API请求
        if ($request->is('api/*') && $request->user('sanctum')) {
            // 构建操作描述
            $method = $request->method();
            $route = $request->path();
            $description = "{$method} {$route}";

            // 从请求参数中获取权限编码（如果有）
            $permCode = $request->header('X-Permission-Code') ?? 'GENERAL_OPERATION';

            // 记录操作日志
            LogHelper::logOperation($request, strtolower($method), $description, $permCode);
        }

        return $response;
    }
}
