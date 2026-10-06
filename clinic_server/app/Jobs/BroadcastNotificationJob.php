<?php

namespace App\Jobs;

use App\Events\NotificationSent;
use App\Models\System\Notification;
use App\Services\NotificationDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BroadcastNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $notificationId) {}

    public function handle(NotificationDeliveryService $service): void
    {
        $notification = Notification::find($this->notificationId);
        if (! $notification) {
            return;
        }
        $members = $service->recipients()
            ->join('user_notifications as un', fn ($join) => $join->on('un.user_id', '=', 'u.id')->where('un.notification_id', $notification->id))
            ->when($notification->clinic_id, fn ($q) => $q->where('uc.clinic_id', $notification->clinic_id))
            ->select('u.id as user_id', 'uc.clinic_id', 'un.id as receipt_id')->distinct()->get();
        foreach ($members as $member) {
            broadcast(new NotificationSent($notification, $member->user_id, $member->receipt_id, $member->clinic_id));
        }
    }
}
