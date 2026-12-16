<?php

namespace App\Services\Workspace;

use App\Exceptions\WorkspaceAccessException;
use App\Models\Clinic\ClinicInfo;
use App\Models\Organization\Organization;
use App\Models\System\Role;
use App\Models\System\User;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class WorkspaceService
{
    /** @var array<int, Collection> */
    private array $organizationMembershipCache = [];

    /** @var array<int, Collection> */
    private array $clinicMembershipCache = [];

    /** @var array<int, Role|null> */
    private array $roleCache = [];

    public function __construct(private readonly EditionEntitlementService $entitlements) {}

    public function resolveRequest(User $user, Request $request): WorkspaceContext
    {
        $type = strtolower((string) $request->header('X-Workspace-Type', ''));
        $id = (int) $request->header('X-Workspace-Id', 0);
        $legacyClinicId = (int) $request->header('X-Clinic-Id', 0);

        if (($type === '') xor ($id === 0)) {
            throw new WorkspaceAccessException('工作空间请求头必须同时提供类型和标识', 42210, 422);
        }
        if ($legacyClinicId > 0 && $type !== '' && ($type !== WorkspaceContext::CLINIC || $legacyClinicId !== $id)) {
            throw new WorkspaceAccessException('新旧工作空间请求头冲突', 42210, 422);
        }

        $context = $this->defaultContext($user);
        if ($type !== '' && ($type !== $context->type || $id !== $context->id)) {
            throw new WorkspaceAccessException('账号只允许访问所属工作空间', 40310);
        }
        if ($legacyClinicId > 0 && ($context->type !== WorkspaceContext::CLINIC || $legacyClinicId !== $context->id)) {
            throw new WorkspaceAccessException('账号只允许访问所属工作空间', 40310);
        }

        return $context;
    }

    public function defaultContext(User $user): WorkspaceContext
    {
        if ($user->isSuperAdmin()) {
            return $this->resolvePlatform($user, 1);
        }

        $clinic = $this->clinicMemberships($user)
            ->sortByDesc('is_primary')
            ->first();

        if ($clinic) {
            return $this->resolveClinic($user, (int) $clinic->id);
        }

        $organization = $this->organizationMemberships($user)->first();
        if ($organization) {
            return $this->resolveOrganization($user, (int) $organization->id);
        }

        throw new WorkspaceAccessException('账号未分配可用工作空间', 40310);
    }

    public function workspaces(User $user, ?WorkspaceContext $context = null): array
    {
        $context ??= $this->defaultContext($user);
        $role = $context->roleId ? $this->findRole($context->roleId) : null;

        return [[
            'type' => $context->type,
            'id' => $context->id,
            'name' => $context->name,
            'organization_id' => $context->organizationId,
            'clinic_id' => $context->clinicId,
            'role_code' => $context->roleCode,
            'role_name' => $role?->name ?? $context->roleCode,
            'is_primary' => true,
            'access_mode' => $context->accessMode,
            'lock_reason' => $context->lockReason,
        ]];
    }

    public function snapshot(User $user, ?WorkspaceContext $context = null): array
    {
        $context ??= $this->defaultContext($user);
        $workspaces = $this->workspaces($user, $context);
        $role = $context->roleId ? $this->findRole($context->roleId) : null;
        $clinic = $context->clinicId ? ClinicInfo::query()->find($context->clinicId) : null;

        $editionData = $context->organizationId
            ? $this->entitlements->snapshot($context->organizationId)
            : ['edition' => null, 'enabled_features' => ['PLATFORM']];

        return [
            'current_workspace' => $context->toArray(),
            'workspaces' => $workspaces,
            'workspace_role' => [
                'id' => $context->roleId,
                'code' => $context->roleCode,
                'name' => $role?->name ?? ($context->roleCode === 'ORG_OWNER' ? '总部负责人' : $context->roleCode),
            ],
            'permissions' => $context->permissionCodes(1),
            'buttons' => $context->accessMode === 'read_only' ? [] : $context->permissionCodes(2),
            'home_path' => $this->homePath($context),
            'roles' => [$context->roleCode],
            'role_id' => $context->roleId,
            'role' => $role,
            'clinic_id' => $context->clinicId,
            'clinic' => $clinic,
            'clinics' => $this->clinicMemberships($user)
                ->map(fn ($clinic) => ['id' => (int) $clinic->id, 'name' => $clinic->name])
                ->values()->all(),
            'is_clinic_admin' => $context->isClinic() && in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true),
            ...$editionData,
        ];
    }

    private function homePath(WorkspaceContext $context): string
    {
        if ($context->isPlatform()) {
            return '/platform/dashboard';
        }
        if ($context->isOrganization()) {
            return '/clinic/list';
        }

        [$path, $permissions] = match ($context->roleCode) {
            'DOCTOR', 'DOCTOR_TCM' => ['/outpatient/manage', ['OUTPATIENT_MANAGE', 'OUTPATIENT']],
            'NURSE' => ['/execution/workbench', ['EXECUTION_VIEW']],
            'RECEPTIONIST' => ['/register/list', ['REGISTER_MANAGE', 'REGISTER_LIST']],
            'PHARMACIST' => ['/pharmacy/workbench', ['DRUG_MANAGE']],
            default => ['/dashboard/console', ['DASHBOARD']],
        };

        if (! array_diff($permissions, $context->permissionCodes(1))) {
            return $path;
        }

        return $context->hasAnyPermission(['DASHBOARD']) ? '/dashboard/console' : '/system/user-center';
    }

    public function assertClinicBelongsToOrganization(int $clinicId, int $organizationId): ClinicInfo
    {
        $clinic = ClinicInfo::query()
            ->whereKey($clinicId)
            ->where('organization_id', $organizationId)
            ->first();

        if (! $clinic) {
            throw new WorkspaceAccessException('目标诊所不属于当前总部', 40312);
        }

        return $clinic;
    }

    private function resolveOrganization(User $user, int $organizationId): WorkspaceContext
    {
        $organization = $this->organizationMemberships($user)->firstWhere('id', $organizationId);
        if (! $organization) {
            if ($user->isSuperAdmin()) {
                throw new WorkspaceAccessException('总部工作空间不存在或已停用', 40410, 404);
            }

            throw new WorkspaceAccessException('无权访问该总部工作空间', 40310);
        }

        $roleId = $user->isSuperAdmin()
            ? (int) $user->role_id
            : (int) $organization->member_role_id;
        $role = $roleId > 0 ? $this->findRole($roleId) : null;

        if (! $user->isSuperAdmin() && (
            ! $role
            || $role->trashed()
            || (int) $role->status !== 1
            || $role->scope_type !== 'organization'
            || (int) $role->organization_id !== $organizationId
        )) {
            throw new WorkspaceAccessException('总部成员角色配置无效', 40313);
        }

        $entitlements = $this->entitlements->snapshot($organizationId);
        $access = $this->entitlements->accessMode($organizationId, null);

        return new WorkspaceContext(
            WorkspaceContext::ORGANIZATION,
            $organizationId,
            $organizationId,
            null,
            $roleId,
            $organization->member_role_code,
            $this->organizationWorkspaceName($organization),
            $access['access_mode'],
            $access['lock_reason'],
            $entitlements['edition'] ?? [],
            $entitlements['enabled_features'],
            $this->entitlements->enabledFeatureIds($organizationId),
            $user->isSuperAdmin(),
        );
    }

    private function resolveClinic(User $user, int $clinicId): WorkspaceContext
    {
        $clinic = $this->clinicMemberships($user)->firstWhere('id', $clinicId);
        if (! $clinic && ! $user->isSuperAdmin()) {
            throw new WorkspaceAccessException('无权访问该诊所工作空间', 40310);
        }

        $clinic ??= ClinicInfo::query()->whereKey($clinicId)->whereNotNull('organization_id')->first();
        if (! $clinic) {
            throw new WorkspaceAccessException('诊所工作空间不存在或未归属总部', 40410, 404);
        }

        $access = $this->entitlements->accessMode((int) $clinic->organization_id, $clinicId);
        $entitlements = $this->entitlements->snapshot((int) $clinic->organization_id);

        return new WorkspaceContext(
            WorkspaceContext::CLINIC,
            $clinicId,
            (int) $clinic->organization_id,
            $clinicId,
            isset($clinic->member_role_id) ? (int) $clinic->member_role_id : $user->role_id,
            $clinic->member_role_code ?? $user->role?->code ?? 'DOCTOR',
            $clinic->name,
            $access['access_mode'],
            $access['lock_reason'],
            $entitlements['edition'] ?? [],
            $entitlements['enabled_features'],
            $this->entitlements->enabledFeatureIds((int) $clinic->organization_id),
            $user->isSuperAdmin(),
        );
    }

    private function resolvePlatform(User $user, int $id): WorkspaceContext
    {
        if (! $user->isSuperAdmin() || $id !== 1) {
            throw new WorkspaceAccessException('无权访问平台管理空间', 40310);
        }

        return new WorkspaceContext(
            WorkspaceContext::PLATFORM,
            1,
            null,
            null,
            (int) $user->role_id,
            'SUPER',
            '平台管理',
            'read_write',
            null,
            [],
            ['PLATFORM'],
            [],
            true,
        );
    }

    private function organizationMemberships(User $user): Collection
    {
        if (isset($this->organizationMembershipCache[$user->id])) {
            return $this->organizationMembershipCache[$user->id];
        }

        return $this->organizationMembershipCache[$user->id] = Organization::query()
            ->select(
                'organizations.*',
                'organization_members.role_code as member_role_code',
                'organization_members.role_id as member_role_id',
            )
            ->with('primaryClinic:id,name')
            ->join('organization_members', 'organization_members.organization_id', '=', 'organizations.id')
            ->where('organization_members.user_id', $user->id)
            ->where('organization_members.status', 1)
            ->whereNull('organization_members.deleted_at')
            ->where('organizations.status', 1)
            ->whereNull('organizations.deleted_at')
            ->orderBy('organizations.id')
            ->get();
    }

    private function organizationWorkspaceName(Organization $organization): string
    {
        $organizationName = trim((string) $organization->name);
        $clinicName = trim((string) ($organization->primaryClinic?->name ?? ''));
        $baseName = $clinicName !== ''
            ? $clinicName
            : (preg_replace('/(?:管理|组织)$/u', '', $organizationName) ?: '诊所');

        return $baseName.' · 设置';
    }

    private function clinicMemberships(User $user): Collection
    {
        if (isset($this->clinicMembershipCache[$user->id])) {
            return $this->clinicMembershipCache[$user->id];
        }

        $query = ClinicInfo::query()
            ->select('clinic_infos.*')
            ->whereNotNull('clinic_infos.organization_id')
            ->whereNull('clinic_infos.deleted_at');

        return $this->clinicMembershipCache[$user->id] = $query
            ->addSelect('user_clinics.role_id as member_role_id', 'user_clinics.is_primary')
            ->addSelect('roles.code as member_role_code', 'roles.name as member_role_name')
            ->join('user_clinics', 'user_clinics.clinic_id', '=', 'clinic_infos.id')
            ->join('roles', 'roles.id', '=', 'user_clinics.role_id')
            ->where('user_clinics.user_id', $user->id)
            ->where('user_clinics.status', 1)
            ->whereNull('user_clinics.deleted_at')
            ->whereNull('roles.deleted_at')
            ->where('roles.status', 1)
            ->where('roles.scope_type', 'clinic')
            ->where(function ($roleQuery) {
                $roleQuery->whereNull('roles.organization_id')
                    ->orWhereColumn('roles.organization_id', 'clinic_infos.organization_id');
            })
            ->where(function ($roleQuery) {
                $roleQuery->whereNull('roles.clinic_id')
                    ->orWhereColumn('roles.clinic_id', 'clinic_infos.id');
            })
            ->orderByDesc('user_clinics.is_primary')
            ->orderBy('clinic_infos.id')
            ->get();
    }

    private function findRole(int $roleId): ?Role
    {
        if (! array_key_exists($roleId, $this->roleCache)) {
            $this->roleCache[$roleId] = Role::query()->withTrashed()->find($roleId);
        }

        return $this->roleCache[$roleId];
    }
}
