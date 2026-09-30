<?php

namespace App\Models\Patient;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientNursingRecord extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'patient_id', 'visit_id', 'nurse_id', 'type', 'content', 'nursing_time'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'visit_id' => 'integer',
        'nurse_id' => 'integer',
        'nursing_time' => 'datetime'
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

    // 关联就诊记录（多对一）
    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisitRecord::class, 'visit_id')->withTrashed();
    }

    // 关联护士（多对一）
    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id')->withTrashed();
    }
}
