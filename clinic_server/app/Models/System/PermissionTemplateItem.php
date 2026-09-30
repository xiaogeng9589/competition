<?php

namespace App\Models\System;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermissionTemplateItem extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'template_id',
        'perm_id'
    ];

    protected $casts = [
        'template_id' => 'integer',
        'perm_id' => 'integer'
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(PermissionTemplate::class, 'template_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'perm_id');
    }
}
