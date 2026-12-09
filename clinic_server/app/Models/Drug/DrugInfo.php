<?php

namespace App\Models\Drug;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugInfo extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory;

    protected $fillable = [
        'clinic_id',
        'medicine_id',
        'category_id',
        'code',
        'medicare_code',
        'medicare_type',
        'name',
        'generic_name',
        'spec',
        'unit',
        'manufacturer',
        'batch_no',
        'expiry_date',
        'purchase_price',
        'sell_price',
        'allow_split_sale',
        'split_price',
        'min_pack_qty',
        'min_pack_unit',
        'usage',
        'dosage',
        'dosage_unit',
        'frequency',
        'default_days',
        'remark',
        'stock',
        'type',
        'warning_stock',
        'min_stock',
        'max_stock',
        'status',
        // GSP新增字段
        'storage_condition',
        'temperature_min',
        'temperature_max',
        'humidity_min',
        'humidity_max',
        'is_light_sensitive',
        'is_special_drug',
        'special_drug_type',
        'supplier_name',
        'supplier_contact'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'medicine_id' => 'integer',
        'category_id' => 'integer',
        'expiry_date' => 'date',
        'purchase_price' => 'decimal:2',
        'sell_price' => 'decimal:2',
        'allow_split_sale' => 'integer',
        'split_price' => 'decimal:4',
        'min_pack_qty' => 'integer',
        'default_days' => 'integer',
        'stock' => 'decimal:2',
        'warning_stock' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'max_stock' => 'decimal:2',
        'status' => 'integer',
        // GSP新增字段
        'temperature_min' => 'decimal:2',
        'temperature_max' => 'decimal:2',
        'humidity_min' => 'decimal:2',
        'humidity_max' => 'decimal:2',
        'is_light_sensitive' => 'boolean',
        'is_special_drug' => 'boolean'
    ];

    // 关联药品档案（多对一）
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联分类（多对一）
    public function category(): BelongsTo
    {
        return $this->belongsTo(DrugCategory::class)->withTrashed();
    }

    // 关联批次（一对多）
    public function batches(): HasMany
    {
        return $this->hasMany(DrugBatch::class, 'drug_id')->withTrashed();
    }

    // 关联药品入库记录（一对多）
    public function inStocks(): HasMany
    {
        return $this->hasMany(DrugInStock::class)->withTrashed();
    }

    // 关联药品出库记录（一对多）
    public function outStocks(): HasMany
    {
        return $this->hasMany(DrugOutStock::class)->withTrashed();
    }

    // 关联库存盘点明细（一对多）
    public function checkItems(): HasMany
    {
        return $this->hasMany(DrugStockCheckItem::class)->withTrashed();
    }

    // 关联领用申请明细（一对多）
    public function applyItems(): HasMany
    {
        return $this->hasMany(DrugApplyItem::class)->withTrashed();
    }

    /**
     * 搜索药品（用于药品列表查询）
     * @param \Illuminate\Database\Eloquent\Builder $query 查询构建器
     * @param array $filters 搜索条件
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch($query, array $filters = [])
    {
        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['code'])) {
            $query->where('code', 'like', '%' . $filters['code'] . '%');
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        return $query;
    }

    // 作用域：启用的药品
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    // 作用域：库存不足
    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    // 作用域：库存超量
    public function scopeOverStock($query)
    {
        return $query->whereColumn('stock', '>=', 'max_stock')
            ->where('max_stock', '>', 0);
    }
}
