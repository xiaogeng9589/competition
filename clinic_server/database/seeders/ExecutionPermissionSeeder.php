<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExecutionPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (['EXECUTION_VIEW' => ['执行工作台', 1], 'EXECUTION_CREATE' => ['开立执行单', 2], 'EXECUTION_PERFORM' => ['执行诊疗项目', 2]] as $code => [$name, $type]) {
            DB::table('permissions')->updateOrInsert(['code' => $code], ['name' => $name, 'type' => $type, 'parent_id' => 0, 'workspace_type' => 'clinic', 'feature_id' => DB::table('clinic_features')->where('code', 'CORE')->value('id'), 'is_system' => 1, 'status' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (DB::table('roles')->where('scope_type', 'clinic')->whereNull('deleted_at')->get() as $role) {
            $kind = match (true) {
                $role->code === 'ADMIN' || str_starts_with($role->code, 'DOCTOR_ADMIN') => 'ADMIN', $role->code === 'DOCTOR' || str_starts_with($role->code, 'DOCTOR_') => 'DOCTOR', $role->code === 'NURSE' || str_starts_with($role->code, 'NURSE_') => 'NURSE', $role->code === 'OWNER' => 'OWNER', default => ''
            };
            $codes = match ($kind) {
                'ADMIN', 'DOCTOR' => ['EXECUTION_VIEW', 'EXECUTION_CREATE', 'EXECUTION_PERFORM'], 'NURSE' => ['EXECUTION_VIEW', 'EXECUTION_PERFORM'], 'OWNER' => ['EXECUTION_VIEW'], default => []
            };
            foreach ($codes as $code) {
                DB::table('role_permissions')->updateOrInsert(['role_id' => $role->id, 'perm_id' => DB::table('permissions')->where('code', $code)->value('id')], ['deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
