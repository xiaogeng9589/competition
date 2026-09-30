<?php

namespace App\Models\System;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationLog extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'clinic_id', 'workspace_type', 'workspace_id', 'organization_id',
        'context_role_code', 'type', 'perm_code', 'description', 'ip', 'operation_time'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'clinic_id' => 'integer',
        'workspace_id' => 'integer',
        'organization_id' => 'integer',
        'operation_time' => 'datetime'
    ];

    // 关联操作人（多对一）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }
}
