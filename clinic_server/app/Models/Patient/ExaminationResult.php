<?php

namespace App\Models\Patient;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExaminationResult extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_id', 'clinic_id', 'patient_id', 'executor_id', 'content', 'report_url', 'audit_status', 'auditor_id'
    ];

    protected $casts = [
        'exam_id' => 'integer',
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'executor_id' => 'integer',
        'audit_status' => 'integer',
        'auditor_id' => 'integer'
    ];

    // 关联检查单（多对一）
    public function examination(): BelongsTo
    {
        return $this->belongsTo(ExaminationOrder::class, 'exam_id')->withTrashed();
    }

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

    // 关联执行人（多对一）
    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executor_id')->withTrashed();
    }

    // 关联审核医生（多对一）
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id')->withTrashed();
    }
}
