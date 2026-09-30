<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class DepartmentIndexFilter extends QueryFilter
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
     * 按科室名称搜索
     * @param string $value
     * @return Builder
     */
    public function name(string $value): Builder
    {
        return $this->builder->where('name', 'like', "%{$value}%");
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
    public function leaderId(int $value): Builder
    {
        return $this->builder->where('leader_id', $value);
    }

    /**
     * 按关键词搜索（科室名称、描述）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
              ->orWhere('description', 'like', "%{$value}%");
        });
    }
}
