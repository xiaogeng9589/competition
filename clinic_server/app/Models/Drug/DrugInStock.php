<?php

namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugInStock extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'drug_id', 'batch_id', 'in_no', 'quantity', 'price',
        'batch_no', 'production_date', 'expiry_date', 'manufacturer', 'supplier', 'remark',
        'in_time', 'operator_id',
        // GSP验收字段
        'acceptance_status', 'acceptance_person_id', 'acceptance_time', 'acceptance_remark',
        'invoice_no', 'transport_no',
        'appearance_check', 'package_check', 'label_check', 'document_check'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'drug_id' => 'integer',
        'batch_id' => 'integer',
        'quantity' => 'decimal:2',
        'price' => 'decimal:2',
        'production_date' => 'date',
        'expiry_date' => 'date',
        'in_time' => 'datetime',
        'operator_id' => 'integer',
        // GSP验收字段
        'acceptance_status' => 'integer',
        'acceptance_person_id' => 'integer',
        'acceptance_time' => 'datetime',
        'appearance_check' => 'integer',
        'package_check' => 'integer',
        'label_check' => 'integer',
        'document_check' => 'integer'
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

    // 关联操作人（多对一）
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    // 关联验收人（多对一）
    public function acceptancePerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acceptance_person_id')->withTrashed();
    }
}
