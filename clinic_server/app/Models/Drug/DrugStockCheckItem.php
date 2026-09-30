<?php
namespace App\Models\Drug;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugStockCheckItem extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'check_id', 'drug_id', 'system_stock', 'actual_stock', 'difference', 'difference_reason', 'is_adjusted'
    ];

    protected $casts = [
        'check_id' => 'integer',
        'drug_id' => 'integer',
        'system_stock' => 'decimal:2',
        'actual_stock' => 'decimal:2',
        'difference' => 'decimal:2',
        'is_adjusted' => 'integer'
    ];

    // 关联盘点单（多对一）
    public function check(): BelongsTo
    {
        return $this->belongsTo(DrugStockCheck::class, 'check_id')->withTrashed();
    }

    // 关联药品（多对一）
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class)->withTrashed();
    }
}