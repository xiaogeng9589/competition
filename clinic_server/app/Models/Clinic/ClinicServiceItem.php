<?php

namespace App\Models\Clinic;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class ClinicServiceItem extends BaseModel
{
    public function scopeStandaloneExecutable(Builder $query): Builder
    {
        $query->where('enabled', true)->whereIn('category', ['治疗理疗', '其他']);
        // 依赖药品处方或耗材的操作不作为独立诊疗执行单的项目。
        foreach (['输液', '输注', '静脉', '注射', '皮试', '留置针', '输血', '雾化', '代煎', '调剂', '针头', '采血'] as $name) {
            $query->where('name', 'not like', '%'.$name.'%');
        }

        return $query;
    }

    protected $fillable = ['clinic_id', 'name', 'type', 'category', 'package_items', 'price', 'duration_minutes', 'enabled'];

    protected $casts = [
        'clinic_id' => 'integer',
        'price' => 'decimal:2',
        'duration_minutes' => 'integer',
        'package_items' => 'array',
        'enabled' => 'boolean',
    ];
}
