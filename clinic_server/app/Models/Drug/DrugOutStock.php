<?php
namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\PrescriptionOrder;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugOutStock extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'drug_id', 'batch_id', 'out_no', 'batch_no',
        'prescription_id', 'quantity', 'price', 'type', 'remark',
        'out_time', 'operator_id', 'recipient_id',
        // GSP复核字段
        'reviewer_id', 'review_time', 'is_near_expiry', 'review_remark'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'drug_id' => 'integer',
        'batch_id' => 'integer',
        'prescription_id' => 'integer',
        'quantity' => 'decimal:2',
        'price' => 'decimal:2',
        'out_time' => 'datetime',
        'operator_id' => 'integer',
        'recipient_id' => 'integer',
        // GSP复核字段
        'reviewer_id' => 'integer',
        'review_time' => 'datetime',
        'is_near_expiry' => 'boolean'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联药品（多对一）
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class)->withTrashed();
    }

    // 关联批次（多对一）
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DrugBatch::class)->withTrashed();
    }

    // 关联处方单（多对一）
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(PrescriptionOrder::class)->withTrashed();
    }

    // 关联操作人（多对一）
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    // 关联领取人（多对一）
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id')->withTrashed();
    }

    // 关联复核人（多对一）
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }
}
