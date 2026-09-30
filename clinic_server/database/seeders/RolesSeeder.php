<?php

namespace Database\Seeders;

use App\Models\System\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => '超级管理员', 'code' => 'SUPER', 'scope_type' => 'platform', 'description' => '平台诊所审核、版本授权和全局安全管理', 'assignable' => false],
            ['name' => '医生', 'code' => 'DOCTOR', 'scope_type' => 'clinic', 'description' => '患者、挂号、接诊、病历、诊断、处方及必要收费发药闭环', 'assignable' => true],
            ['name' => '护理/治疗', 'code' => 'NURSE', 'scope_type' => 'clinic', 'description' => '护理治疗执行、队列和必要患者查看', 'assignable' => true],
            ['name' => '前台/收费', 'code' => 'RECEPTIONIST', 'scope_type' => 'clinic', 'description' => '建档、预约、挂号、收费、结算和打印', 'assignable' => true],
            ['name' => '药房/库管', 'code' => 'PHARMACIST', 'scope_type' => 'clinic', 'description' => '审方发药、药品、批次、库存、采购和追溯', 'assignable' => true],
        ];

        foreach ($roles as $definition) {
            $role = Role::withTrashed()->firstOrNew([
                'code' => $definition['code'],
                'clinic_id' => null,
                'organization_id' => null,
            ]);
            $role->forceFill([
                'name' => $definition['name'],
                'scope_type' => $definition['scope_type'],
                'description' => $definition['description'],
                'is_system' => true,
                'is_assignable' => $definition['assignable'],
                'status' => 1,
                'deleted_at' => null,
            ])->save();
        }

        Role::query()
            ->where('scope_type', 'clinic')
            ->whereNull('clinic_id')
            ->whereNotIn('code', ['DOCTOR', 'NURSE', 'RECEPTIONIST', 'PHARMACIST'])
            ->update(['is_assignable' => false, 'status' => 0]);
    }
}
