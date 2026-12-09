<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\System\Notification;
use App\Models\System\UserNotification;
use App\Http\Requests\SendNotificationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function send(SendNotificationRequest $request, \App\Services\NotificationDeliveryService $service): JsonResponse
    {
        $notification = $service->send($request->validated(), $request->user('sanctum')->id);
        return $this->success('通知已发送', ['id' => $notification->id, 'recipient_count' => $notification->recipient_count]);
    }

    public function targets(Request $request, \App\Services\NotificationDeliveryService $service): JsonResponse
    {
        abort_unless($request->user('sanctum')->isSuperAdmin(), 403, '仅超级管理员可管理通知');
        return $this->success('获取接收选项成功', $service->options());
    }

    public function history(Request $request): JsonResponse
    {
        abort_unless($request->user('sanctum')->isSuperAdmin(), 403, '仅超级管理员可管理通知');
        $request->validate([
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
            'level' => 'nullable|in:info,success,warning,error',
            'keyword' => 'nullable|string|max:100',
        ]);
        $query = Notification::with('sender:id,real_name')
            ->withCount([
                'userNotifications',
                'userNotifications as read_count' => fn ($q) => $q->where('is_read', true),
            ])
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->string('level')))
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%'.$request->string('keyword')->trim().'%';

                return $q->where(fn ($sub) => $sub->where('title', 'like', $kw)
                    ->orWhere('content', 'like', $kw)
                    ->orWhere('target_label', 'like', $kw));
            })
            ->orderByDesc('id');

        return $this->paginateData($query->paginate($request->input('size', 10)), '获取发送记录成功');
    }

    /**
     * 获取当前用户通知列表（分页）
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $query = UserNotification::where('user_id', $user->id)
            ->whereHas('notification')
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
            return $this->error('通知不存在', [], 404, 404);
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
            return $this->error('通知不存在', [], 404, 404);
        }

        $userNotification->delete();

        return $this->success('通知已删除');
    }
}

