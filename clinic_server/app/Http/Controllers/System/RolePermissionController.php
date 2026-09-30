<?php

namespace App\Http\Controllers\System;

use App\Filters\PermissionListFilter;
use App\Filters\RoleListFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\BindPermissionsToRoleRequest;
use App\Http\Requests\BindRoleToUserRequest;
use App\Http\Requests\CreatePermissionRequest;
use App\Http\Requests\CreateRoleRequest;
use App\Http\Requests\UnbindPermissionsFromRoleRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\System\Permission;
use App\Models\System\Role;
use App\Models\System\RolePermission;
use App\Models\System\User;
use App\Services\Workspace\EditionEntitlementService;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RolePermissionController extends Controller
{
    private function context(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }

    private function organizationClinicIds(): array
    {
        return DB::table('clinic_infos')
            ->where('organization_id', $this->context()->organizationId)
            ->whereNull('deleted_at')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * 总部角色页可查看平台内置的诊所角色模板，以及本总部旗下诊所的角色。
     * 组织角色（ORG_OWNER/ORG_ADMIN）由总部成员接口维护，不在这里开放编辑。
     */
    private function visibleClinicRoles(): Builder
    {
        $organizationId = $this->context()->organizationId;
        $clinicIds = $this->organizationClinicIds();

        return Role::query()
            ->where('scope_type', 'clinic')
            ->where('status', 1)
            ->where(function (Builder $query) use ($organizationId, $clinicIds) {
                $query->where(function (Builder $systemQuery) {
                    $systemQuery->whereNull('organization_id')
                        ->whereNull('clinic_id');
                })->orWhere('organization_id', $organizationId);

                if ($clinicIds !== []) {
                    $query->orWhereIn('clinic_id', $clinicIds);
                }
            });
    }

    private function findOrganizationClinicRole(int $roleId, bool $allowSystemTemplate = false): ?Role
    {
        $role = $this->visibleClinicRoles()->whereKey($roleId)->first();
        if (! $role) {
            return null;
        }

        if (! $allowSystemTemplate && ($role->is_system || $role->clinic_id === null)) {
            return null;
        }

        return $role;
    }

    private function assignablePermissionIds(array $permissionIds): array
    {
        $featureIds = app(EditionEntitlementService::class)->enabledFeatureIds($this->context()->organizationId);

        return Permission::query()
            ->whereIn('id', $permissionIds)
            ->where('status', 1)
            ->whereIn('workspace_type', ['clinic', 'both'])
            ->where(fn (Builder $query) => $query->whereNull('feature_id')->orWhereIn('feature_id', $featureIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * 仅超级管理员可操作的权限编码列表(弹窗内)
     */
    private const SUPER_ONLY_PERMISSIONS = [
        'SUPER',
        'USER_MANAGE',
        'USER_LIST',
        'USER_CREATE',
        'USER_EDIT',
        'USER_VIEW',
        'USER_DELETE',
        'USER_RESET_PASSWORD',
        'USER_TOGGLE_STATUS',
        'CONFIG_MANAGE',
        'CONFIG_LIST',
        'CONFIG_CREATE',
        'CONFIG_DELETE',
        'LOG_MANAGE',
        'LOG_OPERATION',
        'LOG_EXPORT',
        'LOG_VIEW',
        'IMAGE_MANAGE',
        'IMAGE_UPLOAD',
        'IMAGE_DELETE',
        'CLINIC_CREATE',
        'REPORT_CLINIC_COMPARISON',
    ];

    // ====================== 1. 权限管理 ======================
    /**
     * 获取分页参数
     */
    private function getPaginationParams(Request $request): array
    {
        return [
            'page' => $request->input('page', 1),
            'size' => $request->input('size', 10),
            'keyword' => $request->input('keyword', ''),
        ];
    }

    /**
     * 权限列表
     *
     * @return IlluminateHttpJsonResponse
     */
    public function permissionList(Request $request)
    {
        // 总部只能基于平台目录给诊所角色授权，不能看到或授予组织/平台权限。
        $query = Permission::query()
            ->where('status', 1)
            ->whereIn('workspace_type', ['clinic', 'both']);

        // 应用过滤器
        $filter = new PermissionListFilter($query, $request->all());
        $query = $filter->apply();

        $permissions = $query->orderBy('id', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($permissions, '获取权限列表成功');
    }

    /**
     * 新增权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPermission(CreatePermissionRequest $request)
    {
        // 获取验证后的数据
        $validated = $request->validated();

        $permission = Permission::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'parent_id' => $validated['parent_id'] ?? 0,
            'type' => $validated['type'],
            'description' => $validated['description'] ?? '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->created('新增权限成功', ['permission' => $permission]);
    }

    /**
     * 编辑权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePermission(UpdatePermissionRequest $request, int $id)
    {
        // 获取验证后的数据
        $validated = $request->validated();

        $permission = Permission::find($id);
        if (! $permission) {
            return $this->error('权限不存在', [], 50000);
        }

        $permission->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'parent_id' => $validated['parent_id'] ?? 0,
            'type' => $validated['type'],
            'description' => $validated['description'] ?? '',
            'updated_at' => now(),
        ]);

        return $this->success('编辑权限成功', ['permission' => $permission]);
    }

    /**
     * 删除权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function deletePermission(int $id)
    {
        $permission = Permission::find($id);
        if (! $permission) {
            return $this->error('权限不存在', [], 50000);
        }

        // 检查是否有角色关联该权限
        $hasBind = RolePermission::where('perm_id', $id)->exists();
        if ($hasBind) {
            return $this->error('该权限已绑定到角色，无法直接删除', [], 50000);
        }

        $permission->delete();

        return $this->success('删除权限成功');
    }

    // ====================== 2. 角色管理 ======================
    /**
     * 角色列表
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function roleList(Request $request)
    {
        $query = $this->visibleClinicRoles()->where('is_assignable', 1)->with('clinic:id,name');

        // 应用过滤器
        $filter = new RoleListFilter($query, $request->all());
        $query = $filter->apply();

        $roles = $query->orderBy('id', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($roles, '获取角色列表成功');
    }

    /**
     * 新增角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function createRole(CreateRoleRequest $request)
    {
        $validated = $request->validated();
        $clinic = app(WorkspaceService::class)->assertClinicBelongsToOrganization(
            (int) $validated['clinic_id'],
            $this->context()->organizationId
        );
        app(EditionEntitlementService::class)->assertClinicWritable($this->context()->organizationId, $clinic->id);

        $role = Role::create([
            'name' => $validated['name'],
            'code' => 'CUSTOM_'.$this->context()->organizationId.'_'.$clinic->id.'_'.Str::upper(Str::random(8)),
            'scope_type' => 'clinic',
            'organization_id' => $this->context()->organizationId,
            'clinic_id' => $clinic->id,
            'description' => $validated['description'] ?? '',
            'is_system' => false,
            'is_assignable' => true,
            'status' => 1,
        ]);

        return $this->created('新增角色成功', ['role' => $role]);
    }

    /**
     * 编辑角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateRole(UpdateRoleRequest $request, int $id)
    {
        $validated = $request->validated();

        $role = $this->findOrganizationClinicRole($id);
        if (! $role) {
            return $this->error('角色不存在、为平台内置角色或不属于当前总部', [], 404, 404);
        }

        $clinic = app(WorkspaceService::class)->assertClinicBelongsToOrganization(
            (int) $validated['clinic_id'],
            $this->context()->organizationId
        );
        app(EditionEntitlementService::class)->assertClinicWritable($this->context()->organizationId, $clinic->id);

        $role->update([
            'name' => $validated['name'],
            'organization_id' => $this->context()->organizationId,
            'clinic_id' => $clinic->id,
            'description' => $validated['description'] ?? '',
        ]);

        return $this->success('编辑角色成功', ['role' => $role]);
    }

    /**
     * 删除角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteRole(Request $request, int $id)
    {
        $role = $this->findOrganizationClinicRole($id);
        if (! $role) {
            return $this->error('角色不存在、为平台内置角色或不属于当前总部', [], 404, 404);
        }

        // 检查是否有用户关联该角色
        $hasUser = User::where('role_id', $id)->exists();
        $hasClinicMember = DB::table('user_clinics')
            ->where('role_id', $id)
            ->whereNull('deleted_at')
            ->exists();
        $hasOrganizationMember = DB::table('organization_members')
            ->where('role_id', $id)
            ->whereNull('deleted_at')
            ->exists();
        if ($hasUser || $hasClinicMember || $hasOrganizationMember) {
            return $this->error('该角色已绑定到用户，无法直接删除', [], 50000);
        }

        // 删除角色的同时，删除关联的权限
        RolePermission::where('role_id', $id)->delete();
        $role->delete();

        return $this->success('删除角色成功');
    }

    // ====================== 3. 角色-权限关联 ======================
    /**
     * 角色绑定权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function bindPermissionsToRole(BindPermissionsToRoleRequest $request, int $roleId)
    {
        $validated = $request->validated();

        $role = $this->findOrganizationClinicRole($roleId);
        if (! $role) {
            return $this->error('角色不存在、为平台内置角色或不属于当前总部', [], 404, 404);
        }

        $permissionIds = array_values(array_unique(array_map('intval', $validated['perm_ids'])));
        $assignableIds = $this->assignablePermissionIds($permissionIds);
        if (count($assignableIds) !== count($permissionIds)) {
            return $this->error('包含不存在、已停用或不适用于诊所工作空间的权限', [], 40313, 403);
        }

        DB::transaction(function () use ($roleId, $assignableIds) {
            RolePermission::withTrashed()->where('role_id', $roleId)->forceDelete();
            if ($assignableIds !== []) {
                $now = now();
                RolePermission::insert(array_map(fn (int $permissionId) => [
                    'role_id' => $roleId,
                    'perm_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $assignableIds));
            }
        });

        return $this->success('角色绑定权限成功');
    }

    /**
     * 角色解绑权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function unbindPermissionsFromRole(UnbindPermissionsFromRoleRequest $request, int $roleId)
    {
        $validated = $request->validated();

        $role = $this->findOrganizationClinicRole($roleId);
        if (! $role) {
            return $this->error('角色不存在、为平台内置角色或不属于当前总部', [], 404, 404);
        }

        RolePermission::where('role_id', $roleId)
            ->whereIn('perm_id', $validated['perm_ids'])
            ->forceDelete();

        return $this->success('角色解绑权限成功');
    }

    /**
     * 获取角色已绑定的权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRolePermissions(int $roleId)
    {
        $role = $this->findOrganizationClinicRole($roleId, true);
        if (! $role) {
            return $this->error('角色不存在或不属于当前总部', [], 404, 404);
        }

        $permIds = RolePermission::where('role_id', $roleId)
            ->pluck('perm_id')
            ->toArray();
        $permissions = Permission::whereIn('id', $permIds)
            ->where('status', 1)
            ->whereIn('workspace_type', ['clinic', 'both'])
            ->get();

        return $this->success('获取角色权限成功', [
            'perm_ids' => $permIds,
            'permissions' => $permissions,
        ]);
    }

    /**
     * 获取权限树结构（供前端 ElTree 使用）
     * 基于 parent_id 递归构建，根节点为 parent_id=0 的权限
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPermissionTree(Request $request)
    {
        $enabledFeatureIds = app(EditionEntitlementService::class)->enabledFeatureIds($this->context()->organizationId);
        $query = Permission::query()
            ->where('status', 1)
            ->whereIn('workspace_type', ['clinic', 'both'])
            ->orderBy('id');

        $permissions = $query->get();

        // 将集合转为以 id 为键的 map，便于快速查找
        $map = $permissions->keyBy('id');

        // 递归构建子树
        $buildTree = function (int $parentId) use ($permissions, $enabledFeatureIds, &$buildTree): array {
            $children = [];
            foreach ($permissions as $perm) {
                if ((int) $perm->parent_id !== $parentId) {
                    continue;
                }
                $locked = $perm->feature_id !== null
                    && ! in_array((int) $perm->feature_id, $enabledFeatureIds, true);
                $node = [
                    'id' => $perm->id,
                    'label' => $perm->name,
                    'code' => $perm->code,
                    'type' => $perm->type, // 1=菜单 2=按钮
                    'locked' => $locked,
                    'disabled' => $locked,
                ];
                $sub = $buildTree($perm->id);
                if (! empty($sub)) {
                    $node['children'] = $sub;
                }
                $children[] = $node;
            }

            return $children;
        };

        $tree = $buildTree(0);

        return $this->success('获取权限树成功', $tree);
    }

    // ====================== 4. 用户-角色关联 ======================
    /**
     * 用户绑定角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function bindRoleToUser(BindRoleToUserRequest $request, int $userId)
    {
        $currentUser = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        $user = User::find($userId);
        if (! $user) {
            return $this->error('用户不存在', [], 50000);
        }

        $role = Role::find($validated['role_id']);
        if (! $role) {
            return $this->error('角色不存在', [], 50000);
        }

        if ($currentUser && ! $currentUser->isSuperAdmin()) {
            if (empty($currentUser->clinic_id)) {
                return $this->error('所属诊所为空，无法操作', [], 403);
            }

            // 诊所管理员只能给本诊所员工分配角色
            if ($user->clinic_id !== $currentUser->clinic_id) {
                return $this->error('无权限为其他诊所员工分配角色', [], 403);
            }

            // 禁止诊所管理员分配超级管理员角色
            if ($role->code === 'SUPER') {
                return $this->error('无权限分配超级管理员角色', [], 403);
            }

            // 可分配范围：默认角色(clinic_id为空) 或 当前诊所自定义角色
            if ($role->clinic_id !== null && $role->clinic_id !== $currentUser->clinic_id) {
                return $this->error('无权限分配其他诊所角色', [], 403);
            }
        }

        // 禁止修改超级管理员的角色
        if ($user->isSuperAdmin()) {
            return $this->error('禁止修改超级管理员的角色', [], 50000);
        }

        $user->update([
            'role_id' => $validated['role_id'],
            'updated_at' => now(),
        ]);

        // 清除用户权限缓存（若有）
        if (method_exists($user, 'clearPermissionCache')) {
            $user->clearPermissionCache();
        }

        return $this->success('用户绑定角色成功');
    }

    /**
     * 用户解绑角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function unbindRoleFromUser(int $userId)
    {
        $user = User::find($userId);
        if (! $user) {
            return $this->error('用户不存在', [], 50000);
        }

        // 禁止解绑超级管理员的角色
        if ($user->isSuperAdmin()) {
            return $this->error('禁止解绑超级管理员的角色', [], 50000);
        }

        $user->update([
            'role_id' => null,
            'updated_at' => now(),
        ]);

        // 清除用户权限缓存
        if (method_exists($user, 'clearPermissionCache')) {
            $user->clearPermissionCache();
        }

        return $this->success('用户解绑角色成功');
    }

    /**
     * 获取用户已绑定的角色
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUserRole(int $userId)
    {
        $user = User::find($userId);
        if (! $user) {
            return $this->error('用户不存在', [], 50000);
        }

        $role = $user->role; // 关联查询角色信息

        return $this->success('获取用户角色成功', $role->toArray());
    }
}
