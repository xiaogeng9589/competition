<?php

namespace App\Http\Controllers\System;
use App\Http\Controllers\Controller;

use App\Models\System\OperationLog;
use App\Models\System\User;
use App\Jobs\ExportOperationLogsJob;
use App\Filters\GetOperationLogsFilter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\PersonalAccessToken;
use App\Models\Clinic\ClinicInfo;
use App\Support\Workspace\WorkspaceContext;


class LogController extends Controller
{
    /**
     * 查看操作日志
     * @param Request $request
     * @return JsonResponse
     */
    public function getOperationLogs(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证请求参数
        $validator = Validator::make($request->all(), [
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'user_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'type' => 'nullable|string',
            'role' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        // 构建查询条件
        $query = OperationLog::query()->with(['user', 'clinic']);

        // 非超级管理员只能查看自己诊所的日志
        $query->where('organization_id', app(WorkspaceContext::class)->organizationId);

        // 应用过滤器
        $filter = new GetOperationLogsFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $logs = $query->orderBy('operation_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($logs, '获取操作日志成功');
    }

    /**
     * 导出操作日志为Excel格式（使用队列异步处理）
     * @param Request $request
     * @return JsonResponse
     */
    public function exportOperationLogs(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证请求参数
        $validator = Validator::make($request->all(), [
            'start_time' => 'required|date',
            'end_time' => 'required|date|after_or_equal:start_time',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        $validated = $validator->validated();

        // 获取诊所ID：超级管理员可以指定诊所ID，其他用户只能导出自己诊所的日志
        $context = app(WorkspaceContext::class);

        // 将导出任务加入队列
        ExportOperationLogsJob::dispatch(
            $user->id,
            null,
            $validated['start_time'],
            $validated['end_time'],
            $context->type,
            $context->id,
            $context->organizationId
        );

        return $this->success('日志导出任务已加入队列，完成后将通知您');
    }

    /**
     * 登录日志（基于 personal_access_tokens）
     * @param Request $request
     * @return JsonResponse
     */
    public function getLoginLogs(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        // 仅超级管理员和诊所管理员可查看
        if (!$user->isSuperAdmin() && !in_array(app(WorkspaceContext::class)->roleCode, ['ORG_OWNER', 'ORG_ADMIN'], true)) {
            return $this->error('无权限查看登录日志', [], 403, 403);
        }

        $validator = Validator::make($request->all(), [
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'username' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        $query = PersonalAccessToken::query()
            ->where('name', 'like', 'login-token-%')
            ->with(['tokenable' => function ($q) {
                $q->withTrashed()->with(['role', 'clinic']);
            }]);

        // 时间范围
        if ($request->filled('start_time')) {
            $query->where('created_at', '>=', $request->input('start_time'));
        }
        if ($request->filled('end_time')) {
            $query->where('created_at', '<=', $request->input('end_time') . ' 23:59:59');
        }

        // 非超级管理员只能查看自己诊所的登录记录
        if (!$user->isSuperAdmin()) {
            $clinicUserIds = User::whereIn('clinic_id', ClinicInfo::query()
                ->where('organization_id', app(WorkspaceContext::class)->organizationId)
                ->select('id'))->pluck('id');
            $query->where('tokenable_type', 'App\\Models\\System\\User')
                ->whereIn('tokenable_id', $clinicUserIds);
        }

        // 按用户名搜索
        if ($request->filled('username')) {
            $username = $request->input('username');
            $userIds = User::where('username', 'like', "%{$username}%")
                ->orWhere('real_name', 'like', "%{$username}%")
                ->pluck('id');
            $query->where('tokenable_type', 'App\\Models\\System\\User')
                ->whereIn('tokenable_id', $userIds);
        }

        $logs = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        // 转换数据格式
        $logs->getCollection()->transform(function ($token) {
            $tokenUser = $token->tokenable;
            return [
                'id' => $token->id,
                'user_id' => $token->tokenable_id,
                'username' => $tokenUser?->username ?? '未知用户',
                'real_name' => $tokenUser?->real_name ?? '',
                'role' => $tokenUser?->role?->name ?? '未知角色',
                'clinic' => $tokenUser?->clinic?->name ?? '未知诊所',
                'login_time' => $token->created_at,
                'last_used_at' => $token->last_used_at,
                'expired' => $token->expires_at && $token->expires_at->isPast(),
            ];
        });

        return $this->paginateData($logs, '获取登录日志成功');
    }

    /**
     * 敏感操作审计（delete、权限变更等高风险操作）
     * @param Request $request
     * @return JsonResponse
     */
    public function getSensitiveLogs(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        // 仅超级管理员和诊所管理员可查看
        if (!$user->isSuperAdmin() && !in_array(app(WorkspaceContext::class)->roleCode, ['ORG_OWNER', 'ORG_ADMIN'], true)) {
            return $this->error('无权限查看敏感操作审计', [], 403, 403);
        }

        $validator = Validator::make($request->all(), [
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'user_id' => 'nullable|integer',
            'type' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        // 敏感操作类型：删除、权限变更相关
        $sensitiveTypes = ['delete'];
        $sensitivePermCodes = [
            'ROLE_UPDATE',
            'ROLE_DELETE',
            'USER_DELETE',
            'USER_UPDATE',
            'CONFIG_MANAGE',
            'MENU_DELETE',
            'MENU_UPDATE',
        ];

        $query = OperationLog::query()->with(['user', 'clinic'])
            ->where(function ($q) use ($sensitiveTypes, $sensitivePermCodes) {
                $q->whereIn('type', $sensitiveTypes)
                    ->orWhereIn('perm_code', $sensitivePermCodes);
            });

        // 非超级管理员只能查看自己诊所
        if (!$user->isSuperAdmin()) {
            $query->where('organization_id', app(WorkspaceContext::class)->organizationId);
        }

        // 应用过滤器
        $filter = new GetOperationLogsFilter($query, $request->all());
        $query = $filter->apply();

        $logs = $query->orderBy('operation_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($logs, '获取敏感操作审计成功');
    }
}
