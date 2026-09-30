<?php

namespace App\Filters;

class GetStockChecksFilter extends QueryFilter
{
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
        return $this->builder->where('check_date', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('check_date', '<=', $value);
    }
}
