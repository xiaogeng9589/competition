<?php

namespace App\Models\System;
use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PatientInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientMessage extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'clinic_id', 'patient_id', 'type', 'title', 'content', 'channel', 
        'status', 'is_read', 'sender_id', 'send_time', 'relate_id', 'related_type'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'sender_id' => 'integer',
        'status' => 'integer',
        'is_read' => 'boolean',
        'send_time' => 'datetime',
        'relate_id' => 'integer'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联患者（多对一）
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientInfo::class)->withTrashed();
    }
    
    // 关联用户（多对一）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
    
    // 关联发送者（多对一）
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }
}
