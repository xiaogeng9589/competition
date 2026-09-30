<?php

namespace App\Filters;

class GetSettlementRecordsFilter extends QueryFilter
{
    /**
     * 按患者ID筛选
     */
    public function patientId($value)
    {
        return $this->builder->where('patient_id', $value);
    }

    /**
     * 按开始日期筛选
     */
    public function startDate($value)
    {
        return $this->builder->where('pay_time', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('pay_time', '<=', $value);
    }

    /**
     * 按支付类型筛选
     */
    public function payType($value)
    {
        return $this->builder->where('pay_type', $value);
    }
    /**
     * 按患者姓名模糊搜索
     */
    public function patientName($value)
    {
        return $this->builder->whereHas('patient', function ($query) use ($value) {
            $query->where('name', 'like', "%{$value}%");
        });
    }

    /**
     * 按结算方式筛选（前端传 settle_type，映射到 pay_type 字段）
     */
    public function settleType($value)
    {
        return $this->builder->where('pay_type', $value);
    }
}
