<?php

namespace App\Models\System;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAuthMark extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'role_auth_marks';

    protected $fillable = [
        'role_id',
        'auth_mark_id'
    ];

    // 关联角色
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // 关联按钮权限
    public function authMark(): BelongsTo
    {
        return $this->belongsTo(AuthMark::class, 'auth_mark_id');
    }
}
