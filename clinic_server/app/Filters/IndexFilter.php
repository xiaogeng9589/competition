<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class IndexFilter extends QueryFilter
{
    /**
     * 按关键词搜索（诊所名称、地址、电话）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
                ->orWhere('address', 'like', "%{$value}%")
                ->orWhere('phone', 'like', "%{$value}%");
        });
    }

    /**
     * 按诊所名称搜索
     * @param string $value
     * @return Builder
     */
    public function name(string $value): Builder
    {
        return $this->builder->where('name', 'like', "%{$value}%");
    }

    /**
     * 按地址搜索
     * @param string $value
     * @return Builder
     */
    public function address(string $value): Builder
    {
        return $this->builder->where('address', 'like', "%{$value}%");
    }

    /**
     * 按电话搜索
     * @param string $value
     * @return Builder
     */
    public function phone(string $value): Builder
    {
        return $this->builder->where('phone', 'like', "%{$value}%");
    }

    /**
     * 按状态筛选
     * @param int $value
     * @return Builder
     */
    public function status(int $value): Builder
    {
        return $this->builder->where('status', $value);
    }

    /**
     * 按负责人ID筛选
     * @param int $value
     * @return Builder
     */
    public function principalId(int $value): Builder
    {
        return $this->builder->where('principal_id', $value);
    }

    /**
     * 按诊所类型筛选
     * @param int $value
     * @return Builder
     */
    public function clinicType(int $value): Builder
    {
        return $this->builder->where('clinic_type', $value);
    }
}
