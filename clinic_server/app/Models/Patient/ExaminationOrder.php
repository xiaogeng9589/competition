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
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExaminationOrder extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'visit_id', 'patient_id', 'doctor_id', 'type', 'part', 'requirement', 'fee', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'visit_id' => 'integer',
        'patient_id' => 'integer',
        'doctor_id' => 'integer',
        'fee' => 'decimal:2',
        'status' => 'integer'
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

    // 关联检查结果（一对多）
    public function results(): HasMany
    {
        return $this->hasMany(ExaminationResult::class, 'exam_id')->withTrashed();
    }
}
