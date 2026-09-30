<?php

namespace App\Models\Drug;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugCategory extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use Filterable;

    protected $fillable = [
        'clinic_id', 'parent_id', 'name', 'code', 'description', 'sort', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'parent_id' => 'integer',
        'sort' => 'integer',
        'status' => 'integer'
    ];

    // 获取父分类名称（不自动追加）
    public function getParentNameAttribute()
    {
        return $this->parent ? $this->parent->name : '';
    }

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联父分类
    public function parent(): BelongsTo
    {
        return $this->belongsTo(DrugCategory::class, 'parent_id')->withTrashed();
    }

    // 关联子分类
    public function children(): HasMany
    {
        return $this->hasMany(DrugCategory::class, 'parent_id')->withTrashed();
    }

    // 关联药品
    public function drugs(): HasMany
    {
        return $this->hasMany(DrugInfo::class, 'category_id')->withTrashed();
    }

    // 作用域：启用的分类
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    // 作用域：顶级分类
    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }
}
