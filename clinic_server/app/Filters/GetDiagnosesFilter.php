<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class GetDiagnosesFilter extends QueryFilter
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
     * 按归档状态筛选
     * @param int $value
     * @return Builder
     */
    public function archiveStatus(int $value): Builder
    {
        return $this->builder->where('archive_status', $value);
    }

    /**
     * 按诊断编码搜索
     * @param string $value
     * @return Builder
     */
    public function icdCode(string $value): Builder
    {
        return $this->builder->where('icd_code', 'like', "%{$value}%");
    }

    /**
     * 按诊断名称搜索
     * @param string $value
     * @return Builder
     */
    public function diagnosisName(string $value): Builder
    {
        return $this->builder->where('diagnosis_name', 'like', "%{$value}%");
    }

    /**
     * 按治疗方案搜索
     * @param string $value
     * @return Builder
     */
    public function treatmentPlan(string $value): Builder
    {
        return $this->builder->where('treatment_plan', 'like', "%{$value}%");
    }

    /**
     * 按诊断类型筛选
     * @param int $value
     * @return Builder
     */
    public function diagnosisType(int $value): Builder
    {
        return $this->builder->where('diagnosis_type', $value);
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
     * 按关键词搜索（编码、结论、方案）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function($q) use ($value) {
            $q->where('icd_code', 'like', "%{$value}%")
              ->orWhere('diagnosis_name', 'like', "%{$value}%")
              ->orWhere('treatment_plan', 'like', "%{$value}%")
              ->orWhere('chief_complaint', 'like', "%{$value}%");
        });
    }
}
