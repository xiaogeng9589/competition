<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        channels: __DIR__.'/../routes/channels.php',
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\CustomCors::class);
        $middleware->append(\App\Http\Middleware\ResolveWorkspaceContext::class);
        $middleware->append(\App\Http\Middleware\RestrictPlatformDataAccess::class);
        $middleware->append(\App\Http\Middleware\EnforceWorkspaceWriteAccess::class);
        $middleware->append(\App\Http\Middleware\LogOperation::class);

        // 注册路由中间件别名（局部中间件）
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'workspace' => \App\Http\Middleware\RequireWorkspaceType::class,
            'workspace.context' => \App\Http\Middleware\ResolveWorkspaceContext::class,
        ]);
    })
    ->withBroadcasting(
        // 广播路由
        __DIR__.'/../routes/channels.php',
        // 广播身份验证中间件
        ['middleware' => ['auth:sanctum']]
    )
    ->withExceptions(function (Exceptions $exceptions): void {
        // 全局异常处理 - 确保所有 API 请求都返回 JSON
        $exceptions->render(function (\Throwable $e, Request $request) {
            // 处理 API 请求（支持 api/* 路径或 Accept: application/json 头）
            if ($request->is('api/*') || $request->expectsJson()) {
                // 验证异常 - 返回 422
                if ($e instanceof ValidationException) {
                    return response()->json([
                        'code' => 422,
                        'msg' => $e->getMessage(),
                        'errors' => $e->errors(),
                        'data' => null,
                    ], 422);
                }

                // 认证异常
                if ($e instanceof AuthenticationException) {
                    return response()->json([
                        'code' => 401,
                        'msg' => '未登录或Token已过期',
                        'data' => null,
                    ], 401);
                }

                if ($e instanceof \App\Exceptions\WorkspaceAccessException) {
                    return response()->json([
                        'code' => $e->errorCode,
                        'msg' => $e->getMessage(),
                        'data' => null,
                    ], $e->httpStatus);
                }

                // 路由未找到异常
                if ($e instanceof \Symfony\Component\Routing\Exception\RouteNotFoundException) {
                    return response()->json([
                        'code' => 401,
                        'msg' => '未登录或Token已过期',
                        'data' => null,
                    ], 401);
                }
            }

            // 非 API 请求，返回 null 让 Laravel 默认处理
            return null;
        });
    })->create();
