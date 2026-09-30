<?php

namespace App\Models\Patient;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosisOrder extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'visit_id', 'patient_id', 'doctor_id',
        'chief_complaint', 'diagnosis_type', 'icd_code', 'diagnosis_name',
        'diagnosis_desc', 'severity', 'tcm_syndrome', 'tcm_tongue',
        'tcm_pulse', 'tcm_treatment_method', 'treatment_plan',
        'medical_advice', 'follow_up_date', 'archive_status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'visit_id' => 'integer',
        'patient_id' => 'integer',
        'doctor_id' => 'integer',
        'diagnosis_type' => 'integer',
        'severity' => 'integer',
        'archive_status' => 'integer',
        'follow_up_date' => 'date',
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联就诊记录（多对一）
    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisitRecord::class, 'visit_id')->withTrashed();
    }

    // 关联患者（多对一）
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientInfo::class)->withTrashed();
    }

    // 关联医生（多对一）
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }
}
