<?php

namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugTraceRecord extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory;

    protected $fillable = [
        'clinic_id', 'drug_id', 'batch_id', 'trace_type',
        'related_type', 'related_id', 'quantity', 'balance',
        'operator_id', 'operate_time', 'remark'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'balance' => 'decimal:2',
        'operate_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class);
    }

    // 关联药品
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class);
    }

    // 关联批次
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DrugBatch::class);
    }

    // 关联操作人
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
