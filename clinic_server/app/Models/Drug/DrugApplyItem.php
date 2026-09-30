<?php

namespace App\Models\Drug;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class DrugApplyItem extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'apply_id', 'drug_id', 'apply_quantity', 'actual_quantity', 'purpose'
    ];

    protected $casts = [
        'apply_id' => 'integer',
        'drug_id' => 'integer',
        'apply_quantity' => 'decimal:2',
        'actual_quantity' => 'decimal:2'
    ];

    // 关联领用申请（多对一）
    public function apply(): BelongsTo
    {
        return $this->belongsTo(DrugApply::class, 'apply_id')->withTrashed();

    }

    // 关联药品（多对一）
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class)->withTrashed();
    }
}