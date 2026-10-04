<?php

namespace Database\Seeders;

use App\Models\System\Permission;
use App\Models\System\Role;
use App\Models\System\RolePermission;
use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;

class RolePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $rolePermissions = [];
        $allClinicPermissionCodes = Permission::query()
            ->whereIn('workspace_type', ['clinic', 'both'])
            ->where('status', 1)
            ->whereNotIn('code', ['SUPER'])
            ->pluck('code')
            ->all();

        $rolePermissionMap = [
            // 诊所老板/经营者：看经营、报表、财务和关键业务概览，不做系统底层配置。
            'OWNER' => [
                'DASHBOARD',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_EXPORT',
                'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_VIEW', 'APPOINTMENT_STATISTICS',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_VIEW',
                'DIAGNOSIS_MANAGE', 'DIAGNOSIS_LIST', 'DIAGNOSIS_VIEW',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_VIEW',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW', 'DRUG_CATEGORY', 'DRUG_BATCH', 'DRUG_ARCHIVE', 'DRUG_GSP',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_CHECK', 'STOCK_ALERT',
                'INVENTORY_OVERVIEW', 'INVENTORY_RECEIPT', 'INVENTORY_ISSUE', 'INVENTORY_DAMAGE',
                'INVENTORY_DAMAGE_APPROVE', 'INVENTORY_COUNT', 'INVENTORY_COUNT_APPROVE', 'INVENTORY_TRACE',
                'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT', 'INVENTORY_SETTLEMENT_PAY', 'INVENTORY_NHSA_CATALOG',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST',
                'FEE_MANAGE', 'FEE_LIST',
                'SETTLEMENT_MANAGE', 'SETTLEMENT_LIST', 'SETTLEMENT_PRINT',
                'REPORT_MANAGE', 'REPORT_DRUG_SALES', 'REPORT_STOCK_ALERT', 'REPORT_PATIENT_GROWTH',
                'REPORT_DISEASE_DISTRIBUTION', 'REPORT_REVENUE', 'REPORT_CLINIC_COMPARISON',
                'REPORT_DOCTOR_VISIT', 'REPORT_DEPARTMENT_VISIT', 'BORDEREAUX',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'CLINIC_MANAGE', 'CLINIC_LIST', 'CLINIC_VIEW',
                'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'EMPLOYEE_MANAGE', 'EMPLOYEE_LIST', 'EMPLOYEE_SCHEDULE', 'EMPLOYEE_SALARY',
                'LOG_MANAGE', 'LOG_OPERATION',
            ],

            // 诊所管理员：单店运营配置第一责任人，默认拥有除平台超级权限外的全量诊所权限。
            'ADMIN' => $allClinicPermissionCodes,

            // 单人诊所负责人兼医生：医生身份 + 本门店全量管理权限。
            'DOCTOR_ADMIN' => $allClinicPermissionCodes,

            // 医生：接诊、病历、诊断、处方和必要的患者资料。
            'DOCTOR' => [
                'DASHBOARD',
                'DOCTOR_SCHEDULE',
                'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'OUTPATIENT_MANAGE', 'OUTPATIENT', 'QUICK_ADMISSION',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_CREATE', 'PATIENT_EDIT', 'PATIENT_VIEW',
                'PATIENT_CENTER', 'PATIENT_CENTER_CREATE', 'PATIENT_CENTER_EDIT', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_VIEW',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_CREATE', 'VISIT_EDIT', 'VISIT_VIEW',
                'DIAGNOSIS_MANAGE', 'DIAGNOSIS_LIST', 'DIAGNOSIS_CREATE', 'DIAGNOSIS_EDIT', 'DIAGNOSIS_VIEW', 'DIAGNOSIS_ARCHIVE',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_CREATE', 'PRESCRIPTION_VIEW', 'PRESCRIPTION_AUDIT', 'PRESCRIPTION_INVALIDATE',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW', 'DRUG_CATEGORY', 'DRUG_BATCH', 'DRUG_ARCHIVE',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST', 'DRUG_APPLY_CREATE',
                'FEE_MANAGE', 'FEE_LIST', 'FEE_CREATE',
                'REPORT_MANAGE', 'REPORT_PATIENT_GROWTH', 'REPORT_DISEASE_DISTRIBUTION', 'REPORT_DOCTOR_VISIT',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 中医医生：继承医生类权限，额外覆盖中医诊疗使用场景；业务代码通过 DOCTOR_ 前缀兼容 hasRole('DOCTOR')。
            'DOCTOR_TCM' => [
                'DASHBOARD',
                'DOCTOR_SCHEDULE',
                'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'OUTPATIENT_MANAGE', 'OUTPATIENT', 'QUICK_ADMISSION',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_CREATE', 'PATIENT_EDIT', 'PATIENT_VIEW',
                'PATIENT_CENTER', 'PATIENT_CENTER_CREATE', 'PATIENT_CENTER_EDIT', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_VIEW',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_CREATE', 'VISIT_EDIT', 'VISIT_VIEW',
                'DIAGNOSIS_MANAGE', 'DIAGNOSIS_LIST', 'DIAGNOSIS_CREATE', 'DIAGNOSIS_EDIT', 'DIAGNOSIS_VIEW', 'DIAGNOSIS_ARCHIVE',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_CREATE', 'PRESCRIPTION_VIEW', 'PRESCRIPTION_AUDIT', 'PRESCRIPTION_INVALIDATE',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW', 'DRUG_CATEGORY', 'DRUG_BATCH', 'DRUG_ARCHIVE',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST', 'DRUG_APPLY_CREATE',
                'FEE_MANAGE', 'FEE_LIST', 'FEE_CREATE',
                'REPORT_MANAGE', 'REPORT_PATIENT_GROWTH', 'REPORT_DISEASE_DISTRIBUTION', 'REPORT_DOCTOR_VISIT',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 护士/治疗师：执行站、护理记录和必要的患者查看。
            'NURSE' => [
                'DASHBOARD',
                'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'OUTPATIENT_MANAGE', 'OUTPATIENT',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST', 'QUEUE_MANAGE',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_VIEW',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_VIEW', 'NURSING_RECORD',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_VIEW',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_IN_CREATE', 'STOCK_OUT_CREATE',
                'INVENTORY_OVERVIEW', 'INVENTORY_ISSUE',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST', 'DRUG_APPLY_CREATE',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 前台/导诊：建档、预约、挂号、叫号、接待和基础收费入口。
            'RECEPTIONIST' => [
                'DASHBOARD',
                'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_CREATE', 'PATIENT_EDIT', 'PATIENT_VIEW',
                'PATIENT_CENTER', 'PATIENT_CENTER_CREATE', 'PATIENT_CENTER_EDIT', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST', 'REGISTER_CREATE', 'REGISTER_CANCEL', 'QUEUE_MANAGE',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_CREATE', 'APPOINTMENT_EDIT', 'APPOINTMENT_VIEW', 'APPOINTMENT_CANCEL',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_CREATE', 'VISIT_VIEW',
                'FEE_MANAGE', 'FEE_LIST', 'FEE_CREATE',
                'SETTLEMENT_MANAGE', 'SETTLEMENT_LIST', 'SETTLEMENT_CASH', 'SETTLEMENT_INSURANCE', 'SETTLEMENT_ONLINE', 'SETTLEMENT_PRINT',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 收银/财务：收费、结算、退费、对账、发票和财务报表。
            'FINANCE' => [
                'DASHBOARD',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_VISIT',
                'FEE_MANAGE', 'FEE_LIST', 'FEE_CREATE', 'FEE_EDIT', 'FEE_DISCOUNT',
                'SETTLEMENT_MANAGE', 'SETTLEMENT_LIST', 'SETTLEMENT_CASH', 'SETTLEMENT_INSURANCE', 'SETTLEMENT_ONLINE', 'SETTLEMENT_PRINT',
                'INVENTORY_OVERVIEW', 'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT', 'INVENTORY_SETTLEMENT_PAY',
                'REPORT_MANAGE', 'REPORT_REVENUE', 'REPORT_CLINIC_COMPARISON', 'REPORT_DRUG_SALES', 'REPORT_PATIENT_GROWTH', 'BORDEREAUX',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'LOG_MANAGE', 'LOG_OPERATION',
            ],

            // 药剂师/药房管理员：审方、发药、退药、药品库存、效期和追溯。
            'PHARMACIST' => [
                'DASHBOARD',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_VISIT',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_VIEW', 'PRESCRIPTION_AUDIT',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_CREATE', 'DRUG_EDIT', 'DRUG_VIEW', 'DRUG_ONLINE', 'DRUG_OFFLINE',
                'DRUG_CATEGORY', 'DRUG_CATEGORY_CREATE', 'DRUG_CATEGORY_VIEW', 'DRUG_CATEGORY_EDIT',
                'DRUG_BATCH', 'DRUG_ARCHIVE', 'DRUG_GSP',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_CHECK',
                'STOCK_IN_CREATE', 'STOCK_OUT_CREATE', 'STOCK_CHECK_CREATE', 'STOCK_CHECK_AUDIT', 'STOCK_ALERT',
                'INVENTORY_OVERVIEW', 'INVENTORY_RECEIPT', 'INVENTORY_ISSUE', 'INVENTORY_DAMAGE',
                'INVENTORY_DAMAGE_APPROVE', 'INVENTORY_COUNT', 'INVENTORY_COUNT_APPROVE', 'INVENTORY_TRACE',
                'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT', 'INVENTORY_NHSA_CATALOG',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST', 'DRUG_APPLY_AUDIT',
                'REPORT_MANAGE', 'REPORT_DRUG_SALES', 'REPORT_STOCK_ALERT',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 库管/采购：偏后勤库存，不处理临床病历。
            'STOCK_MANAGER' => [
                'DASHBOARD',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_CREATE', 'DRUG_EDIT', 'DRUG_VIEW',
                'DRUG_CATEGORY', 'DRUG_CATEGORY_CREATE', 'DRUG_CATEGORY_VIEW', 'DRUG_CATEGORY_EDIT',
                'DRUG_BATCH', 'DRUG_ARCHIVE', 'DRUG_GSP',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_CHECK',
                'STOCK_IN_CREATE', 'STOCK_OUT_CREATE', 'STOCK_CHECK_CREATE', 'STOCK_CHECK_AUDIT', 'STOCK_ALERT',
                'INVENTORY_OVERVIEW', 'INVENTORY_RECEIPT', 'INVENTORY_ISSUE', 'INVENTORY_DAMAGE',
                'INVENTORY_COUNT', 'INVENTORY_TRACE', 'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT',
                'DRUG_APPLY_MANAGE', 'DRUG_APPLY_LIST', 'DRUG_APPLY_AUDIT',
                'REPORT_MANAGE', 'REPORT_DRUG_SALES', 'REPORT_STOCK_ALERT',
                'MESSAGE_MANAGE', 'MESSAGE_LIST',
            ],

            // 运营/客服：患者标签、随访、会员营销和通知触达，当前系统先映射到患者/消息/报表能力。
            'OPERATOR' => [
                'DASHBOARD',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_CREATE', 'PATIENT_EDIT', 'PATIENT_VIEW', 'PATIENT_EXPORT',
                'PATIENT_CENTER', 'PATIENT_CENTER_CREATE', 'PATIENT_CENTER_EDIT', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_CREATE', 'APPOINTMENT_EDIT', 'APPOINTMENT_VIEW', 'APPOINTMENT_CANCEL',
                'MESSAGE_MANAGE', 'MESSAGE_LIST', 'MESSAGE_SEND',
                'REPORT_MANAGE', 'REPORT_PATIENT_GROWTH', 'REPORT_DISEASE_DISTRIBUTION',
                'IMAGE_MANAGE', 'IMAGE_UPLOAD',
            ],

            // 连锁总部管理员：多门店汇总、统一配置和跨店报表；单店业务操作仍应按门店授权。
            'CHAIN_ADMIN' => [
                'DASHBOARD',
                'CLINIC_MANAGE', 'CLINIC_LIST', 'CLINIC_CREATE', 'CLINIC_EDIT', 'CLINIC_VIEW',
                'DEPARTMENT_MANAGE', 'DEPARTMENT_LIST', 'DEPARTMENT_VIEW',
                'EMPLOYEE_MANAGE', 'EMPLOYEE_LIST', 'EMPLOYEE_SCHEDULE',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_VISIT',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW', 'DRUG_CATEGORY', 'DRUG_BATCH', 'DRUG_ARCHIVE',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_CHECK', 'STOCK_ALERT',
                'INVENTORY_OVERVIEW', 'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT',
                'FEE_MANAGE', 'FEE_LIST',
                'SETTLEMENT_MANAGE', 'SETTLEMENT_LIST',
                'REPORT_MANAGE', 'REPORT_DRUG_SALES', 'REPORT_STOCK_ALERT', 'REPORT_PATIENT_GROWTH',
                'REPORT_DISEASE_DISTRIBUTION', 'REPORT_REVENUE', 'REPORT_CLINIC_COMPARISON',
                'REPORT_DOCTOR_VISIT', 'REPORT_DEPARTMENT_VISIT', 'BORDEREAUX',
                'MESSAGE_MANAGE', 'MESSAGE_LIST', 'MESSAGE_SEND',
            ],

            // 审计/合规员：查看、审核和追溯为主。
            'COMPLIANCE' => [
                'DASHBOARD',
                'PATIENT_MANAGE', 'PATIENT_LIST', 'PATIENT_VIEW', 'PATIENT_VISIT',
                'REGISTER_MANAGE', 'REGISTER_LIST',
                'APPOINTMENT_MANAGE', 'APPOINTMENT_LIST', 'APPOINTMENT_VIEW',
                'VISIT_MANAGE', 'VISIT_LIST', 'VISIT_VIEW',
                'DIAGNOSIS_MANAGE', 'DIAGNOSIS_LIST', 'DIAGNOSIS_VIEW', 'DIAGNOSIS_ARCHIVE',
                'PRESCRIPTION_MANAGE', 'PRESCRIPTION_LIST', 'PRESCRIPTION_VIEW', 'PRESCRIPTION_AUDIT',
                'DRUG_MANAGE', 'DRUG_LIST', 'DRUG_VIEW', 'DRUG_GSP',
                'STOCK_MANAGE', 'STOCK_IN', 'STOCK_OUT', 'STOCK_CHECK', 'STOCK_ALERT',
                'INVENTORY_OVERVIEW', 'INVENTORY_DAMAGE', 'INVENTORY_DAMAGE_APPROVE', 'INVENTORY_COUNT',
                'INVENTORY_COUNT_APPROVE', 'INVENTORY_TRACE', 'INVENTORY_SUPPLIER', 'INVENTORY_SETTLEMENT',
                'INVENTORY_NHSA_CATALOG',
                'FEE_MANAGE', 'FEE_LIST',
                'SETTLEMENT_MANAGE', 'SETTLEMENT_LIST', 'SETTLEMENT_PRINT',
                'REPORT_MANAGE', 'REPORT_DRUG_SALES', 'REPORT_STOCK_ALERT', 'REPORT_PATIENT_GROWTH',
                'REPORT_DISEASE_DISTRIBUTION', 'REPORT_REVENUE', 'REPORT_CLINIC_COMPARISON',
                'REPORT_DOCTOR_VISIT', 'REPORT_DEPARTMENT_VISIT', 'BORDEREAUX',
                'MEDICARE_CONFIG', 'HEALTH_CARD_CONFIG',
                'LOG_MANAGE', 'LOG_OPERATION', 'LOG_VIEW', 'LOG_EXPORT',
            ],
        ];

        // 四类默认门店身份：合并重复岗位，并为单人诊所医生补齐收费发药闭环。
        $rolePermissionMap['DOCTOR'] = array_values(array_unique(array_merge(
            $rolePermissionMap['DOCTOR'],
            ['SETTLEMENT_MANAGE', 'SETTLEMENT_LIST', 'SETTLEMENT_CASH', 'SETTLEMENT_ONLINE', 'SETTLEMENT_PRINT']
        )));
        $rolePermissionMap['RECEPTIONIST'] = array_values(array_unique(array_merge($rolePermissionMap['RECEPTIONIST'], $rolePermissionMap['FINANCE'])));
        $rolePermissionMap['PHARMACIST'] = array_values(array_unique(array_merge($rolePermissionMap['PHARMACIST'], $rolePermissionMap['STOCK_MANAGER'])));
        $organizationPermissionCodes = Permission::query()
            ->whereIn('workspace_type', ['organization', 'both'])
            ->where('code', '!=', 'SUPER')
            ->pluck('code')
            ->all();
        $rolePermissionMap['ORG_ADMIN'] = $organizationPermissionCodes;
        $rolePermissionMap['ORG_OWNER'] = $organizationPermissionCodes;

        foreach ($rolePermissionMap as $roleCode => $permCodes) {
            // 角色按诊所复制，同一 code 可能对应多条记录。
            // 不能只取 first()，否则只有第一家诊所能获得权限。
            Role::query()->where('code', $roleCode)->get()->each(function (Role $role) use (
                &$rolePermissions,
                $permCodes,
                $now
            ) {
                $this->bindPermissions($rolePermissions, $role->id, $permCodes, $now);
            });
        }

        if (! empty($rolePermissions)) {
            RolePermission::upsert(
                $rolePermissions,
                ['role_id', 'perm_id'],
                ['deleted_at', 'updated_at']
            );
        }
        app(SoleDoctorOwnershipService::class)->syncAll();
    }

    /**
     * 绑定权限到角色。
     */
    private function bindPermissions(
        array &$rolePermissions,
        int $roleId,
        array $permCodes,
        $now
    ): void {
        $permIdsByCode = Permission::whereIn('code', array_values(array_unique($permCodes)))
            ->where('status', 1)
            ->pluck('id', 'code');

        foreach (array_unique($permCodes) as $code) {
            $permId = $permIdsByCode[$code] ?? null;
            if (! $permId) {
                continue;
            }

            $rolePermissions[] = [
                'role_id' => $roleId,
                'perm_id' => $permId,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
    }
}
