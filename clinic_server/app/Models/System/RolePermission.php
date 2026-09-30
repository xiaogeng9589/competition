<?php

namespace App\Models\System;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermission extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['role_id', 'perm_id'];

    protected $casts = [
        'role_id' => 'integer',
        'perm_id' => 'integer'
    ];

    // 关联角色（多对一）
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }

    // 关联权限（多对一）
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'perm_id')->withTrashed();
    }
}
