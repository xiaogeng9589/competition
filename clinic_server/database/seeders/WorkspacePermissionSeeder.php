<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkspacePermissionSeeder extends Seeder
{
    private const CATALOG = [
        ['name' => '总部驾驶舱', 'code' => 'ORG_DASHBOARD', 'type' => 1],
        ['name' => '总部诊所管理', 'code' => 'ORG_CLINIC_MANAGE', 'type' => 1],
        ['name' => '总部科室管理', 'code' => 'ORG_DEPARTMENT_MANAGE', 'type' => 1],
        ['name' => '总部员工管理', 'code' => 'ORG_EMPLOYEE_MANAGE', 'type' => 1],
        ['name' => '总部角色管理', 'code' => 'ORG_ROLE_MANAGE', 'type' => 1],
        ['name' => '总部医保管理', 'code' => 'ORG_MEDICARE_MANAGE', 'type' => 1],
        ['name' => '总部日志管理', 'code' => 'ORG_LOG_MANAGE', 'type' => 1],
        ['name' => '查看总部汇总', 'code' => 'ORG_DASHBOARD_VIEW', 'type' => 2],
        ['name' => '维护总部成员', 'code' => 'ORG_MEMBER_MANAGE', 'type' => 2],
        ['name' => '版本与服务', 'code' => 'ORG_COMMERCIAL', 'type' => 1],
        ['name' => '平台诊所管理', 'code' => 'PLATFORM_ORGANIZATIONS', 'type' => 1],
        ['name' => '平台概览', 'code' => 'PLATFORM_DASHBOARD_VIEW', 'type' => 1],
        ['name' => '维护诊所版本', 'code' => 'PLATFORM_SUBSCRIPTION_EDIT', 'type' => 2],
        ['name' => '管理诊所临时功能授权', 'code' => 'PLATFORM_FEATURE_GRANT', 'type' => 2],
        ['name' => '审核诊所申请', 'code' => 'PLATFORM_APPLICATION_REVIEW', 'type' => 2],
        ['name' => '停用或恢复组织', 'code' => 'PLATFORM_ORGANIZATION_STATUS', 'type' => 2],
        ['name' => '管理套餐价格', 'code' => 'PLATFORM_PLAN_MANAGE', 'type' => 1],
        ['name' => '审核升级申请', 'code' => 'PLATFORM_UPGRADE_REVIEW', 'type' => 1],
        ['name' => '查看平台订单', 'code' => 'PLATFORM_ORDER_VIEW', 'type' => 1],
        ['name' => '管理退款', 'code' => 'PLATFORM_REFUND_MANAGE', 'type' => 2],
        ['name' => '管理发票', 'code' => 'PLATFORM_INVOICE_MANAGE', 'type' => 1],
        ['name' => '管理优惠券', 'code' => 'PLATFORM_COUPON_MANAGE', 'type' => 1],
        ['name' => '客户成功管理', 'code' => 'PLATFORM_CUSTOMER_MANAGE', 'type' => 1],
        ['name' => '客户工单管理', 'code' => 'PLATFORM_TICKET_MANAGE', 'type' => 1],
        ['name' => '平台公告管理', 'code' => 'PLATFORM_ANNOUNCEMENT_MANAGE', 'type' => 1],
        ['name' => '平台安全审计', 'code' => 'PLATFORM_AUDIT_VIEW', 'type' => 1],
        ['name' => '系统健康状态', 'code' => 'PLATFORM_SYSTEM_HEALTH', 'type' => 1],
    ];

    private const ORGANIZATION_PERMISSION_CODES = [
        'CLINIC_MANAGE', 'CLINIC_LIST', 'CLINIC_CREATE', 'CLINIC_EDIT', 'CLINIC_VIEW',
        'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_CREATE', 'DEPARTMENT_EDIT', 'DEPARTMENT_DELETE', 'DEPARTMENT_VIEW',
        'EMPLOYEE_MANAGE', 'EMPLOYEE_LIST', 'EMPLOYEE_PERMISSION', 'EMPLOYEE_SCHEDULE', 'EMPLOYEE_SALARY', 'EMPLOYEE_SALARY_SET', 'EMPLOYEE_SALARY_PAY',
        'USER_MANAGE', 'USER_LIST', 'USER_CREATE', 'USER_EDIT', 'USER_VIEW', 'USER_DELETE', 'USER_RESET_PASSWORD', 'USER_TOGGLE_STATUS',
        'ROLE_MANAGE', 'ROLE_LIST', 'ROLE_CREATE', 'ROLE_EDIT', 'ROLE_VIEW', 'ROLE_DELETE', 'ROLE_ASSIGN_PERMISSION',
        'CONFIG_MANAGE', 'CONFIG_LIST', 'CONFIG_CREATE', 'CONFIG_DELETE',
        'MEDICARE_CONFIG', 'HEALTH_CARD_CONFIG',
        'LOG_MANAGE', 'LOG_OPERATION', 'LOG_EXPORT', 'LOG_VIEW',
    ];

    private const SHARED_DEPARTMENT_PERMISSION_CODES = [
        'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_CREATE',
        'DEPARTMENT_EDIT', 'DEPARTMENT_DELETE', 'DEPARTMENT_VIEW',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $this->ensureOrganizationRoles($now);

            foreach (self::CATALOG as $permission) {
                DB::table('permissions')->updateOrInsert(
                    ['code' => $permission['code']],
                    [
                        'name' => $permission['name'],
                        'parent_id' => 0,
                        'type' => $permission['type'],
                        'workspace_type' => str_starts_with($permission['code'], 'PLATFORM_') ? 'platform' : 'organization',
                        'feature_id' => DB::table('clinic_features')->where('code', str_starts_with($permission['code'], 'PLATFORM_') ? 'PLATFORM' : 'CORE')->value('id'),
                        'is_system' => 1,
                        'status' => 1,
                        'deleted_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            DB::table('permissions')
                ->where('code', 'DASHBOARD')
                ->update(['workspace_type' => 'both', 'is_system' => 1, 'status' => 1, 'updated_at' => $now]);
            DB::table('permissions')
                ->whereIn('code', self::ORGANIZATION_PERMISSION_CODES)
                ->update(['workspace_type' => 'organization', 'is_system' => 1, 'status' => 1, 'updated_at' => $now]);
            DB::table('permissions')
                ->whereIn('code', self::SHARED_DEPARTMENT_PERMISSION_CODES)
                ->update(['workspace_type' => 'both', 'is_system' => 1, 'status' => 1, 'updated_at' => $now]);

            $permissionIds = DB::table('permissions')
                ->whereIn('code', array_merge(
                    ['DASHBOARD'],
                    self::ORGANIZATION_PERMISSION_CODES,
                    array_column(self::CATALOG, 'code')
                ))
                ->where('workspace_type', '!=', 'platform')
                ->where('status', 1)
                ->pluck('id');

            DB::table('roles')
                ->where('scope_type', 'organization')
                ->whereIn('code', ['ORG_OWNER', 'ORG_ADMIN'])
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->each(function ($role) use ($permissionIds, $now) {
                    foreach ($permissionIds as $permissionId) {
                        DB::table('role_permissions')->updateOrInsert(
                            ['role_id' => $role->id, 'perm_id' => $permissionId],
                            [
                                'deleted_at' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]
                        );
                    }
                });
        });
    }

    private function ensureOrganizationRoles($now): void
    {
        $roleCatalog = [
            'ORG_OWNER' => ['name' => '总部负责人', 'description' => '总部唯一负责人，拥有总部治理权限'],
            'ORG_ADMIN' => ['name' => '总部管理员', 'description' => '总部管理员，按总部权限目录管理旗下诊所'],
        ];

        DB::table('organizations')->orderBy('id')->each(function ($organization) use ($roleCatalog, $now) {
            foreach ($roleCatalog as $code => $definition) {
                $roleId = DB::table('roles')
                    ->where('scope_type', 'organization')
                    ->where('organization_id', $organization->id)
                    ->where('code', $code)
                    ->value('id');

                $values = [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'scope_type' => 'organization',
                    'organization_id' => $organization->id,
                    'clinic_id' => null,
                    'is_system' => 1,
                    'is_assignable' => 0,
                    'status' => 1,
                    'deleted_at' => null,
                    'updated_at' => $now,
                ];

                if ($roleId) {
                    DB::table('roles')->where('id', $roleId)->update($values);
                } else {
                    $roleId = DB::table('roles')->insertGetId($values + [
                        'code' => $code,
                        'created_at' => $now,
                    ]);
                }

                DB::table('organization_members')
                    ->where('organization_id', $organization->id)
                    ->where('role_code', $code)
                    ->update(['role_id' => $roleId, 'updated_at' => $now]);
            }
        });
    }
}
