<?php

namespace App\Filters;

class SearchAppointmentsFilter extends QueryFilter
{
    /**
     * 按患者ID筛选
     */
    public function patientId($value)
    {
        return $this->builder->where('patient_id', $value);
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
        return $this->builder->where('appoint_time', '>=', $value);
    }

    /**
     * 按结束日期筛选
     */
    public function endDate($value)
    {
        return $this->builder->where('appoint_time', '<=', $value);
    }
}
