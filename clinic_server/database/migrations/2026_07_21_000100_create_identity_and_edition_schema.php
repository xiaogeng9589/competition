<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable()->change();
        });

        Schema::create('clinic_editions', function (Blueprint $table) {
            $table->id()->comment('诊所版本 ID');
            $table->string('code', 32)->unique()->comment('版本编码');
            $table->string('name', 50)->comment('版本名称');
            $table->unsignedInteger('default_max_clinics')->default(1)->comment('默认门店上限');
            $table->tinyInteger('status')->default(1)->comment('状态：1 启用，0 停用');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clinic_features', function (Blueprint $table) {
            $table->id()->comment('功能 ID');
            $table->string('code', 50)->unique()->comment('功能编码');
            $table->string('name', 50)->comment('功能名称');
            $table->string('workspace_type', 20)->comment('适用空间：platform/organization/clinic/both');
            $table->tinyInteger('status')->default(1)->comment('状态：1 启用，0 停用');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clinic_edition_features', function (Blueprint $table) {
            $table->id()->comment('版本功能关系 ID');
            $table->foreignId('edition_id')->constrained('clinic_editions')->cascadeOnDelete()->comment('版本 ID');
            $table->foreignId('feature_id')->constrained('clinic_features')->cascadeOnDelete()->comment('功能 ID');
            $table->timestamps();
            $table->unique(['edition_id', 'feature_id'], 'uk_edition_features');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('primary_clinic_id')->nullable()->after('owner_user_id')->constrained('clinic_infos')->nullOnDelete()->comment('主门店 ID');
        });

        Schema::create('organization_subscriptions', function (Blueprint $table) {
            $table->id()->comment('组织版本授权 ID');
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('edition_id')->constrained('clinic_editions')->restrictOnDelete()->comment('版本 ID');
            $table->unsignedInteger('max_clinics')->default(1)->comment('授权门店上限');
            $table->dateTime('starts_at')->nullable()->comment('授权开始时间');
            $table->dateTime('expires_at')->nullable()->comment('授权到期时间，空表示永久');
            $table->tinyInteger('status')->default(1)->comment('状态：1 生效，0 暂停');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete()->comment('授权超级管理员 ID');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'expires_at'], 'idx_org_subscriptions_status_expiry');
        });

        Schema::create('clinic_registration_applications', function (Blueprint $table) {
            $table->id()->comment('诊所开户注册申请 ID');
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete()->comment('申请账号 ID');
            $table->string('clinic_name', 100)->comment('拟开诊所名称');
            $table->string('clinic_phone', 20)->comment('诊所联系电话');
            $table->string('clinic_address', 500)->comment('诊所地址');
            $table->tinyInteger('status')->default(0)->comment('审核状态：0 待审核，1 通过，2 驳回');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->comment('审核人 ID');
            $table->dateTime('reviewed_at')->nullable()->comment('审核时间');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'created_at'], 'idx_clinic_applications_status');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('is_assignable')->default(true)->after('is_system')->comment('是否可分配给门店成员');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->foreignId('feature_id')->nullable()->after('workspace_type')->constrained('clinic_features')->nullOnDelete()->comment('所属版本功能 ID');
        });

        $this->seedEditionsAndFeatures();
        $this->backfillSubscriptions();
        $this->normalizeRoles();

        if (Schema::hasColumn('role_permissions', 'clinic_id')) {
            Schema::table('role_permissions', fn (Blueprint $table) => $table->dropColumn('clinic_id'));
        }
    }

    private function seedEditionsAndFeatures(): void
    {
        $now = now();
        $editions = [
            'SOLO' => ['name' => '单人版', 'default_max_clinics' => 1],
            'MULTI_CLINIC' => ['name' => '多门店版', 'default_max_clinics' => 5],
        ];
        foreach ($editions as $code => $edition) {
            DB::table('clinic_editions')->insert([
                'code' => $code,
                'name' => $edition['name'],
                'default_max_clinics' => $edition['default_max_clinics'],
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $features = [
            'CORE' => ['基础工作台', 'both'],
            'PATIENT' => ['患者管理', 'clinic'],
            'CLINICAL' => ['诊疗业务', 'clinic'],
            'PHARMACY' => ['药房管理', 'clinic'],
            'INVENTORY' => ['库存管理', 'both'],
            'FINANCE' => ['收费财务', 'both'],
            'REPORTS' => ['经营报表', 'both'],
            'WORKFORCE' => ['人员与身份', 'organization'],
            'SETTINGS' => ['诊所配置', 'organization'],
            'AUDIT' => ['日志审计', 'organization'],
            'MULTI_CLINIC' => ['多门店管理', 'organization'],
            'PLATFORM' => ['平台管理', 'platform'],
        ];
        foreach ($features as $code => [$name, $workspaceType]) {
            DB::table('clinic_features')->insert([
                'code' => $code,
                'name' => $name,
                'workspace_type' => $workspaceType,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $featureIds = DB::table('clinic_features')->pluck('id', 'code');
        $editionIds = DB::table('clinic_editions')->pluck('id', 'code');
        $soloFeatures = ['CORE', 'PATIENT', 'CLINICAL', 'PHARMACY', 'INVENTORY', 'FINANCE', 'REPORTS', 'WORKFORCE', 'SETTINGS', 'AUDIT'];
        foreach ($soloFeatures as $featureCode) {
            DB::table('clinic_edition_features')->insert([
                'edition_id' => $editionIds['SOLO'],
                'feature_id' => $featureIds[$featureCode],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        foreach ([...$soloFeatures, 'MULTI_CLINIC'] as $featureCode) {
            DB::table('clinic_edition_features')->insert([
                'edition_id' => $editionIds['MULTI_CLINIC'],
                'feature_id' => $featureIds[$featureCode],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionFeatureMap = [
            'PATIENT' => ['PATIENT_', 'REGISTER_', 'APPOINTMENT_', 'QUEUE_', 'VISIT_'],
            'CLINICAL' => ['OUTPATIENT', 'DIAGNOSIS_', 'PRESCRIPTION_', 'EXAMINATION_', 'NURSING_', 'AI_'],
            'PHARMACY' => ['DRUG_', 'STOCK_', 'MEDICINE_'],
            'INVENTORY' => ['INVENTORY_'],
            'FINANCE' => ['FEE_', 'SETTLEMENT_', 'REFUND_', 'BORDEREAUX'],
            'REPORTS' => ['REPORT_'],
            'WORKFORCE' => ['EMPLOYEE_', 'USER_', 'ROLE_', 'ORG_MEMBER_'],
            'SETTINGS' => ['CLINIC_', 'DEPARTMENT_', 'CONFIG_', 'MEDICARE_', 'HEALTH_CARD_'],
            'AUDIT' => ['LOG_'],
            'MULTI_CLINIC' => ['ORG_DASHBOARD', 'ORG_CLINIC_', 'ORG_DEPARTMENT_', 'ORG_EMPLOYEE_', 'ORG_ROLE_', 'ORG_MEDICARE_', 'ORG_LOG_'],
            'PLATFORM' => ['SUPER', 'PLATFORM_'],
        ];
        foreach (DB::table('permissions')->select('id', 'code')->get() as $permission) {
            $featureCode = 'CORE';
            foreach ($permissionFeatureMap as $candidate => $prefixes) {
                if (collect($prefixes)->contains(fn (string $prefix) => str_starts_with($permission->code, $prefix))) {
                    $featureCode = $candidate;
                    break;
                }
            }
            DB::table('permissions')->where('id', $permission->id)->update(['feature_id' => $featureIds[$featureCode]]);
        }
    }

    private function backfillSubscriptions(): void
    {
        $now = now();
        $editionIds = DB::table('clinic_editions')->pluck('id', 'code');
        DB::table('organizations')->orderBy('id')->each(function ($organization) use ($editionIds, $now) {
            $clinicIds = DB::table('clinic_infos')->where('organization_id', $organization->id)->whereNull('deleted_at')->orderBy('id')->pluck('id');
            $count = $clinicIds->count();
            $editionCode = $count > 1 ? 'MULTI_CLINIC' : 'SOLO';
            $maxClinics = max($count, $editionCode === 'SOLO' ? 1 : (int) $organization->max_clinics);
            DB::table('organizations')->where('id', $organization->id)->update([
                'primary_clinic_id' => $clinicIds->first(),
                'max_clinics' => $maxClinics,
                'updated_at' => $now,
            ]);
            DB::table('organization_subscriptions')->insert([
                'organization_id' => $organization->id,
                'edition_id' => $editionIds[$editionCode],
                'max_clinics' => $maxClinics,
                'starts_at' => $now,
                'expires_at' => null,
                'status' => 1,
                'granted_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    private function normalizeRoles(): void
    {
        $defaultCodes = ['DOCTOR', 'NURSE', 'RECEPTIONIST', 'PHARMACIST'];
        DB::table('roles')->update(['is_assignable' => 0]);
        DB::table('roles')
            ->where('scope_type', 'clinic')
            ->whereIn('code', $defaultCodes)
            ->whereNull('organization_id')
            ->whereNull('clinic_id')
            ->update(['is_assignable' => 1, 'status' => 1]);

        foreach ($defaultCodes as $code) {
            $globalRoleId = DB::table('roles')
                ->where('code', $code)
                ->whereNull('organization_id')
                ->whereNull('clinic_id')
                ->whereNull('deleted_at')
                ->value('id');
            if ($globalRoleId) {
                $duplicateIds = DB::table('roles')->where('code', $code)->where('id', '!=', $globalRoleId)->pluck('id');
                DB::table('user_clinics')->whereIn('role_id', $duplicateIds)->update(['role_id' => $globalRoleId]);
                DB::table('roles')->whereIn('id', $duplicateIds)->update(['status' => 0, 'is_assignable' => 0]);
            }
        }

        $mappings = [
            'DOCTOR_ADMIN' => 'DOCTOR',
            'DOCTOR_TCM' => 'DOCTOR',
            'FINANCE' => 'RECEPTIONIST',
            'STOCK_MANAGER' => 'PHARMACIST',
            'EXAM_TECH' => 'NURSE',
        ];
        foreach ($mappings as $sourceCode => $targetCode) {
            $sourceRoles = DB::table('roles')->where('code', $sourceCode)->whereNull('deleted_at')->get();
            foreach ($sourceRoles as $sourceRole) {
                $targetRoleId = DB::table('roles')
                    ->where('code', $targetCode)
                    ->whereNull('organization_id')
                    ->whereNull('clinic_id')
                    ->whereNull('deleted_at')
                    ->value('id');
                if ($targetRoleId) {
                    DB::table('user_clinics')->where('role_id', $sourceRole->id)->update(['role_id' => $targetRoleId]);
                }
            }
        }

        $assignedRoleIds = DB::table('user_clinics')->whereNull('deleted_at')->pluck('role_id')->unique();
        DB::table('roles')
            ->where('scope_type', 'clinic')
            ->where('is_system', 0)
            ->whereIn('id', $assignedRoleIds)
            ->update(['status' => 1, 'is_assignable' => 1]);
        DB::table('roles')
            ->where('scope_type', 'clinic')
            ->whereNotIn('code', $defaultCodes)
            ->whereNotIn('id', $assignedRoleIds)
            ->update(['status' => 0, 'is_assignable' => 0]);
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropForeign(['feature_id']);
            $table->dropColumn('feature_id');
        });
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn('is_assignable'));
        Schema::dropIfExists('clinic_registration_applications');
        Schema::dropIfExists('organization_subscriptions');
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['primary_clinic_id']);
            $table->dropColumn('primary_clinic_id');
        });
        Schema::dropIfExists('clinic_edition_features');
        Schema::dropIfExists('clinic_features');
        Schema::dropIfExists('clinic_editions');
        // 兼容字段可能已包含待审核账号，回滚时不强制恢复非空约束。
    }
};
