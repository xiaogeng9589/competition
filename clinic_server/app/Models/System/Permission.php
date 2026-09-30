<?php

namespace App\Models\System;
use App\Models\Organization\ClinicFeature;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permission extends BaseModel
{
    use HasFactory, SoftDeletes;

    // 可批量赋值的字段（对应迁移表所有字段，排除主键、软删除、时间戳）
    protected $fillable = [
        'name',
        'code',
        'parent_id',
        'type',
        'workspace_type',
        'feature_id',
        'is_system',
        'status',
    ];

    // 字段类型转换（确保状态/数值类型正确）
    protected $casts = [
        'parent_id' => 'integer',
        'type' => 'integer',
        'feature_id' => 'integer',
        'is_system' => 'boolean',
        'status' => 'integer',
    ];

    // 关联角色（多对多：一个权限可属于多个角色）
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,          // 关联模型
            'role_permissions',   // 中间表名
            'perm_id',            // 当前模型在中间表的外键
            'role_id'             // 关联模型在中间表的外键
        )->withTimestamps()->withTrashed();
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(ClinicFeature::class, 'feature_id');
    }
}
