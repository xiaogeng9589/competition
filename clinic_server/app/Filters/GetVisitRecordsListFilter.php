<?php

namespace App\Filters;

class GetVisitRecordsListFilter extends QueryFilter
{
    /**
     * 按搜索关键词筛选（患者姓名或手机号）
     */
    public function search($value)
    {
        return $this->builder->whereHas('patient', function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
              ->orWhere('phone', 'like', "%{$value}%");
        });
    }

    /**
     * 按状态筛选
     */
    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    /**
     * 按开始日期筛选
     */
    public function startDate($value)
    {
        return $this->builder->where('visit_time', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('visit_time', '<=', $value);
    }
}
