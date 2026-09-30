<?php

namespace App\Filters;

class GetDrugInStocksFilter extends QueryFilter
{
    /**
     * 按药品ID筛选
     */
    public function drugId($value)
    {
        return $this->builder->where('drug_id', $value);
    }

    /**
     * 按开始日期筛选
     */
    public function startDate($value)
    {
        return $this->builder->where('in_time', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('in_time', '<=', $value);
    }
}
