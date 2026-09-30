<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $departmentCodes = [
            'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_CREATE',
            'DEPARTMENT_EDIT', 'DEPARTMENT_DELETE', 'DEPARTMENT_VIEW',
        ];
        $now = now();

        DB::table('permissions')->whereIn('code', $departmentCodes)
            ->update(['workspace_type' => 'both', 'updated_at' => $now]);

        $permissionIds = DB::table('permissions')->whereIn('code', $departmentCodes)
            ->pluck('id', 'code');
        $registerListId = DB::table('permissions')->where('code', 'REGISTER_LIST')->value('id');
        $readerRoleIds = DB::table('roles')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
            ->where('roles.scope_type', 'clinic')
            ->where('role_permissions.perm_id', $registerListId)
            ->whereNull('role_permissions.deleted_at')
            ->pluck('roles.id');
        $adminRoleIds = DB::table('roles')->where('scope_type', 'clinic')
            ->whereIn('code', ['ADMIN', 'DOCTOR_ADMIN'])->pluck('id');

        foreach ($readerRoleIds as $roleId) {
            foreach (['DEPARTMENT_LIST', 'DEPARTMENT_VIEW'] as $code) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'perm_id' => $permissionIds[$code]],
                    ['deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
        foreach ($adminRoleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'perm_id' => $permissionId],
                    ['deleted_at' => null, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
    }

    public function down(): void
    {
        // Existing role assignments may be intentional; do not remove them on rollback.
        DB::table('permissions')->whereIn('code', [
            'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_CREATE',
            'DEPARTMENT_EDIT', 'DEPARTMENT_DELETE', 'DEPARTMENT_VIEW',
        ])->update(['workspace_type' => 'organization']);
    }
};
