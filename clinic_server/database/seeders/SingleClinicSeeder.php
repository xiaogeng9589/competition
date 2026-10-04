<?php

namespace Database\Seeders;

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SingleClinicSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $username = env('CLINIC_ADMIN_USERNAME', 'admin');
            $organizationId = DB::table('organizations')->where('name', '默认诊所')->value('id');
            if (! $organizationId) {
                $organizationId = DB::table('organizations')->insertGetId([
                    'name' => '默认诊所',
                    'max_clinics' => 1,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $clinicId = DB::table('clinic_infos')->where('organization_id', $organizationId)->value('id');
            if (! $clinicId) {
                $clinicId = DB::table('clinic_infos')->insertGetId([
                    'organization_id' => $organizationId,
                    'name' => env('CLINIC_NAME', '青禾社区诊所'),
                    'address' => '青禾路88号（演示地址）',
                    'phone' => '021-00000000',
                    'clinic_code' => 'DEFAULT-001',
                    'status' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('clinic_infos')->where('id', $clinicId)->where('name', '测试诊所')
                ->update([
                    'name' => env('CLINIC_NAME', '青禾社区诊所'),
                    'address' => '青禾路88号（演示地址）',
                    'phone' => '021-00000000',
                    'updated_at' => $now,
                ]);

            $roleId = DB::table('roles')->where('code', 'ADMIN')->where('clinic_id', $clinicId)->value('id');
            if (! $roleId) {
                $roleId = DB::table('roles')->insertGetId([
                    'clinic_id' => $clinicId,
                    'organization_id' => $organizationId,
                    'name' => '门店管理员',
                    'code' => 'ADMIN',
                    'scope_type' => 'clinic',
                    'description' => '默认单店管理员',
                    'is_system' => 1,
                    'is_assignable' => 0,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $permissionIds = DB::table('permissions')
                ->whereIn('workspace_type', ['clinic', 'both'])
                ->where('status', 1)
                ->where('code', '!=', 'SUPER')
                ->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'perm_id' => $permissionId],
                    ['deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
                );
            }

            $organizationRoleId = DB::table('roles')
                ->where('code', 'ORG_OWNER')->where('organization_id', $organizationId)->value('id');
            if (! $organizationRoleId) {
                $organizationRoleId = DB::table('roles')->insertGetId([
                    'clinic_id' => null,
                    'organization_id' => $organizationId,
                    'name' => '门店负责人',
                    'code' => 'ORG_OWNER',
                    'scope_type' => 'organization',
                    'description' => '默认门店管理身份',
                    'is_system' => 1,
                    'is_assignable' => 0,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $organizationPermissionIds = DB::table('permissions')
                ->whereIn('workspace_type', ['organization', 'both'])
                ->where('status', 1)
                ->where('code', 'not like', 'PLATFORM_%')
                ->pluck('id');
            foreach ($organizationPermissionIds as $permissionId) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $organizationRoleId, 'perm_id' => $permissionId],
                    ['deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
                );
            }

            $userId = DB::table('users')->where('username', $username)->value('id');
            if (! $userId) {
                $userId = DB::table('users')->insertGetId([
                    'username' => $username,
                    'password' => Hash::make(env('CLINIC_ADMIN_PASSWORD', '123456')),
                    'real_name' => '门店管理员',
                    'role_id' => $roleId,
                    'clinic_id' => $clinicId,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('organizations')->where('id', $organizationId)->update([
                'owner_user_id' => $userId,
                'primary_clinic_id' => $clinicId,
                'max_clinics' => 1,
                'updated_at' => $now,
            ]);
            DB::table('clinic_infos')->where('id', $clinicId)->update(['principal_id' => $userId, 'updated_at' => $now]);
            DB::table('user_clinics')->updateOrInsert(
                ['user_id' => $userId, 'clinic_id' => $clinicId],
                ['role_id' => $roleId, 'is_primary' => 1, 'status' => 1, 'deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
            );
            DB::table('organization_members')->updateOrInsert(
                ['organization_id' => $organizationId, 'user_id' => $userId],
                ['role_id' => $organizationRoleId, 'role_code' => 'ORG_OWNER', 'status' => 1, 'deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
            );

            $editionId = DB::table('clinic_editions')->where('code', 'SOLO')->value('id');
            DB::table('organization_subscriptions')->updateOrInsert(
                ['organization_id' => $organizationId],
                ['edition_id' => $editionId, 'max_clinics' => 1, 'starts_at' => $now, 'expires_at' => null, 'status' => 1, 'updated_at' => $now, 'created_at' => $now]
            );
            app(SoleDoctorOwnershipService::class)->syncClinic((int) $clinicId);
        });
    }
}
