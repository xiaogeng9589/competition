<?php

namespace App\Models\Fee;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PatientInfo;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SettlementRecord extends BaseModel
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'no',
        'total',
        'discount',
        'actual_pay',
        'pay_type',
        'insurance_pay',
        'personal_pay',
        'pay_no',
        'pay_time',
        'status',
        'operator_id',
        'receipt_url',
        'medicare_trans_id',
        'fund_pay',
        'acct_pay',
        'cash_pay',
        'pre_settle_info', 'payment_breakdown', 'rounding_adjustment'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'patient_id' => 'integer',
        'total' => 'decimal:2',
        'discount' => 'decimal:2',
        'actual_pay' => 'decimal:2',
        'insurance_pay' => 'decimal:2',
        'personal_pay' => 'decimal:2',
        'pay_time' => 'datetime',
        'status' => 'integer',
        'operator_id' => 'integer',
        'fund_pay' => 'decimal:2',
        'acct_pay' => 'decimal:2',
        'cash_pay' => 'decimal:2',
        'payment_breakdown' => 'array',
        'rounding_adjustment' => 'decimal:2',
        'pre_settle_info' => 'json'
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

    // 关联操作人（多对一）
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    // 关联退费申请（一对多）
    public function refundApplies(): HasMany
    {
        return $this->hasMany(RefundApply::class, 'settle_id')->withTrashed();
    }
}
