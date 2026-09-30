<?php

namespace App\Models\System;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionTemplate extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description'
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PermissionTemplateItem::class, 'template_id');
    }

    public function permissions()
    {
        return $this->belongsToMany(
            Permission::class,
            'permission_template_items',
            'template_id',
            'perm_id'
        )->withTimestamps();
    }
}
