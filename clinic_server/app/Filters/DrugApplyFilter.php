<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class DrugApplyFilter
{
    protected Builder $query;
    protected array $filters;

    public function __construct(Builder $query, array $filters)
    {
        $this->query = $query;
        $this->filters = $filters;
    }

    /**
     * 应用所有过滤器
     */
    public function apply(): Builder
    {
        foreach ($this->filters as $name => $value) {
            $method = 'filter' . str_replace('_', '', ucwords($name, '_'));
            
            if (method_exists($this, $method) && $value !== null && $value !== '') {
                $this->$method($value);
            }
        }

        return $this->query;
    }

    /**
     * 按申请人ID过滤
     */
    protected function filterApplicantId($value): void
    {
        if (is_numeric($value)) {
            $this->query->where('applicant_id', $value);
        }
    }

    /**
     * 按状态过滤
     */
    protected function filterStatus($value): void
    {
        if (is_numeric($value)) {
            $this->query->where('status', $value);
        }
    }

    /**
     * 按开始日期过滤
     */
    protected function filterStartDate($value): void
    {
        if (strtotime($value)) {
            $this->query->where('apply_time', '>=', $value);
        }
    }

    /**
     * 按结束日期过滤
     */
    protected function filterEndDate($value): void
    {
        if (strtotime($value)) {
            $this->query->where('apply_time', '<=', $value);
        }
    }
}
