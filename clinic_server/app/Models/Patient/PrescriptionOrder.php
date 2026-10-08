<?php

namespace App\Models\Patient;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;
use App\Models\Clinic\ClinicInfo;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrescriptionOrder extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    // 处方状态常量
    const STATUS_PENDING = 1;      // 未审核

    const STATUS_AUDITED = 2;      // 已审核（待调配）

    const STATUS_DISPENSED = 3;    // 已发药

    const STATUS_INVALID = 4;     // 已作废

    const STATUS_DISPENSING = 5;  // 调配中

    const STATUS_READY = 6;       // 待取药

    const STATUS_REJECTED = 7;    // 审方退回

    protected $fillable = [
        'clinic_id',
        'visit_id',
        'patient_id',
        'doctor_id',
        'no',
        'type',
        'status',
        'inventory_status',
        'inventory_message',
        'inventory_reserved_at',
        'amount',
        'invalid_reason',
        'review_staff',
        'dispense_staff',
        'dispense_operator',
        'reviewer_id',
        'reviewer_name',
        'reviewer_username',
        'reviewer_role_name',
        'reviewed_at',
        'dispenser_id',
        'dispense_time',
        'dispense_remark',
    ];

    protected $casts = [
        'review_staff' => 'array',
        'dispense_staff' => 'array',
        'dispense_operator' => 'array',
        'clinic_id' => 'integer',
        'visit_id' => 'integer',
        'patient_id' => 'integer',
        'doctor_id' => 'integer',
        'dispenser_id' => 'integer',
        'reviewer_id' => 'integer',
        'reviewed_at' => 'datetime',
        'status' => 'integer',
        'inventory_reserved_at' => 'datetime',
        'amount' => 'decimal:2',
        'dispense_time' => 'datetime',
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

    // 关联调配人/发药人（多对一）
    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispenser_id')->withTrashed();
    }

    // 关联处方药品明细（一对多）
    public function drugItems(): HasMany
    {
        return $this->hasMany(PrescriptionDrugItem::class, 'prescription_id')->withTrashed();
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => '未审核',
            self::STATUS_AUDITED => '待调配',
            self::STATUS_DISPENSING => '调配中',
            self::STATUS_READY => '待取药',
            self::STATUS_DISPENSED => '已发药',
            self::STATUS_INVALID => '已作废',
            self::STATUS_REJECTED => '审方退回',
            default => '未知',
        };
    }
}
