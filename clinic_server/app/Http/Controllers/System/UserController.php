<?php

namespace App\Http\Controllers\System;

use App\Filters\GetUserListFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Organization\ClinicRegistrationApplication;
use App\Models\Organization\OrganizationMember;
use App\Models\System\Role;
use App\Models\System\User;
use App\Services\Workspace\EditionEntitlementService;
use App\Services\Workspace\SoleDoctorOwnershipService;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * 用户控制器
 *
 * 处理用户认证、个人信息管理、用户管理（管理员）等功能
 */
class UserController extends Controller
{
    /**
     * 检查管理员权限
     *
     * @param  User  $user  当前用户
     * @param  string  $action  操作描述，用于错误提示
     * @return JsonResponse|null 无权限返回错误响应，有权限返回null
     */
    private function checkAdminPermission(User $user, string $action): ?JsonResponse
    {
        $isOrganizationAdmin = app()->bound(WorkspaceContext::class)
            && app(WorkspaceContext::class)->isOrganization()
            && in_array(app(WorkspaceContext::class)->roleCode, ['ORG_OWNER', 'ORG_ADMIN'], true);

        if (! $user->isSuperAdmin() && ! $isOrganizationAdmin) {
            return $this->error("无权限{$action}", [], 403);
        }

        return null;
    }

    private function ensureCanDeactivateOrganizationManager(int $userId): ?JsonResponse
    {
        if (! app()->bound(WorkspaceContext::class) || ! app(WorkspaceContext::class)->isOrganization()) {
            return null;
        }

        $organizationId = app(WorkspaceContext::class)->organizationId;
        $membership = OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId)
            ->where('status', 1)
            ->whereIn('role_code', ['ORG_OWNER', 'ORG_ADMIN'])
            ->first();

        if (! $membership) {
            return null;
        }

        $activeManagers = OrganizationMember::query()
            ->join('users', 'users.id', '=', 'organization_members.user_id')
            ->where('organization_members.organization_id', $organizationId)
            ->where('organization_members.status', 1)
            ->whereIn('organization_members.role_code', ['ORG_OWNER', 'ORG_ADMIN'])
            ->where('users.status', 1)
            ->whereNull('users.deleted_at')
            ->count();

