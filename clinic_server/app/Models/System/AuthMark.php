<?php

namespace App\Models\System;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthMark extends BaseModel
{
    use HasFactory;

    protected $table = 'auth_marks';
    
    protected $fillable = [
        'menu_id', 'auth_mark', 'title', 'per_code'
    ];
    
    // 关联菜单（多对一：一个按钮权限属于一个菜单）
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menus::class, 'menu_id');
    }
}