<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class GetConfigListFilter extends QueryFilter
{
    /**
     * 按诊所ID筛选
     * @param int $value
     * @return Builder
     */
    public function clinicId(int $value): Builder
    {
        return $this->builder->where('clinic_id', $value);
    }

    /**
     * 按参数键搜索
     * @param string $value
     * @return Builder
     */
    public function key(string $value): Builder
    {
        return $this->builder->where('key', 'like', "%{$value}%");
    }

    /**
     * 按参数值搜索
     * @param string $value
     * @return Builder
     */
    public function value(string $value): Builder
    {
        return $this->builder->where('value', 'like', "%{$value}%");
    }

    /**
     * 按描述搜索
     * @param string $value
     * @return Builder
     */
    public function description(string $value): Builder
    {
        return $this->builder->where('description', 'like', "%{$value}%");
    }

    /**
     * 按关键词搜索（键、值、描述）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function($q) use ($value) {
            $q->where('key', 'like', "%{$value}%")
              ->orWhere('value', 'like', "%{$value}%")
              ->orWhere('description', 'like', "%{$value}%");
        });
    }
}
