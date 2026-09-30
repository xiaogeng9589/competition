<?php

namespace App\Filters;

class GetDrugOutStocksFilter extends QueryFilter
{
    /**
     * 按药品ID筛选
     */
    public function drugId($value)
    {
        return $this->builder->where('drug_id', $value);
    }

    /**
     * 按处方ID筛选
     */
    public function prescriptionId($value)
    {
        return $this->builder->where('prescription_id', $value);
    }

    /**
     * 按出库类型筛选
     */
    public function type($value)
    {
        return $this->builder->where('type', $value);
    }

    /**
     * 按开始日期筛选
     */
    public function startDate($value)
    {
        return $this->builder->where('out_time', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('out_time', '<=', $value);
    }
}
