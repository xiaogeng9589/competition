<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertPreconditions();

        Schema::create('organizations', function (Blueprint $table) {
            $table->id()->comment('总部组织 ID');
            $table->string('name', 100)->comment('总部名称');
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete()->comment('总部负责人用户 ID');
            $table->unsignedInteger('max_clinics')->default(1)->comment('允许创建的诊所数，首期固定为 1');
            $table->tinyInteger('status')->default(1)->comment('状态：1 启用，0 停用');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
            $table->index(['status', 'deleted_at'], 'idx_organizations_status');
        });

        Schema::create('organization_members', function (Blueprint $table) {
            $table->id()->comment('总部成员关系 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('总部组织 ID');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('用户 ID');
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete()->comment('总部上下文角色 ID');
            $table->string('role_code', 32)->default('ORG_ADMIN')->comment('总部角色：ORG_OWNER/ORG_ADMIN');
            $table->tinyInteger('status')->default(1)->comment('状态：1 启用，0 停用');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
            $table->unique(['organization_id', 'user_id'], 'uk_org_members_org_user');
            $table->index(['user_id', 'status'], 'idx_org_members_user_status');
        });

        Schema::table('clinic_infos', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->restrictOnDelete()->comment('所属总部组织 ID');
            $table->index(['organization_id', 'status'], 'idx_clinics_org_status');
        });

        Schema::table('user_clinics', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('clinic_id')->constrained('roles')->restrictOnDelete()->comment('用户在该诊所的岗位角色 ID');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->string('scope_type', 20)->default('clinic')->after('code')->comment('角色范围：platform/organization/clinic');
            $table->foreignId('organization_id')->nullable()->after('scope_type')->constrained('organizations')->cascadeOnDelete()->comment('总部角色所属组织 ID');
            $table->boolean('is_system')->default(false)->after('description')->comment('是否平台内置角色');
            $table->tinyInteger('status')->default(1)->after('is_system')->comment('状态：1 启用，0 停用');
            $table->index(['scope_type', 'organization_id', 'status'], 'idx_roles_scope_org_status');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('workspace_type', 20)->default('clinic')->after('type')->comment('适用空间：platform/organization/clinic/both');
            $table->boolean('is_system')->default(true)->after('workspace_type')->comment('平台权限目录项，不允许租户修改');
            $table->tinyInteger('status')->default(1)->after('is_system')->comment('状态：1 启用，0 停用');
            $table->index(['workspace_type', 'status'], 'idx_permissions_workspace_status');
        });

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->integer('clinic_id')->nullable()->change();
        });

        Schema::table('operation_logs', function (Blueprint $table) {
            $table->integer('clinic_id')->nullable()->change();
            $table->string('workspace_type', 20)->nullable()->after('clinic_id')->comment('操作时工作空间类型');
            $table->unsignedBigInteger('workspace_id')->nullable()->after('workspace_type')->comment('操作时工作空间 ID');
            $table->foreignId('organization_id')->nullable()->after('workspace_id')->constrained('organizations')->nullOnDelete()->comment('操作时总部组织 ID');
            $table->string('context_role_code', 50)->nullable()->after('organization_id')->comment('操作时上下文角色编码');
            $table->index(['workspace_type', 'workspace_id', 'operation_time'], 'idx_logs_workspace_time');
        });

        $this->backfillOrganizations();
        $this->normalizeRolePermissions();
        $this->enforceConstraints();
    }

    private function assertPreconditions(): void
    {
        foreach (['users', 'clinic_infos', 'user_clinics', 'roles', 'permissions', 'role_permissions', 'operation_logs'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Workspace migration requires the {$table} table.");
            }
        }

        $orphanRolePermissions = DB::table('role_permissions as rp')
            ->leftJoin('roles as r', 'r.id', '=', 'rp.role_id')
            ->leftJoin('permissions as p', 'p.id', '=', 'rp.perm_id')
            ->where(fn ($query) => $query->whereNull('r.id')->orWhereNull('p.id'))
            ->exists();

        if ($orphanRolePermissions) {
            throw new RuntimeException('role_permissions contains orphan rows; repair them before running the workspace migration.');
        }
    }

    private function backfillOrganizations(): void
    {
        $now = now();

        DB::table('roles')->where('code', 'SUPER')->update([
            'scope_type' => 'platform',
            'is_system' => 1,
            'status' => 1,
        ]);

        DB::table('roles')->where('code', '!=', 'SUPER')->update([
            'scope_type' => 'clinic',
            'status' => 1,
        ]);

        DB::table('clinic_infos')->whereNull('organization_id')->orderBy('id')->each(function ($clinic) use ($now) {
            $ownerId = $this->resolveOwnerId($clinic);
            $organizationId = DB::table('organizations')->insertGetId([
                'name' => $clinic->name.'总部',
                'owner_user_id' => $ownerId,
                'max_clinics' => 1,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $clinicUpdate = ['organization_id' => $organizationId];
            if ($ownerId && (int) $clinic->principal_id !== $ownerId && ! $this->isActiveClinicMember((int) $clinic->principal_id, (int) $clinic->id)) {
                $clinicUpdate['principal_id'] = $ownerId;
            }
            DB::table('clinic_infos')->where('id', $clinic->id)->update($clinicUpdate);

            $ownerRoleId = $this->createOrganizationRole($organizationId, 'ORG_OWNER', '总部负责人', $now);
            $this->createOrganizationRole($organizationId, 'ORG_ADMIN', '总部管理员', $now);

            if ($ownerId) {
                DB::table('organization_members')->insert([
                    'organization_id' => $organizationId,
                    'user_id' => $ownerId,
                    'role_id' => $ownerRoleId,
                    'role_code' => 'ORG_OWNER',
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $doctorRoleId = $this->findRoleForClinic('DOCTOR', (int) $clinic->id);
                if ($doctorRoleId) {
                    $this->upsertClinicMembership($ownerId, (int) $clinic->id, $doctorRoleId, true, $now);
                }
            }
        });

        DB::table('user_clinics')->whereNull('role_id')->orderBy('id')->each(function ($membership) {
            $roleId = DB::table('users')->where('id', $membership->user_id)->value('role_id');
            $roleId = $this->resolveClinicRoleId((int) $roleId, (int) $membership->clinic_id);
            if ($roleId) {
                DB::table('user_clinics')->where('id', $membership->id)->update(['role_id' => $roleId]);
            }
        });

        DB::table('users')->whereNotNull('clinic_id')->orderBy('id')->each(function ($user) use ($now) {
            $roleId = $this->isOrganizationOwnerForClinic((int) $user->id, (int) $user->clinic_id)
                ? $this->findRoleForClinic('DOCTOR', (int) $user->clinic_id)
                : $this->resolveClinicRoleId((int) $user->role_id, (int) $user->clinic_id);
            if ($roleId) {
                $this->upsertClinicMembership((int) $user->id, (int) $user->clinic_id, $roleId, true, $now);
            }
        });

        DB::table('operation_logs as logs')
            ->join('clinic_infos as clinics', 'clinics.id', '=', 'logs.clinic_id')
            ->whereNull('logs.workspace_type')
            ->update([
                'logs.workspace_type' => 'clinic',
                'logs.workspace_id' => DB::raw('logs.clinic_id'),
                'logs.organization_id' => DB::raw('clinics.organization_id'),
            ]);

        // 旧实现用 0 表示“无诊所”。工作空间模型中总部/平台日志必须使用 NULL，
        // 避免 0 被误认为真实 clinic_id 或绕过后续数据隔离判断。
        DB::table('operation_logs')->where('clinic_id', '<=', 0)->update(['clinic_id' => null]);
    }

    private function resolveOwnerId(object $clinic): ?int
    {
        $clinicId = (int) $clinic->id;
        $principalId = (int) ($clinic->principal_id ?? 0);

        if ($principalId > 0 && $this->isActiveClinicMember($principalId, $clinicId)) {
            return $principalId;
        }

        $candidates = DB::table('users as users')
            ->leftJoin('user_clinics as memberships', function ($join) use ($clinicId) {
                $join->on('memberships.user_id', '=', 'users.id')
                    ->where('memberships.clinic_id', '=', $clinicId)
                    ->where('memberships.status', '=', 1)
                    ->whereNull('memberships.deleted_at');
            })
            ->leftJoin('roles as roles', 'roles.id', '=', 'users.role_id')
            ->where('users.status', 1)
            ->whereNull('users.deleted_at')
            ->where(fn ($query) => $query->where('users.clinic_id', $clinicId)->orWhereNotNull('memberships.id'))
            ->select('users.id', 'roles.code')
            ->orderByRaw("CASE roles.code WHEN 'DOCTOR_ADMIN' THEN 1 WHEN 'ADMIN' THEN 2 WHEN 'DOCTOR' THEN 3 ELSE 4 END")
            ->orderBy('users.id')
            ->first();

        return $candidates ? (int) $candidates->id : null;
    }

    private function isActiveClinicMember(int $userId, int $clinicId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return DB::table('users')
            ->where('id', $userId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where(function ($query) use ($userId, $clinicId) {
                $query->where('clinic_id', $clinicId)
                    ->orWhereExists(function ($membership) use ($userId, $clinicId) {
                        $membership->selectRaw('1')
                            ->from('user_clinics')
                            ->where('user_id', $userId)
                            ->where('clinic_id', $clinicId)
                            ->where('status', 1)
                            ->whereNull('deleted_at');
                    });
            })
            ->exists();
    }

    private function createOrganizationRole(int $organizationId, string $code, string $name, $now): int
    {
        return DB::table('roles')->insertGetId([
            'name' => $name,
            'code' => $code,
            'scope_type' => 'organization',
            'organization_id' => $organizationId,
            'clinic_id' => null,
            'description' => $name.'工作空间内置角色',
            'is_system' => 1,
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function findRoleForClinic(string $code, int $clinicId): ?int
    {
        $roleId = DB::table('roles')
            ->where('code', $code)
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->value('id');

        $roleId ??= DB::table('roles')
            ->where('code', $code)
            ->whereNull('clinic_id')
            ->whereNull('organization_id')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->value('id');

        return $roleId ? (int) $roleId : null;
    }

    private function resolveClinicRoleId(int $legacyRoleId, int $clinicId): ?int
    {
        $legacyRole = DB::table('roles')->where('id', $legacyRoleId)->whereNull('deleted_at')->first();
        if (! $legacyRole) {
            return null;
        }

        $code = $legacyRole->code === 'DOCTOR_ADMIN' ? 'DOCTOR' : $legacyRole->code;
        $sameClinicRoleId = $this->findRoleForClinic($code, $clinicId);

        if ($sameClinicRoleId) {
            return $sameClinicRoleId;
        }

        if ($legacyRole->clinic_id === null || (int) $legacyRole->clinic_id === $clinicId) {
            return (int) $legacyRole->id;
        }

        return null;
    }

    private function isOrganizationOwnerForClinic(int $userId, int $clinicId): bool
    {
        return DB::table('clinic_infos as clinics')
            ->join('organizations as organizations', 'organizations.id', '=', 'clinics.organization_id')
            ->where('clinics.id', $clinicId)
            ->where('organizations.owner_user_id', $userId)
            ->exists();
    }

    private function upsertClinicMembership(int $userId, int $clinicId, int $roleId, bool $isPrimary, $now): void
    {
        $membership = DB::table('user_clinics')->where('user_id', $userId)->where('clinic_id', $clinicId)->first();
        $values = [
            'role_id' => $roleId,
            'is_primary' => $isPrimary ? 1 : 0,
            'status' => 1,
            'deleted_at' => null,
            'updated_at' => $now,
        ];

        if ($membership) {
            DB::table('user_clinics')->where('id', $membership->id)->update($values);
        } else {
            DB::table('user_clinics')->insert($values + [
                'user_id' => $userId,
                'clinic_id' => $clinicId,
                'created_at' => $now,
            ]);
        }
    }

    private function normalizeRolePermissions(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('UPDATE role_permissions rp INNER JOIN (SELECT role_id, perm_id, MAX(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS has_active FROM role_permissions GROUP BY role_id, perm_id) grouped ON grouped.role_id = rp.role_id AND grouped.perm_id = rp.perm_id SET rp.deleted_at = NULL WHERE grouped.has_active = 1');
            DB::statement('DELETE newer FROM role_permissions newer INNER JOIN role_permissions older ON newer.role_id = older.role_id AND newer.perm_id = older.perm_id AND newer.id > older.id');
        } else {
            $duplicates = DB::table('role_permissions')->selectRaw('role_id, perm_id, MIN(id) keep_id')->groupBy('role_id', 'perm_id')->get();
            foreach ($duplicates as $row) {
                $hasActive = DB::table('role_permissions')->where('role_id', $row->role_id)->where('perm_id', $row->perm_id)->whereNull('deleted_at')->exists();
                if ($hasActive) {
                    DB::table('role_permissions')->where('id', $row->keep_id)->update(['deleted_at' => null]);
                }
                DB::table('role_permissions')->where('role_id', $row->role_id)->where('perm_id', $row->perm_id)->where('id', '!=', $row->keep_id)->delete();
            }
        }

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->unique(['role_id', 'perm_id'], 'uk_role_permissions_role_perm');
            $table->foreign('role_id', 'fk_role_permissions_role')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('perm_id', 'fk_role_permissions_permission')->references('id')->on('permissions')->cascadeOnDelete();
        });
    }

    private function enforceConstraints(): void
    {
        if (DB::table('clinic_infos')->whereNull('organization_id')->exists()) {
            throw new RuntimeException('Every clinic must belong to an organization after workspace backfill.');
        }
        if (DB::table('user_clinics')->whereNull('role_id')->exists()) {
            throw new RuntimeException('Every clinic membership must have a role after workspace backfill.');
        }

        Schema::table('clinic_infos', fn (Blueprint $table) => $table->unsignedBigInteger('organization_id')->nullable(false)->change());
        Schema::table('user_clinics', fn (Blueprint $table) => $table->unsignedBigInteger('role_id')->nullable(false)->change());
    }

    public function down(): void
    {
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropForeign('fk_role_permissions_role');
            $table->dropForeign('fk_role_permissions_permission');
            $table->dropUnique('uk_role_permissions_role_perm');
        });

        $organizationRoleIds = DB::table('roles')->where('scope_type', 'organization')->pluck('id');
        DB::table('role_permissions')->whereIn('role_id', $organizationRoleIds)->delete();
        DB::table('roles')->whereIn('id', $organizationRoleIds)->delete();

        DB::table('operation_logs')->whereNull('clinic_id')->update(['clinic_id' => 0]);
        Schema::table('operation_logs', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
        });
        Schema::table('operation_logs', function (Blueprint $table) {
            $table->dropIndex('idx_logs_workspace_time');
            $table->dropColumn(['workspace_type', 'workspace_id', 'organization_id', 'context_role_code']);
            $table->integer('clinic_id')->nullable(false)->change();
        });
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex('idx_permissions_workspace_status');
            $table->dropColumn(['workspace_type', 'is_system', 'status']);
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex('idx_roles_scope_org_status');
            $table->dropColumn(['scope_type', 'organization_id', 'is_system', 'status']);
        });
        Schema::table('clinic_infos', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
        });
        Schema::table('clinic_infos', function (Blueprint $table) {
            $table->dropIndex('idx_clinics_org_status');
            $table->dropColumn('organization_id');
        });
        Schema::table('user_clinics', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });
        Schema::table('user_clinics', function (Blueprint $table) {
            $table->dropColumn('role_id');
        });
        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organizations');

        DB::table('role_permissions')->whereNull('clinic_id')->update(['clinic_id' => 0]);
        Schema::table('role_permissions', fn (Blueprint $table) => $table->integer('clinic_id')->nullable(false)->change());
    }
};
