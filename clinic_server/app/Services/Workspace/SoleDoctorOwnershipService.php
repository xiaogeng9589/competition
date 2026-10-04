<?php

namespace App\Services\Workspace;

use Illuminate\Support\Facades\DB;

class SoleDoctorOwnershipService
{
    public function syncAll(): void
    {
        DB::table('clinic_infos')->whereNull('deleted_at')->orderBy('id')
            ->each(fn ($clinic) => $this->syncClinic((int) $clinic->id));
    }

    public function syncForUser(int $userId): void
    {
        DB::table('user_clinics')->where('user_id', $userId)->pluck('clinic_id')
            ->unique()->sort()->each(fn ($clinicId) => $this->syncClinic((int) $clinicId));
    }

    public function syncClinic(int $clinicId): void
    {
        DB::transaction(function () use ($clinicId) {
            $clinic = DB::table('clinic_infos')->where('id', $clinicId)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $clinic || ! $clinic->organization_id) {
                return;
            }

            // 岗位以有效门店成员关系为准，不能通过 users.clinic_id 的兼容字段授权。
            $doctorsQuery = DB::table('user_clinics as membership')
                ->join('users as user', 'user.id', '=', 'membership.user_id')
                ->join('roles as role', 'role.id', '=', 'membership.role_id')
                ->where('membership.clinic_id', $clinicId)
                ->where('membership.status', 1)->whereNull('membership.deleted_at')
                ->where('user.status', 1)->whereNull('user.deleted_at')
                ->where('role.scope_type', 'clinic')->where('role.status', 1)->whereNull('role.deleted_at')
                ->where(fn ($q) => $q->where('role.code', 'DOCTOR')->orWhereRaw('SUBSTR(role.code, 1, 7) = ?', ['DOCTOR_']))
                ->where(fn ($q) => $q->whereNull('role.clinic_id')->orWhere('role.clinic_id', $clinicId))
                ->where(fn ($q) => $q->whereNull('role.organization_id')->orWhere('role.organization_id', $clinic->organization_id))
                ->select('user.id', 'user.real_name', 'user.phone')->distinct();
            $doctors = (clone $doctorsQuery)->limit(2)->get();

            // 新增医生不改变已经确立的负责人身份，也不把普通医生模板提升为管理员。
            $doctor = $doctors->count() === 1 ? $doctors->first()
                : (clone $doctorsQuery)->where('user.id', $clinic->principal_id)->first();
            if (! $doctor) {
                return;
            }

            $roleId = $this->ensureRole((int) $clinic->organization_id, $clinicId, 'DOCTOR_ADMIN', '负责人兼医生', 'clinic');
            $defaultDoctorRoleId = DB::table('roles')->where('code', 'DOCTOR')->where('scope_type', 'clinic')
                ->whereNull('clinic_id')->whereNull('organization_id')->whereNull('deleted_at')->where('status', 1)->value('id');
            if ($defaultDoctorRoleId) {
                // 离职或停用负责人由另一位唯一医生接任后，恢复旧账号不会产生第二个负责人。
                DB::table('user_clinics')->where('clinic_id', $clinicId)->where('role_id', $roleId)
                    ->where('user_id', '!=', $doctor->id)
                    ->update(['role_id' => $defaultDoctorRoleId, 'updated_at' => now()]);
                DB::table('users')->where('clinic_id', $clinicId)->where('role_id', $roleId)
                    ->where('id', '!=', $doctor->id)
                    ->update(['role_id' => $defaultDoctorRoleId, 'updated_at' => now()]);
            }
            DB::table('user_clinics')->where('clinic_id', $clinicId)->where('user_id', $doctor->id)
                ->update(['role_id' => $roleId, 'updated_at' => now()]);
            $membershipCount = DB::table('user_clinics')->where('user_id', $doctor->id)
                ->where('status', 1)->whereNull('deleted_at')->count();
            if ($membershipCount === 1) {
                // 新审核账号的兼容字段可能为空，同步后无工作空间上下文的旧调用也能识别医生身份。
                DB::table('users')->where('id', $doctor->id)
                    ->update(['clinic_id' => $clinicId, 'role_id' => $roleId, 'updated_at' => now()]);
            } else {
                DB::table('users')->where('id', $doctor->id)->where('clinic_id', $clinicId)
                    ->update(['role_id' => $roleId, 'updated_at' => now()]);
            }
            DB::table('clinic_infos')->where('id', $clinicId)->update([
                'principal_id' => $doctor->id,
                'principal_name' => $doctor->real_name,
                'principal_phone' => $doctor->phone,
                'updated_at' => now(),
            ]);

            // 单店组织的所有者与诊所负责人保持一致；连锁组织的总部所有权不随门店转移。
            $organization = DB::table('organizations')->where('id', $clinic->organization_id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            $clinicCount = DB::table('clinic_infos')->where('organization_id', $clinic->organization_id)
                ->whereNull('deleted_at')->count();
            if (! $organization || $clinicCount !== 1 || $doctors->count() !== 1) {
                return;
            }

            $ownerRoleId = $this->ensureRole((int) $organization->id, null, 'ORG_OWNER', '诊所负责人', 'organization');
            $adminRoleId = $this->ensureRole((int) $organization->id, null, 'ORG_ADMIN', '诊所管理员', 'organization');
            DB::table('organization_members')->where('organization_id', $organization->id)
                ->where('role_code', 'ORG_OWNER')->where('user_id', '!=', $doctor->id)
                ->update(['role_id' => $adminRoleId, 'role_code' => 'ORG_ADMIN', 'updated_at' => now()]);
            DB::table('organization_members')->updateOrInsert(
                ['organization_id' => $organization->id, 'user_id' => $doctor->id],
                ['role_id' => $ownerRoleId, 'role_code' => 'ORG_OWNER', 'status' => 1,
                    'deleted_at' => null, 'created_at' => now(), 'updated_at' => now()]
            );
            DB::table('organizations')->where('id', $organization->id)
                ->update(['owner_user_id' => $doctor->id, 'updated_at' => now()]);
        });
    }

    private function ensureRole(int $organizationId, ?int $clinicId, string $code, string $name, string $scope): int
    {
        $roleId = DB::table('roles')->where('organization_id', $organizationId)
            ->where('clinic_id', $clinicId)->where('scope_type', $scope)->where('code', $code)->value('id');
        $values = [
            'name' => $name, 'scope_type' => $scope, 'organization_id' => $organizationId,
            'clinic_id' => $clinicId, 'description' => $scope === 'clinic' ? '诊所负责人，兼具医生身份与本诊所全部管理员权限' : $name,
            'is_system' => 1, 'is_assignable' => 0, 'status' => 1, 'deleted_at' => null, 'updated_at' => now(),
        ];
        if ($roleId) {
            DB::table('roles')->where('id', $roleId)->update($values);
        } else {
            $roleId = DB::table('roles')->insertGetId($values + ['code' => $code, 'created_at' => now()]);
        }

        $permissionIds = DB::table('permissions')->whereIn('workspace_type', [$scope, 'both'])
            ->where('status', 1)->whereNull('deleted_at')->where('code', '!=', 'SUPER')->pluck('id');
        // 固定系统身份始终与当前权限目录一致，清理遗留的跨空间授权。
        DB::table('role_permissions')->where('role_id', $roleId)->whereNotIn('perm_id', $permissionIds)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);
        foreach ($permissionIds as $permissionId) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'perm_id' => $permissionId],
                ['deleted_at' => null, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        return (int) $roleId;
    }
}
