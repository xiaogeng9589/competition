<?php

namespace App\Services;

use App\Models\System\Role;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Facades\DB;

class PharmacyStaffService
{
    public function staff(int $clinicId): array
    {
        return DB::table('user_clinics as membership')
            ->join('users', 'users.id', '=', 'membership.user_id')
            ->join('roles', 'roles.id', '=', 'membership.role_id')
            ->join('role_permissions as grant', 'grant.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'grant.perm_id')
            ->where('membership.clinic_id', $clinicId)->where('membership.status', 1)->whereNull('membership.deleted_at')
            ->where('users.status', 1)->whereNull('users.deleted_at')
            ->where('roles.status', 1)->where('roles.scope_type', 'clinic')->whereNull('roles.deleted_at')
            ->where('permissions.code', 'PRESCRIPTION_AUDIT')->where('permissions.status', 1)->whereNull('permissions.deleted_at')->whereNull('grant.deleted_at')
            ->select('users.id', 'users.real_name', 'users.username', 'roles.name as role_name')
            ->distinct()->orderBy('users.id')->get()->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->real_name ?: $row->username, 'username' => $row->username, 'role_name' => $row->role_name])->all();
    }

    public function selected(int $clinicId, int $userId): array
    {
        $staff = collect($this->staff($clinicId))->firstWhere('id', $userId);
        abort_unless($staff, 422, '所选人员不属于本诊所、已停用或没有审方权限');

        return $staff;
    }

    public function actor(object $user): array
    {
        $context = app(WorkspaceContext::class);

        return ['id' => (int) $user->id, 'name' => $user->real_name ?: $user->username, 'username' => $user->username, 'role_name' => Role::find($context->roleId)?->name];
    }
}
