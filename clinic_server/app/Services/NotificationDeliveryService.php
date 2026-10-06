<?php

namespace App\Services;

use App\Jobs\BroadcastNotificationJob;
use App\Models\Clinic\ClinicInfo;
use App\Models\System\Notification;
use App\Models\System\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificationDeliveryService
{
    // Platform delivery uses active clinic memberships, not legacy users.role_id/clinic_id.
    public function recipients()
    {
        return DB::table('user_clinics as uc')
            ->join('users as u', 'u.id', '=', 'uc.user_id')
            ->join('roles as r', 'r.id', '=', 'uc.role_id')
            ->join('clinic_infos as c', 'c.id', '=', 'uc.clinic_id')
            ->whereNull('uc.deleted_at')->whereNull('u.deleted_at')
            ->whereNull('r.deleted_at')->whereNull('c.deleted_at')
            ->where('uc.status', 1)->where('u.status', 1)->where('r.status', 1)
            ->where('r.scope_type', 'clinic')->where('r.code', '!=', 'SUPER');
    }

    public function options(): array
    {
        return [
            'clinics' => ClinicInfo::orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->all(),
            'roles' => $this->recipients()->select('r.code')->selectRaw('MIN(r.name) as name')->groupBy('r.code')->orderBy('name')->get()->all(),
            'users' => $this->recipients()->select('u.id', 'u.real_name', 'u.username', 'c.name as clinic_name', 'r.name as role_name')
                ->distinct()->orderBy('u.real_name')->get()->all(),
        ];
    }

    public function send(array $data, int $senderId): Notification
    {
        $query = $this->recipients();
        $type = $data['target_type'];
        if ($type === 'clinic') {
            $query->where('uc.clinic_id', $data['clinic_id']);
            $label = '诊所：'.ClinicInfo::findOrFail($data['clinic_id'])->name;
        } elseif ($type === 'role') {
            $query->whereIn('r.code', $data['roles']);
            $label = '角色：'.$query->clone()->distinct()->pluck('r.name')->implode('、');
        } else {
            $query->whereIn('u.id', $data['user_ids']);
            $label = '指定人员：'.$query->clone()->distinct()->pluck('u.real_name')->implode('、');
        }
        $userIds = $query->clone()->distinct()->pluck('u.id');
        if ($userIds->isEmpty()) {
            throw ValidationException::withMessages(['target_type' => '所选范围没有可接收通知的在职人员']);
        }
        if ($type === 'user' && $userIds->count() !== count($data['user_ids'])) {
            throw ValidationException::withMessages(['user_ids' => '指定人员包含停用账号或无有效诊所岗位的人员']);
        }

        return DB::transaction(function () use ($data, $senderId, $type, $label, $userIds) {
            $notification = Notification::create([
                'sender_id' => $senderId, 'clinic_id' => $type === 'clinic' ? $data['clinic_id'] : null,
                'title' => $data['title'], 'content' => $data['content'], 'level' => $data['level'],
                'target_type' => $type, 'target_label' => $label, 'recipient_count' => $userIds->count(),
            ]);
            $now = now();
            foreach ($userIds->chunk(500) as $chunk) {
                UserNotification::insert($chunk->map(fn ($id) => [
                    'notification_id' => $notification->id, 'user_id' => $id, 'is_read' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }
            BroadcastNotificationJob::dispatch($notification->id)->afterCommit();

            return $notification;
        });
    }
}
