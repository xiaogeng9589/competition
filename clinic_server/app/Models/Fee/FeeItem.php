<?php

namespace App\Models\Fee;
use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeItem extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'visit_id',
        'type',
        'relate_id',
        'service_item_id',
        'amount',
        'discount',
        'actual_amount',
        'discount_reason',
        'status',
        'is_held',
        'paid_at', 'settlement_id', 'settled_amount'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'visit_id' => 'integer',
        'relate_id' => 'integer',
        'service_item_id' => 'integer',
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'status' => 'integer',
        'is_held' => 'boolean',
        'settlement_id' => 'integer',
        'settled_amount' => 'decimal:2',
        'paid_at' => 'datetime'
    ];

    // 状态常量
    const STATUS_UNPAID = 1;   // 待付款
    const STATUS_PAID = 2;     // 已付款
    const STATUS_ARREARS = 3;  // 欠费
    const STATUS_REFUNDED = 4; // 已退费

    const STATUS_CLOSED = 5; // 已关闭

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
}