        return $activeManagers <= 1
            ? $this->error('最后一个有效总部负责人或管理员不能停用或删除', [], 40910, 409)
            : null;
    }

    /**
     * 查找目标用户并检查操作权限
     *
     * 统一处理以下校验逻辑：
     * 1. 用户是否存在
     * 2. 是否允许操作自己
     * 3. 诊所归属权限检查
     * 4. 超级管理员保护
     *
     * @param  User  $currentUser  当前操作用户
     * @param  int  $id  目标用户ID
     * @param  string  $action  操作描述，用于错误提示
     * @param  bool  $allowSelf  是否允许操作自己，默认true
     * @return array [目标用户|null, 错误响应|null]
     */
    private function findAndCheckUser(User $currentUser, int $id, string $action, bool $allowSelf = true): array
    {
        $targetUser = User::find($id);
        if (! $targetUser) {
            return [null, $this->error('用户不存在', [], 404)];
        }

        // 不能操作自己（部分场景如删除、禁用）
        if (! $allowSelf && $targetUser->id === $currentUser->id) {
            return [null, $this->error("不能{$action}自己", [], 400)];
        }

        // 总部管理员只能操作当前总部旗下诊所的员工；users.clinic_id 仅为兼容字段，不能授权。
        if (app()->bound(WorkspaceContext::class) && app(WorkspaceContext::class)->isOrganization()) {
            $organizationId = app(WorkspaceContext::class)->organizationId;
            $belongsToOrganization = DB::table('user_clinics')
                ->join('clinic_infos', 'clinic_infos.id', '=', 'user_clinics.clinic_id')
                ->where('user_clinics.user_id', $targetUser->id)
                ->where('user_clinics.status', 1)
                ->whereNull('user_clinics.deleted_at')
                ->where('clinic_infos.organization_id', $organizationId)
                ->whereNull('clinic_infos.deleted_at')
                ->exists();

            if (! $belongsToOrganization) {
                return [null, $this->error("无权限{$action}当前总部以外的员工", [], 403, 403)];
            }
        }

        // 禁止非超管操作超级管理员
        if ($targetUser->isSuperAdmin() && ! $currentUser->isSuperAdmin()) {
            return [null, $this->error("无权限{$action}超级管理员", [], 403)];
        }

        return [$targetUser, null];
    }

    /**
     * 校验角色分配范围
     *
     * 规则：
     * - 超级管理员：可分配任意角色
     * - 诊所管理员：仅可分配默认角色(clinic_id=null)或本诊所角色
     * - 诊所管理员禁止分配超级管理员角色
     */
    private function validateRoleAssignmentScope(User $currentUser, ?int $roleId, ?int $clinicId = null): ?JsonResponse
    {
        if ($roleId === null) {
            return null;
        }

        $role = Role::find($roleId);
        if (! $role) {
            return $this->error('角色不存在', [], 404);
        }

        if (! app()->bound(WorkspaceContext::class) || ! app(WorkspaceContext::class)->isOrganization()) {
            return $this->error('缺少有效总部工作空间', [], 40311, 403);
        }

        if (! $clinicId) {
            return $this->error('缺少目标诊所，无法分配角色', [], 42210, 422);
        }

        $context = app(WorkspaceContext::class);
        app(WorkspaceService::class)->assertClinicBelongsToOrganization($clinicId, $context->organizationId);

        if ($role->scope_type !== 'clinic' || (int) $role->status !== 1 || ! $role->is_assignable || $role->code === 'SUPER') {
            return $this->error('该角色不适用于诊所员工', [], 40313, 403);
        }

        if ($role->organization_id !== null && (int) $role->organization_id !== $context->organizationId) {
            return $this->error('无权限分配其他总部的角色', [], 40313, 403);
        }

        if ($role->clinic_id !== null && (int) $role->clinic_id !== $clinicId) {
            return $this->error('无权限将其他诊所角色分配给该员工', [], 40313, 403);
        }

        return null;
    }

    /**
     * 用户注册
     *
     * @param  RegisterRequest  $request  注册请求（已验证）
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        [$user, $application] = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'real_name' => $validated['real_name'],
                'phone' => $validated['phone'],
                'clinic_id' => null,
                'role_id' => null,
                'status' => 0,
            ]);
            $application = ClinicRegistrationApplication::query()->create([
                'user_id' => $user->id,
                'clinic_name' => $validated['clinic_name'],
                'clinic_phone' => $validated['clinic_phone'],
                'clinic_address' => $validated['clinic_address'],
                'status' => ClinicRegistrationApplication::PENDING,
            ]);

            return [$user, $application];
        });

        return $this->created('申请已提交，请等待超级管理员审核', [
            'user_id' => $user->id,
            'application_id' => $application->id,
            'application_status' => 'pending',
        ]);
    }

    /**
     * 用户登录
     *
     * 验证账号密码，为本次登录生成7天有效期的Token
     *
     * @param  LoginRequest  $request  登录请求（已验证）
     * @return JsonResponse 包含token和用户信息
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = User::where('username', $validated['username'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->unauthorized('账号或密码错误');
        }

        if ($user->status !== 1) {
            $application = ClinicRegistrationApplication::query()->where('user_id', $user->id)->latest('id')->first();
            if ($application?->status === ClinicRegistrationApplication::PENDING) {
                return $this->error('诊所申请正在审核中', ['application_status' => 'pending'], 40330, 403);
            }
            if ($application?->status === ClinicRegistrationApplication::REJECTED) {
                return $this->error('诊所申请未通过，请根据原因修改后联系管理员', [
                    'application_status' => 'rejected',
                    'review_remark' => $application->review_remark,
                ], 40331, 403);
            }

            return $this->unauthorized('账号已被禁用，请联系管理员');
        }

        // 允许同一账号多端同时在线：每次登录签发独立token，不清理其他有效登录态。
        $expireTime = now()->addDays(7);
        $token = $user->createToken('login-token-'.$user->id, ['*'], $expireTime)->plainTextToken;

        $user->update(['last_login_time' => now()]);
        $user->load(['role', 'clinic']);

        return $this->success('登录成功', [
            'token' => $token,
            'token_expire' => $expireTime->toDateTimeString(),
            'user' => $user->toArray(),
        ]);
    }

    /**
     * 用户退出登录
     *
     * 撤销当前访问令牌
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        if (! $user) {
            return $this->unauthorized('未登录或Token已过期');
        }

        $user->currentAccessToken()->delete();

        return $this->success('退出登录成功');
    }

    /**
     * 获取当前用户信息
     *
     * 返回用户基本信息、角色、诊所、权限列表等
     */
    public function info(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        if (! $user) {
            return $this->unauthorized('未登录');
        }

        $user->load(['role', 'deptRelations.department']);

        // 获取用户主科室（优先 is_primary=1，否则取第一个）
        $primaryDept = $user->deptRelations
            ->sortByDesc('is_primary')
            ->first();
        $context = $request->attributes->get('workspace_context');
        $workspaceData = app(WorkspaceService::class)->snapshot(
            $user,
            $context instanceof WorkspaceContext ? $context : null
        );

        return $this->success('获取用户信息成功', [
            'id' => $user->id,
            'username' => $user->username,
            'real_name' => $user->real_name,
            'phone' => $user->phone,
            'gender' => $user->gender,
            'status' => $user->status,
            'department' => $primaryDept?->department,
            'is_super_admin' => $user->isSuperAdmin(),
            'last_login_time' => $user->last_login_time?->toDateTimeString(),
            ...$workspaceData,
        ]);
    }

    /**
     * 修改密码
     *
     * 验证旧密码后更新，并强制重新登录（删除所有token）
     *
     * @param  ChangePasswordRequest  $request  修改密码请求（已验证）
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        if (! Hash::check($validated['old_password'], $user->password)) {
            return $this->error('旧密码错误');
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);
        $user->tokens()->delete();

        return $this->success('密码修改成功，请重新登录');
    }

    /**
     * 更新个人资料
     *
     * 用户更新自己的基本信息（姓名、手机、头像等）
     *
     * @param  UpdateProfileRequest  $request  更新资料请求（已验证）
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $updateData = array_filter($request->validated(), fn ($value) => $value !== null);

        if (empty($updateData)) {
            return $this->error('没有需要更新的数据');
        }

        $user->update($updateData);
        $user->load(['role', 'clinic']);

        return $this->success('用户信息更新成功', $user->toArray());
    }

    /**
     * 获取用户列表（管理员）
     *
     * 超级管理员可查看所有用户，诊所管理员只能查看本诊所用户
     * 医生、护士、前台可以查看本诊所用户（用于挂号选择医生等场景）
     * 支持按用户名、姓名、手机、角色、诊所、状态筛选
     *
     * @return JsonResponse 分页用户列表
     */
    public function getUserList(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        // 放宽权限：医生、护士、前台也可以获取用户列表（用于挂号选择医生等）
        // 但只能查看本诊所的用户
        $query = User::with([
            'clinics:id,name,organization_id',
            'organizationMemberships' => fn ($membershipQuery) => $membershipQuery
                ->where('organization_id', app(WorkspaceContext::class)->organizationId)
                ->with('role:id,name,code'),
        ]);

        $context = app(WorkspaceContext::class);
        $clinicFilter = (int) $request->input('clinic_id', 0);
        $roleFilter = (int) $request->input('role_id', 0);
        $query->whereHas('clinics', function ($clinicQuery) use ($context, $clinicFilter, $roleFilter) {
            $clinicQuery->where('clinic_infos.organization_id', $context->organizationId)
                ->where('user_clinics.status', 1)
                ->whereNull('user_clinics.deleted_at')
                ->when($clinicFilter > 0, fn ($q) => $q->where('clinic_infos.id', $clinicFilter))
                ->when($roleFilter > 0, fn ($q) => $q->where('user_clinics.role_id', $roleFilter));
        });

        // 应用过滤器
        $filter = new GetUserListFilter($query, $request->except(['clinic_id', 'role_id']));
        $query = $filter->apply();

        $users = $query->orderBy('created_at', 'desc')->paginate($request->input('size', 20));
        $roleNames = Role::query()
            ->whereIn('id', $users->getCollection()->flatMap(
                fn (User $member) => $member->clinics->pluck('pivot.role_id')
            )->filter()->unique())
            ->pluck('name', 'id');
        $users->getCollection()->each(function (User $member) use ($roleNames) {
            $member->clinics->each(function ($clinic) use ($roleNames) {
                $clinic->pivot->setAttribute('role_name', $roleNames[(int) $clinic->pivot->role_id] ?? '');
            });
        });

        return $this->paginateData($users, '获取用户列表成功');
    }

    /**
     * 创建用户（管理员）
     *
     * 超级管理员可为任意诊所创建用户，诊所管理员只能为本诊所创建
     *
     * @param  CreateUserRequest  $request  创建用户请求（已验证）
     */
    public function createUser(CreateUserRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');

        if ($error = $this->checkAdminPermission($user, '创建用户')) {
            return $error;
        }

        $validated = $request->validated();

        foreach ($validated['memberships'] as $membership) {
            app(WorkspaceService::class)->assertClinicBelongsToOrganization(
                (int) $membership['clinic_id'],
                app(WorkspaceContext::class)->organizationId
            );
            app(EditionEntitlementService::class)->assertClinicWritable(
                app(WorkspaceContext::class)->organizationId,
                (int) $membership['clinic_id'],
            );
            if ($error = $this->validateRoleAssignmentScope($user, $membership['role_id'], (int) $membership['clinic_id'])) {
                return $error;
            }
        }

        $newUser = DB::transaction(function () use ($validated, $user) {
            $newUser = User::query()->create([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'real_name' => $validated['real_name'],
                'phone' => $validated['phone'],
                'clinic_id' => null,
                'role_id' => null,
                'gender' => $validated['gender'] ?? 0,
                'creator_id' => $user->id,
                'avatar' => $validated['avatar'] ?? null,
                'status' => $validated['status'] ?? 1,
            ]);
            foreach ($validated['memberships'] as $index => $membership) {
                DB::table('user_clinics')->insert([
                    'user_id' => $newUser->id,
                    'clinic_id' => $membership['clinic_id'],
                    'role_id' => $membership['role_id'],
                    'is_primary' => (bool) ($membership['is_primary'] ?? $index === 0),
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            app(SoleDoctorOwnershipService::class)->syncForUser((int) $newUser->id);

            return $newUser;
        });

        $newUser->refresh()->load(['clinics:id,name,organization_id']);

        return $this->created('用户创建成功', $newUser->toArray());
    }

    /**
     * 更新用户（管理员）
     *
     * 可更新用户基本信息、角色、状态等
     * 非超级管理员不能修改用户的诊所归属
     *
     * @param  UpdateUserRequest  $request  更新用户请求（已验证）
     * @param  int  $id  目标用户ID
     */
    public function updateUser(UpdateUserRequest $request, int $id): JsonResponse
    {
        $currentUser = $request->user('sanctum');

        if ($error = $this->checkAdminPermission($currentUser, '更新用户')) {
            return $error;
        }

        [$targetUser, $error] = $this->findAndCheckUser($currentUser, $id, '更新');
        if ($error) {
            return $error;
        }

        $validated = $request->validated();

        $organizationId = app(WorkspaceContext::class)->organizationId;
        if (isset($validated['memberships'])) {
            foreach ($validated['memberships'] as $membership) {
                app(WorkspaceService::class)->assertClinicBelongsToOrganization((int) $membership['clinic_id'], $organizationId);
                app(EditionEntitlementService::class)->assertClinicWritable(
                    $organizationId,
                    (int) $membership['clinic_id'],
                );
                if ($error = $this->validateRoleAssignmentScope($currentUser, $membership['role_id'], (int) $membership['clinic_id'])) {
                    return $error;
                }
            }
        }

        // 过滤更新数据：clinic_id 和 role_id 允许为 null，其他字段过滤 null 值
        $updateData = [];
        foreach ($validated as $key => $value) {
            if (in_array($key, ['memberships', 'clinic_id', 'role_id'], true)) {
                continue;
            } elseif ($key === 'avatar') {
                $updateData[$key] = $value;
            } elseif ($value !== null) {
                $updateData[$key] = $value;
            }
        }

        // 密码需要加密
        if (isset($updateData['password'])) {
            $updateData['password'] = Hash::make($updateData['password']);
        }

        if (empty($updateData) && ! isset($validated['memberships'])) {
            return $this->error('没有需要更新的数据');
        }

        DB::transaction(function () use ($targetUser, $updateData, $validated, $organizationId) {
            if ($updateData !== []) {
                $targetUser->update($updateData);
            }
            if (! isset($validated['memberships'])) {
                app(SoleDoctorOwnershipService::class)->syncForUser((int) $targetUser->id);
                return;
            }
            $organizationClinicIds = DB::table('clinic_infos')->where('organization_id', $organizationId)->pluck('id');
            DB::table('user_clinics')
                ->where('user_id', $targetUser->id)
                ->whereIn('clinic_id', $organizationClinicIds)
                ->update(['status' => 0, 'updated_at' => now()]);
            foreach ($validated['memberships'] as $index => $membership) {
                DB::table('user_clinics')->updateOrInsert(
                    ['user_id' => $targetUser->id, 'clinic_id' => $membership['clinic_id']],
                    [
                        'role_id' => $membership['role_id'],
                        'is_primary' => (bool) ($membership['is_primary'] ?? $index === 0),
                        'status' => 1,
                        'deleted_at' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
            app(SoleDoctorOwnershipService::class)->syncForUser((int) $targetUser->id);
        });
        $targetUser->refresh()->load(['clinics:id,name,organization_id']);

        return $this->success('用户更新成功', $targetUser->toArray());
    }

    /**
     * 删除用户（管理员）
     *
     * 软删除用户并清除其所有token
     * 不能删除自己和超级管理员
     *
     * @param  int  $id  目标用户ID
     */
    public function deleteUser(Request $request, int $id): JsonResponse
    {
        $currentUser = $request->user('sanctum');

        if ($error = $this->checkAdminPermission($currentUser, '删除用户')) {
            return $error;
        }

        [$targetUser, $error] = $this->findAndCheckUser($currentUser, $id, '删除', false);
        if ($error) {
            return $error;
        }

        if ($error = $this->ensureCanDeactivateOrganizationManager($targetUser->id)) {
            return $error;
        }

        DB::transaction(function () use ($targetUser) {
            $targetUser->delete();
            $targetUser->tokens()->delete();
            app(SoleDoctorOwnershipService::class)->syncForUser((int) $targetUser->id);
        });

        return $this->success('用户删除成功');
    }

    /**
     * 启用/禁用用户（管理员）
     *
     * 切换用户状态，禁用时清除其所有token强制下线
     * 不能操作自己和超级管理员
     *
     * @param  int  $id  目标用户ID
     */
    public function toggleUserStatus(Request $request, int $id): JsonResponse
    {
        $currentUser = $request->user('sanctum');

        if ($error = $this->checkAdminPermission($currentUser, '操作用户状态')) {
            return $error;
        }

        [$targetUser, $error] = $this->findAndCheckUser($currentUser, $id, '操作', false);
        if ($error) {
            return $error;
        }

        $newStatus = $targetUser->status === 1 ? 0 : 1;
        if ($newStatus === 0 && ($error = $this->ensureCanDeactivateOrganizationManager($targetUser->id))) {
            return $error;
        }
        DB::transaction(function () use ($targetUser, $newStatus) {
            $targetUser->update(['status' => $newStatus]);
            app(SoleDoctorOwnershipService::class)->syncForUser((int) $targetUser->id);
        });

        // 禁用时清除token强制下线
        if ($newStatus === 0) {
            $targetUser->tokens()->delete();
        }

        return $this->success($newStatus === 1 ? '用户已启用' : '用户已禁用', $targetUser->toArray());
    }

    /**
     * 重置用户密码（管理员）
     *
     * 重置密码后清除用户所有token，强制重新登录
     *
     * @param  ResetPasswordRequest  $request  重置密码请求（已验证）
     * @param  int  $id  目标用户ID
     */
    public function resetPassword(ResetPasswordRequest $request, int $id): JsonResponse
    {
        $currentUser = $request->user('sanctum');

        if ($error = $this->checkAdminPermission($currentUser, '重置用户密码')) {
            return $error;
        }

        [$targetUser, $error] = $this->findAndCheckUser($currentUser, $id, '重置密码');
        if ($error) {
            return $error;
        }

        $targetUser->update(['password' => Hash::make($request->validated()['new_password'])]);
        $targetUser->tokens()->delete();

        return $this->success('密码重置成功');
    }
}
