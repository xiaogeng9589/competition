<?php

namespace App\Models\System;

use App\Models\Chat\ChatMessage;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationMember;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

// 继承 Authenticatable 以支持 Laravel 认证
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'role_id',
        'username',
        'real_name',
        'password',
        'phone',
        'gender',
        'creator_id',
        'avatar',
        'status',
        'last_login_time',
    ];

    // 隐藏敏感字段（返回数据时不显示）
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'role_id' => 'integer',
        'gender' => 'integer',
        'creator_id' => 'integer',
        'status' => 'integer',
        'last_login_time' => 'datetime',
    ];

    /**
     * 为数组/JSON序列化准备日期格式
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        // 将 DateTimeInterface 转换为 Carbon 实例以确保有 setTimezone 方法
        $carbon = \Carbon\Carbon::instance($date);

        return $carbon->setTimezone('Asia/Shanghai')->format('Y-m-d H:i:s');
    }

    // 关联角色（多对一：一个用户属于一个角色）
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }

    // 关联诊所（多对一：一个用户属于一个诊所）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 可切换诊所（多门店）
    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(ClinicInfo::class, 'user_clinics', 'user_id', 'clinic_id')
            ->withPivot(['role_id', 'department_id', 'is_primary', 'status'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at')
            ->wherePivot('status', 1);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members', 'user_id', 'organization_id')
            ->withPivot(['role_id', 'role_code', 'status'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at')
            ->wherePivot('status', 1);
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    /**
     * 获取用户可访问的诊所列表
     */
    public function accessibleClinics(): Collection
    {
        if ($this->isSuperAdmin()) {
            return ClinicInfo::query()
                ->orderBy('id')
                ->get(['id', 'name', 'short_name']);
        }

        $clinics = $this->clinics()
            ->orderByPivot('is_primary', 'desc')
            ->orderBy('clinic_infos.id')
            ->get(['clinic_infos.id', 'clinic_infos.name', 'clinic_infos.short_name']);

        if ($this->clinic_id && ! $clinics->contains('id', $this->clinic_id)) {
            $primaryClinic = ClinicInfo::query()
                ->whereKey($this->clinic_id)
                ->first(['id', 'name', 'short_name']);

            if ($primaryClinic) {
                $clinics->prepend($primaryClinic);
            }
        }

        return $clinics->values();
    }

    /**
     * 判断用户是否可访问指定诊所
     */
    public function canAccessClinic(int $clinicId): bool
    {
        if ($this->isSuperAdmin()) {
            return ClinicInfo::query()->whereKey($clinicId)->exists();
        }

        if ((int) $this->clinic_id === $clinicId) {
            return true;
        }

        return $this->clinics()->where('clinic_infos.id', $clinicId)->exists();
    }

    // 关联操作日志（一对多：一个用户有多个操作日志）
    public function operationLogs(): HasMany
    {
        return $this->hasMany(OperationLog::class)->withTrashed();
    }

    // 关联科室医生关联记录（一对多：一个医生属于多个科室）
    public function deptRelations(): HasMany
    {
        return $this->hasMany(DeptDoctorRelation::class, 'doctor_id')->withTrashed();
    }

    // 聊天相关关联
    public function conversations()
    {
        return ChatConversation::where(function ($query) {
            $query->where('user_one_id', $this->id)
                ->orWhere('user_two_id', $this->id);
        });
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    /**
     * 判断是否为超级管理员
     */
    public function isSuperAdmin(): bool
    {
        // 超级管理员角色编码为SUPER（对应你之前填充的角色）
        return $this->role && $this->role->code === 'SUPER';
    }

    /**
     * 判断是否为诊所管理员
     */
    public function isClinicAdmin(): bool
    {
        if (app()->bound(WorkspaceContext::class)) {
            $context = app(WorkspaceContext::class);

            return $context->isClinic() && in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true);
        }

        // 纯管理员与单人诊所“负责人兼医生”均具有本门店管理权。
        return $this->role && in_array($this->role->code, ['ADMIN', 'DOCTOR_ADMIN'], true);
    }

    /**
     * 获取用户菜单权限编码（type=1，去重）
     * 用于前端路由过滤（filterMenuByPermissions）
     */
    public function getAllPermissionCodes(): array
    {
        if ($this->isSuperAdmin()) {
            // 超级管理员返回所有菜单权限编码
            return Permission::where('type', 1)->pluck('code')->toArray();
        }

        if (app()->bound(WorkspaceContext::class)) {
            return app(WorkspaceContext::class)->permissionCodes(1);
        }

        if (! $this->role) {
            return [];
        }

        // 兼容未经过工作空间中间件的旧调用。角色范围现在由 roles 自身的
        // scope_type / organization_id / clinic_id 描述，不再存放在授权中间表。
        return $this->role->permissions()
            ->where('type', 1)
            ->pluck('code')
            ->unique()
            ->toArray();
    }

    /**
     * 获取用户按钮权限编码（type=2，去重）
     * 用于前端 v-auth 指令按钮级权限控制
     */
    public function getButtonPermissionCodes(): array
    {
        if ($this->isSuperAdmin()) {
            // 超级管理员拥有所有按钮权限
            return Permission::where('type', 2)->pluck('code')->toArray();
        }

        if (app()->bound(WorkspaceContext::class)) {
            return app(WorkspaceContext::class)->permissionCodes(2);
        }

        if (! $this->role) {
            return [];
        }

        // 兼容未经过工作空间中间件的旧调用；门店范围由角色自身字段决定。
        return $this->role->permissions()
            ->where('type', 2)
            ->pluck('code')
            ->unique()
            ->toArray();
    }

    /**
     * 判断用户是否拥有指定权限（单个）
     *
     * @param  string  $permCode  权限编码（如PATIENT_CREATE）
     */
    public function hasPermission(string $permCode): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $allPerms = array_merge(
            $this->getAllPermissionCodes(),
            $this->getButtonPermissionCodes()
        );

        return in_array($permCode, $allPerms);
    }

    /**
     * 判断用户是否拥有指定权限（多个，满足一个即可）
     *
     * @param  array  $permCodes  权限编码数组
     */
    public function hasAnyPermission(array $permCodes): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userPerms = array_merge(
            $this->getAllPermissionCodes(),
            $this->getButtonPermissionCodes()
        );

        return ! empty(array_intersect($permCodes, $userPerms));
    }

    /**
     * 判断用户是否拥有指定权限（多个，全部满足）
     *
     * @param  array  $permCodes  权限编码数组
     */
    public function hasAllPermissions(array $permCodes): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userPerms = array_merge(
            $this->getAllPermissionCodes(),
            $this->getButtonPermissionCodes()
        );

        return empty(array_diff($permCodes, $userPerms));
    }

    /**
     * 判断用户是否属于指定角色（单个）
     * 支持前缀匹配：如角色编码为 DOCTOR_DRUG 时，hasRole('DOCTOR') 也返回 true
     *
     * @param  string  $roleCode  角色编码（如DOCTOR）
     */
    public function hasRole(string $roleCode): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (app()->bound(WorkspaceContext::class)) {
            $code = app(WorkspaceContext::class)->roleCode;

            return $code === $roleCode || str_starts_with($code, $roleCode.'_');
        }

        $code = $this->role->code;

        // 精确匹配 或 前缀匹配（角色编码以 roleCode_ 开头）
        return $code === $roleCode || str_starts_with($code, $roleCode.'_');
    }

    /**
     * 搜索用户（用于用户列表查询）
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query  查询构建器
     * @param  array  $filters  搜索条件
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch($query, array $filters = [])
    {
        if (isset($filters['username'])) {
            $query->where('username', 'like', '%'.$filters['username'].'%');
        }

        if (isset($filters['real_name'])) {
            $query->where('real_name', 'like', '%'.$filters['real_name'].'%');
        }

        if (isset($filters['phone'])) {
            $query->where('phone', 'like', '%'.$filters['phone'].'%');
        }

        if (isset($filters['role_id'])) {
            $query->where('role_id', $filters['role_id']);
        }

        if (isset($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (isset($filters['creator_id'])) {
            $query->where('creator_id', $filters['creator_id']);
        }

        return $query;
    }
}
