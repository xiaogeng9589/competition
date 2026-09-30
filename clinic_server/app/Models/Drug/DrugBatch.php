<?php

namespace App\Models\Drug;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use App\Traits\Filterable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugBatch extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use Filterable;

    protected $fillable = [
        'clinic_id', 'drug_id', 'batch_no', 'production_date', 'expiry_date',
        'quantity', 'purchase_price', 'sell_price', 'supplier', 'manufacturer', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'drug_id' => 'integer',
        'production_date' => 'date',
        'expiry_date' => 'date',
        'quantity' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'status' => 'integer'
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联药品
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class)->withTrashed();
    }

    // 关联入库记录
    public function inStocks(): HasMany
    {
        return $this->hasMany(DrugInStock::class, 'batch_id')->withTrashed();
    }

    // 关联出库记录
    public function outStocks(): HasMany
    {
        return $this->hasMany(DrugOutStock::class, 'batch_id')->withTrashed();
    }

    // 作用域：有库存的批次
    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }

    // 作用域：近效期批次（默认90天内）
    public function scopeNearExpiry($query, $days = 90)
    {
        $targetDate = Carbon::now()->addDays($days);
        return $query->where('expiry_date', '<=', $targetDate)
            ->where('expiry_date', '>=', Carbon::now());
    }

    // 作用域：已过期批次
    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', Carbon::now());
    }

    // 作用域：正常批次
    public function scopeNormal($query)
    {
        return $query->where('status', 1);
    }

    // 获取剩余天数
    public function getRemainingDaysAttribute()
    {
        return Carbon::now()->diffInDays($this->expiry_date, false);
    }

    // 判断是否近效期
    public function isNearExpiry($days = 90)
    {
        return $this->remaining_days <= $days && $this->remaining_days > 0;
    }

    // 判断是否已过期
    public function isExpired()
    {
        return $this->remaining_days < 0;
    }
}
