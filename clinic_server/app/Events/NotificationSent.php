<?php

namespace App\Events;

use App\Models\System\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;
    public $userId;
    public $userNotificationId;
    public $clinicId;

    /**
     * Create a new event instance.
     */
    public function __construct(Notification $notification, int $userId, int $userNotificationId, ?int $clinicId = null)
    {
        $this->notification = $notification->load('sender');
        $this->userId = $userId;
        $this->userNotificationId = $userNotificationId;
        $this->clinicId = $clinicId ?? (int) $notification->clinic_id;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('workspace.clinic.' . $this->clinicId . '.notification.' . $this->userId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'notification.sent';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'notification' => [
                'id' => $this->userNotificationId,
                'title' => $this->notification->title,
                'content' => $this->notification->content,
                'level' => $this->notification->level,
                'is_read' => false, // 刚发送的新通知肯定是未读的
                'created_at' => $this->notification->created_at ? $this->notification->created_at->format('Y-m-d H:i:s') : '',
                'sender' => $this->notification->sender ? [
                    'id' => $this->notification->sender->id,
                    'real_name' => $this->notification->sender->real_name,
                    'avatar' => $this->notification->sender->avatar,
                ] : null,
            ]
        ];
    }
}
