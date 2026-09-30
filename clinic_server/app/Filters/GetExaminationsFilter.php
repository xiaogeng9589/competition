<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class GetExaminationsFilter extends QueryFilter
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
     * 按就诊记录ID筛选
     * @param int $value
     * @return Builder
     */
    public function visitId(int $value): Builder
    {
        return $this->builder->where('visit_id', $value);
    }

    /**
     * 按医生ID筛选
     * @param int $value
     * @return Builder
     */
    public function doctorId(int $value): Builder
    {
        return $this->builder->where('doctor_id', $value);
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
     * 按检查类型搜索
     * @param string $value
     * @return Builder
     */
    public function type(string $value): Builder
    {
        return $this->builder->where('type', 'like', "%{$value}%");
    }

    /**
     * 按检查部位搜索
     * @param string $value
     * @return Builder
     */
    public function part(string $value): Builder
    {
        return $this->builder->where('part', 'like', "%{$value}%");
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
     * 按关键词搜索（类型、部位、要求）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function ($q) use ($value) {
            $q->where('type', 'like', "%{$value}%")
                ->orWhere('part', 'like', "%{$value}%")
                ->orWhere('requirement', 'like', "%{$value}%");
        });
    }

    /**
     * 按患者姓名搜索
     * @param string $value
     * @return Builder
     */
    public function patientName(string $value): Builder
    {
        return $this->builder->whereHas('patient', function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%");
        });
    }
}
