<?php

namespace App\Models\System;

use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;
use App\Models\Organization\Organization;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Role extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'scope_type',
        'organization_id',
        'clinic_id',
        'description',
        'is_system',
        'is_assignable',
        'status',
    ];

    protected $casts = [
        'organization_id' => 'integer',
        'clinic_id' => 'integer',
        'is_system' => 'boolean',
        'is_assignable' => 'boolean',
        'status' => 'integer',
    ];

    // 关联权限（多对多：一个角色有多个权限）
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions',
            'role_id',
            'perm_id'
        )->withTimestamps()->wherePivotNull('deleted_at');
    }

    // 关联用户（一对多：一个角色对应多个用户）
    public function users(): HasMany
    {
        return $this->hasMany(User::class)->withTrashed();
    }

    // 关联诊所（多对一：一个角色属于一个诊所）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    // 关联菜单（多对多：一个角色有多个菜单）
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menus::class,
            'role_menu',
            'role_id',
            'menu_id'
        )->wherePivotNull('deleted_at');
    }

    // 关联按钮权限（多对多：一个角色有多个按钮权限）
    public function authMarks(): BelongsToMany
    {
        return $this->belongsToMany(
            AuthMark::class,
            'role_auth_marks',
            'role_id',
            'auth_mark_id'
        )->wherePivotNull('deleted_at');
    }
}
