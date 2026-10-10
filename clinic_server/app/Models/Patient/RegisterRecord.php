<?php

namespace App\Models\Patient;
use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PatientInfo;
use App\Models\Clinic\ClinicDepartment;
use App\Models\System\User;
use App\Models\Patient\QueueCallRecord;

class RegisterRecord extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'patient_id', 'dept_id', 'doctor_id', 'type', 'register_type', 'visit_kind', 'fee', 'register_time', 'visit_date', 'time_period', 'visit_time', 'occupies_slot', 'queue_no', 'status', 'cancel_reason'
    ];

    protected $casts = [
        'occupies_slot' => 'boolean',
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'dept_id' => 'integer',
        'doctor_id' => 'integer',
        'fee' => 'decimal:2',
        'register_time' => 'datetime',
        'visit_date' => 'date',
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

    // 关联排队叫号记录（一对多）
    public function queueCalls(): HasMany
    {
        return $this->hasMany(QueueCallRecord::class)->withTrashed();
    }

    public function visitRecords(): HasMany
    {
        return $this->hasMany(PatientVisitRecord::class, 'register_id')->withTrashed();
    }
}
