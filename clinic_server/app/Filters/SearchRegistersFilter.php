<?php

namespace App\Filters;

class SearchRegistersFilter extends QueryFilter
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
     * 按患者姓名筛选
     */
    public function patientName($value)
    {
        return $this->builder->whereHas('patient', function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%");
        });
    }

    /**
     * 按科室ID筛选
     */
    public function deptId($value)
    {
        return $this->builder->where('dept_id', $value);
    }

    /**
     * 按医生ID筛选
     */
    public function doctorId($value)
    {
        return $this->builder->where('doctor_id', $value);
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
        return $this->builder->where('visit_date', '>=', $value . ' 00:00:00');
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('visit_date', '<=', $value . ' 23:59:59');
    }

    /**
     * 按就诊日期筛选（精确匹配）
     */
    public function visitDate($value)
    {
        return $this->builder->whereDate('visit_date', $value);
    }

    /**
     * 排除已完成状态（status = 3）
     */
    public function excludeCompleted($value)
    {
        if ($value) {
            return $this->builder->where('status', '!=', 3);
        }
        return $this->builder;
    }

    /**
     * 按挂号类型筛选（register=挂号, appointment=预约）
     */
    public function registerType($value)
    {
        return $this->builder->where('register_type', $value);
    }
}
