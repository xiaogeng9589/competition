<?php

namespace App\Filters;

class GetPatientPrescriptionsFilter extends QueryFilter
{
    /**
     * 按患者ID筛选
     */
    public function patientId($value)
    {
        return $this->builder->where('patient_id', $value);
    }

    /**
     * 按患者姓名筛选
     */
    public function patientName($value)
    {
        return $this->builder->whereHas('patient', function ($query) use ($value) {
            $query->where('name', 'like', '%' . $value . '%');
        });
    }

    /**
     * 按处方号筛选
     */
    public function no($value)
    {
        return $this->builder->where('no', 'like', '%' . $value . '%');
    }

    /**
     * 按状态筛选
     */
    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    /**
     * 按医生ID筛选
     */
    public function doctorId($value)
    {
        return $this->builder->where('doctor_id', $value);
    }

    /**
     * 按开始日期筛选
     */
    public function startDate($value)
    {
        return $this->builder->whereDate('created_at', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->whereDate('created_at', '<=', $value);
    }
}
