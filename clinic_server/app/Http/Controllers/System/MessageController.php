<?php

namespace App\Http\Controllers\System;
use App\Http\Controllers\Controller;

use App\Models\System\PatientMessage;
use App\Models\System\UserMessageRead;
use App\Jobs\SendSystemMessageJob;
use App\Http\Requests\SendSystemMessageRequest;
use App\Http\Requests\GetMessagesRequest;
use App\Filters\GetMessagesFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    /**
     * 发送系统消息（管理员向指定角色发送通知）
     * @param SendSystemMessageRequest $request
     * @return JsonResponse
     */
    public function sendSystemMessage(SendSystemMessageRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限：只有超级管理员和诊所管理员可以发送系统消息
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin()) {
            return $this->error('无权限发送系统消息', [], 403);
        }

        $validated = $request->validated();

        // 非超级管理员只能给自己诊所发送消息
        if (!$user->isSuperAdmin()) {
            $validated['clinic_id'] = $user->clinic_id;
        }

        // 将消息发送任务加入队列
        SendSystemMessageJob::dispatch(
            $validated['clinic_id'] ?? null,
            $validated['roles'],
            $validated['title'],
            $validated['content'],
            $user->id
        );

        return $this->success('系统消息已加入发送队列');
    }

    /**
     * 查看消息列表（当前用户的消息）
     * @param GetMessagesRequest $request
     * @return JsonResponse
     */
    public function getMessages(GetMessagesRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询条件
        $query = PatientMessage::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc');

        // 应用过滤器
        $filter = new GetMessagesFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $messages = $query->paginate($request->input('size', 20));

        return $this->paginateData($messages, '获取消息列表成功');
    }

    /**
     * 标记消息为已读
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找消息
        $message = PatientMessage::where('user_id', $user->id)
            ->find($id);

        if (!$message) {
            return $this->error('消息不存在', [], 404);
        }

        // 标记为已读
        $message->update(['is_read' => true]);

        return $this->success('消息已标记为已读', $message->toArray());
    }

    /**
     * 批量标记消息为已读
     * @param Request $request
     * @return JsonResponse
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 批量更新
        PatientMessage::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->success('所有消息已标记为已读');
    }

    /**
     * 获取未读消息数量
     * @param Request $request
     * @return JsonResponse
     */
    public function getUnreadCount(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 统计未读消息数量
        $count = PatientMessage::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return $this->success('获取未读消息数量成功', ['unread_count' => $count]);
    }
}
