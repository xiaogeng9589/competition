<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\System\Notification;
use App\Models\System\User;
use App\Models\System\UserNotification;
use App\Jobs\SendNotificationJob;
use App\Http\Requests\SendNotificationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * 发送通知（管理员权限）
     */
    public function send(SendNotificationRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');

        // 权限检查：超级管理员和诊所管理员
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin()) {
            return $this->error('无权限发送通知', [], 403);
        }

        $validated = $request->validated();

        // 非超级管理员只能给自己诊所发送
        if (!$user->isSuperAdmin()) {
            if (empty($user->clinic_id)) {
                return $this->error('诊所管理员未绑定诊所，无法发送通知', [], 403);
            }

            $validated['clinic_id'] = $user->clinic_id;

            // 诊所管理员若按指定员工发送，需限制为本诊所员工
            if (!empty($validated['user_ids']) && is_array($validated['user_ids'])) {
                $allowedUserIds = User::where('clinic_id', $user->clinic_id)
                    ->whereIn('id', $validated['user_ids'])
                    ->pluck('id')
                    ->toArray();

                if (empty($allowedUserIds)) {
                    return $this->error('指定员工不在当前诊所范围内', [], 403);
                }

                $validated['user_ids'] = $allowedUserIds;
            }

            // 诊所管理员禁止按超级管理员角色推送
            if (!empty($validated['roles']) && in_array('SUPER', $validated['roles'], true)) {
                return $this->error('无权限向超级管理员角色发送通知', [], 403);
            }
        }

        SendNotificationJob::dispatch(
            $validated['clinic_id'] ?? null,
            $validated['user_ids'] ?? null,
            $validated['roles'] ?? null,
            $validated['send_to_all'] ?? false,
            $validated['title'],
            $validated['content'],
            $validated['level'],
            $user->id
        );

        return $this->success('通知已加入发送队列');
    }

    /**
     * 获取当前用户通知列表（分页）
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $query = UserNotification::where('user_id', $user->id)
            ->with(['notification.sender:id,real_name,avatar'])
            ->orderBy('id', 'desc');

        // 按已读状态筛选
        if ($request->has('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        // 按通知级别筛选
        if ($request->filled('level')) {
            $query->whereHas('notification', function($q) use ($request) {
                $q->where('level', $request->input('level'));
            });
        }

        $paginator = $query->paginate($request->input('size', 20));

        // 格式化输出以完全兼容之前单表结构时前端期望的 JSON 格式
        $paginator->getCollection()->transform(function ($un) {
            $notification = $un->notification;
            return [
                // 把 user_notifications 的 id 暴露给前端用于后续的已读/删除操作
                'id' => $un->id,
                'title' => $notification->title,
                'content' => $notification->content,
                'level' => $notification->level,
                'is_read' => $un->is_read,
                'created_at' => $notification->created_at ? $notification->created_at->format('Y-m-d H:i:s') : '',
                'sender' => $notification->sender ? [
                    'id' => $notification->sender->id,
                    'real_name' => $notification->sender->real_name,
                    'avatar' => $notification->sender->avatar,
                ] : null,
            ];
        });

        return $this->paginateData($paginator, '获取通知列表成功');
    }

    /**
     * 获取未读通知数量
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $count = UserNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return $this->success('获取未读通知数量成功', ['unread_count' => $count]);
    }

    /**
     * 切换单条通知的已读/未读状态
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $userNotification = UserNotification::where('user_id', $user->id)->find($id);

        if (!$userNotification) {
            return $this->error('通知不存在', [], 404);
        }

        $userNotification->update(['is_read' => !$userNotification->is_read]);

        return $this->success(
            $userNotification->is_read ? '已标记为已读' : '已标记为未读',
            ['is_read' => $userNotification->is_read]
        );
    }

    /**
     * 全部标记为已读
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        UserNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->success('所有通知已标记为已读');
    }

    /**
     * 删除单条通知 (仅删除个人接收记录)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $userNotification = UserNotification::where('user_id', $user->id)->find($id);

        if (!$userNotification) {
            return $this->error('通知不存在', [], 404);
        }

        $userNotification->delete();

        return $this->success('通知已删除');
    }
}

