<?php

namespace App\Models\System;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Config extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'key', 'value', 'clinic_id', 'description'
    ];

    protected $casts = [
        'clinic_id' => 'integer'
    ];

    // 关联诊所（多对一：一个参数属于一个诊所）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }
}