<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class GetFeeItemsFilter extends QueryFilter
{
    /**
     * 按患者ID筛选
     * @param int $value
     * @return Builder
     */
    public function patientId(int $value): Builder
    {
        return $this->builder->where('patient_id', $value);
    }
    /**
     * 按患者姓名模糊搜索
     * @param string $value
     * @return Builder
     */
    public function patientName(string $value): Builder
    {
        return $this->builder->whereHas('patient', function ($query) use ($value) {
            $query->where('name', 'like', "%{$value}%");
        });
    }


    /**
     * 按就诊记录ID筛选
     * @param int $value
     * @return Builder
     */
    public function visitId(int $value): Builder
    {
        return $this->builder->where('visit_id', $value);
    }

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
     * 按费用类型筛选
     * @param string $value
     * @return Builder
     */
    public function type(string $value): Builder
    {
        return $this->builder->where('type', $value);
    }

    /**
     * 按关联ID筛选
     * @param int $value
     * @return Builder
     */
    public function relateId(int $value): Builder
    {
        return $this->builder->where('relate_id', $value);
    }

    /**
     * 按最小金额筛选
     * @param float $value
     * @return Builder
     */
    public function minAmount(float $value): Builder
    {
        return $this->builder->where('amount', '>=', $value);
    }

    /**
     * 按最大金额筛选
     * @param float $value
     * @return Builder
     */
    public function maxAmount(float $value): Builder
    {
        return $this->builder->where('amount', '<=', $value);
    }

    /**
     * 按是否有减免筛选
     * @param bool $value
     * @return Builder
     */
    public function hasDiscount(bool $value): Builder
    {
        if ($value) {
            return $this->builder->where('discount', '>', 0);
        }
        return $this->builder->where('discount', 0);
    }

    /**
     * 按开始日期筛选
     * @param string $value
     * @return Builder
     */
    public function startDate(string $value): Builder
    {
        return $this->builder->whereDate('created_at', '>=', $value);
    }

    /**
     * 按结束日期筛选
     * @param string $value
     * @return Builder
     */
    public function endDate(string $value): Builder
    {
        return $this->builder->whereDate('created_at', '<=', $value);
    }

    /**
     * 按付款状态筛选
     * @param int $value
     * @return Builder
     */
    public function status(int $value): Builder
    {
        return $this->builder->where('status', $value);
    }
}
