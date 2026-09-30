<?php

namespace App\Jobs;

use App\Models\System\User;
use App\Models\System\Notification;
use App\Events\NotificationSent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $clinicId;
    protected $userIds;
    protected $roleNames;
    protected $sendToAll;
    protected $title;
    protected $content;
    protected $level;
    protected $senderId;

    /**
     * 创建一个新的任务实例
     *
     * @param int|null $clinicId 诊所ID
     * @param array|null $userIds 指定用户ID列表
     * @param array|null $roleNames 目标角色编码数组
     * @param bool $sendToAll 是否发送给所有用户
     * @param string $title 通知标题
     * @param string $content 通知内容
     * @param string $level 通知级别 (info/success/warning/error)
     * @param int $senderId 发送者用户ID
     */
    public function __construct(
        ?int $clinicId,
        ?array $userIds,
        ?array $roleNames,
        bool $sendToAll,
        string $title,
        string $content,
        string $level,
        int $senderId
    ) {
        $this->clinicId = $clinicId;
        $this->userIds = $userIds;
        $this->roleNames = $roleNames;
        $this->sendToAll = $sendToAll;
        $this->title = $title;
        $this->content = $content;
        $this->level = $level;
        $this->senderId = $senderId;
    }

    /**
     * 执行任务
     */
    public function handle(): void
    {
        try {
            $users = $this->resolveTargetUsers();

            if ($users->isEmpty()) {
                Log::warning('通知发送：未找到目标用户', [
                    'sender_id' => $this->senderId,
                    'clinic_id' => $this->clinicId,
                ]);
                return;
            }

            $now = now();

            // 1. 创建唯一的内容记录 (主表)
            $notification = Notification::create([
                'sender_id' => $this->senderId,
                'clinic_id' => $this->clinicId, // 或者是通用的，视需求
                'title' => $this->title,
                'content' => $this->content,
                'level' => $this->level,
            ]);

            // 2. 批量组装用户接收状态记录 (状态表)
            $userNotificationsData = [];
            foreach ($users as $user) {
                $userNotificationsData[] = [
                    'notification_id' => $notification->id,
                    'user_id' => $user->id,
                    'is_read' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 批量插入大幅提升性能
            \App\Models\System\UserNotification::insert($userNotificationsData);

            // 3. 循环触发广播事件
            $recipientIds = \App\Models\System\UserNotification::where('notification_id', $notification->id)
                ->pluck('id', 'user_id');
            foreach ($users as $user) {
                // 推送接收记录 ID，前端才能对这条通知执行已读和删除操作。
                broadcast(new NotificationSent($notification, $user->id, $recipientIds[$user->id]))->toOthers();
            }

            Log::info('通知发送成功', [
                'sender_id' => $this->senderId,
                'clinic_id' => $this->clinicId,
                'level' => $this->level,
                'recipient_count' => $users->count(),
                'notification_id' => $notification->id,
            ]);

        } catch (\Exception $e) {
            Log::error('通知发送失败', [
                'sender_id' => $this->senderId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * 根据优先级确定目标用户：user_ids > send_to_all > roles
     */
    private function resolveTargetUsers()
    {
        $query = User::query()->where('status', 1);

        // 如果指定了诊所，先限制用户范围（避免 user_ids 绕过诊所边界）
        if ($this->clinicId) {
            $query->where('clinic_id', $this->clinicId);
        }

        // 优先级1：指定用户ID
        if (!empty($this->userIds)) {
            return $query->whereIn('id', $this->userIds)->get();
        }

        // 优先级2：发送给所有用户
        if ($this->sendToAll) {
            return $query->get();
        }

        // 优先级3：按角色发送
        if (!empty($this->roleNames)) {
            $query->whereHas('role', function ($q) {
                $q->whereIn('code', $this->roleNames);
            });
            return $query->get();
        }

        return collect();
    }
}
