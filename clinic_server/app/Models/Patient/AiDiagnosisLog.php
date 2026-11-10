<?php

namespace App\Models\Patient;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDiagnosisLog extends Model
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'visit_record_id',
        'doctor_id',
        'input_context',
        'ai_response',
        'model_version',
        'diagnosis_adopted',
        'examination_adopted',
        'prescription_adopted',
        'advice_adopted',
        'api_latency_ms',
        'tokens_used',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'visit_record_id' => 'integer',
        'doctor_id' => 'integer',
        'input_context' => 'array',
        'ai_response' => 'array',
        'diagnosis_adopted' => 'boolean',
        'examination_adopted' => 'boolean',
        'prescription_adopted' => 'boolean',
        'advice_adopted' => 'boolean',
        'api_latency_ms' => 'integer',
        'tokens_used' => 'integer',
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class);
    }

    // 关联患者
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientInfo::class);
    }

    // 关联就诊记录
    public function visitRecord(): BelongsTo
    {
        return $this->belongsTo(PatientVisitRecord::class);
    }

    // 关联医生
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }
}
