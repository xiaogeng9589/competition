<?php

namespace App\Models\System;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Image extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'path',
        'url',
        'size',
        'mime_type',
        'creator_id',
        'is_default'
    ];

    protected $casts = [
        'creator_id' => 'integer',
        'is_default' => 'boolean',
        'size' => 'integer'
    ];

    // 关联创建者（多对一）
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
