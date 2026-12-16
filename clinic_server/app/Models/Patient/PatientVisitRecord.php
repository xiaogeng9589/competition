<?php

namespace App\Models\Patient;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\ClinicDepartment;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientVisitRecord extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'register_id',
        'dept_id',
        'doctor_id',
        'visit_time',
        'complaint',
        'present_illness',
        'past_history',
        'allergy_history',
        'family_history',
        'personal_history',
        'look_diagnosis',
        'listen_diagnosis',
        'ask_diagnosis',
        'pulse_diagnosis',
        'syndrome',
        'treatment',
        'pe_temperature',
        'pe_systolic_bp',
        'pe_diastolic_bp',
        'pe_heart_rate',
        'pe_respiratory_rate',
        'pe_height',
        'pe_weight',
        'diagnosis',
        'differential_diagnosis',
        'suggestion',
        'advice_medication',
        'advice_lifestyle',
        'advice_follow_up_date',
        'advice_precautions',
        'template_type',
        'prescription_editor',
        'record_format',
        'revisit',
        'nursing_record',
        'status'
    ];

    protected $casts = [
        'prescription_editor' => 'array',
        'record_format' => 'array',
        'revisit' => 'array',
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'register_id' => 'integer',
        'dept_id' => 'integer',
        'doctor_id' => 'integer',
        'visit_time' => 'datetime',
        'pe_temperature' => 'decimal:1',
        'pe_systolic_bp' => 'integer',
        'pe_diastolic_bp' => 'integer',
        'pe_heart_rate' => 'integer',
        'pe_respiratory_rate' => 'integer',
        'pe_height' => 'integer',
        'pe_weight' => 'integer',
        'advice_follow_up_date' => 'date',
        'status' => 'integer'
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

    // 关联挂号记录（多对一）
    public function register(): BelongsTo
    {
        return $this->belongsTo(RegisterRecord::class)->withTrashed();
    }

    // 关联科室（多对一）
    public function department(): BelongsTo
    {
        return $this->belongsTo(ClinicDepartment::class, 'dept_id')->withTrashed();
    }

    // 关联医生（多对一）
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }

    // 关联诊断单（一对多）
    public function diagnosisOrders(): HasMany
    {
        return $this->hasMany(DiagnosisOrder::class, 'visit_id')->withTrashed();
    }

    // 关联处方单（一对多）
    public function prescriptionOrders(): HasMany
    {
        return $this->hasMany(PrescriptionOrder::class, 'visit_id')->withTrashed();
    }

    // 关联检查检验单（一对多）
    public function examinationOrders(): HasMany
    {
        return $this->hasMany(ExaminationOrder::class, 'visit_id')->withTrashed();
    }
}
