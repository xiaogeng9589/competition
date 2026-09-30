<?php
namespace App\Models\Fee;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PatientInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundApply extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'settle_id', 'patient_id', 'applicant_id', 'amount', 'reason', 'status', 'auditor_id', 'audit_time', 'reject_reason', 'refund_time', 'refund_operator_id', 'refund_type', 'refund_no'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'settle_id' => 'integer',
        'patient_id' => 'integer',
        'applicant_id' => 'integer',
        'amount' => 'decimal:2',
        'status' => 'integer',
        'auditor_id' => 'integer',
        'audit_time' => 'datetime',
        'refund_time' => 'datetime',
        'refund_operator_id' => 'integer'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联结算记录（多对一）
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(SettlementRecord::class, 'settle_id')->withTrashed();
    }

    // 关联患者（多对一）
    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientInfo::class)->withTrashed();
    }

    // 关联申请人（多对一）
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id')->withTrashed();
    }

    // 关联审核人（多对一）
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id')->withTrashed();
    }

    // 关联退费操作人（多对一）
    public function refundOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_operator_id')->withTrashed();
    }
}
