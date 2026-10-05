<?php

namespace App\Services\System;

use App\Models\System\User;
use Illuminate\Http\UploadedFile;

class PersonalProfileService
{
    public function update(User $user, array $data): void
    {
        $file = $data['avatar_file'] ?? null;
        unset($data['avatar_file']);
        if ($file instanceof UploadedFile) {
            $data['avatar'] = '/storage/'.$file->store('avatars/'.$user->id, 'public');
        }
        $user->update($data);
    }

    public function details(User $user, ?int $clinicId): array
    {
        $departments = $clinicId ? $user->deptRelations()
            ->withoutTrashed()
            ->whereHas('department', fn ($query) => $query->withoutTrashed()
                ->where('clinic_id', $clinicId)->where('status', 1))
            ->with(['department.leader'])
            ->orderByDesc('is_primary')
            ->get()
            ->map(fn ($relation) => [
                'id' => $relation->department->id,
                'clinic_id' => $relation->department->clinic_id,
                'leader_id' => $relation->department->leader_id,
                'status' => $relation->department->status,
                'name' => $relation->department->name,
                'description' => $relation->department->description,
                'is_primary' => (bool) $relation->is_primary,
                'leader_name' => $relation->department->leader?->trashed() ? null :
                    ($relation->department->leader?->real_name ?: $relation->department->leader?->username),
            ])->unique('id')->values()->all() : [];

        return [
            'avatar' => $user->avatar,
            'created_at' => $user->created_at?->toDateTimeString(),
            'departments' => $departments,
            'department' => $departments[0] ?? null,
        ];
    }
}
