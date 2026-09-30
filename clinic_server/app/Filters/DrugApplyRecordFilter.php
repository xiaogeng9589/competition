<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class DrugApplyRecordFilter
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
     * 按药品ID过滤
     */
    protected function filterDrugId($value): void
    {
        if (is_numeric($value)) {
            $this->query->where('drug_id', $value);
        }
    }

    /**
     * 按申请人ID过滤
     */
    protected function filterApplicantId($value): void
    {
        if (is_numeric($value)) {
            $this->query->whereHas('apply', function ($q) use ($value) {
                $q->where('applicant_id', $value);
            });
        }
    }

    /**
     * 按药品名称过滤
     */
    protected function filterDrugName($value): void
    {
        $this->query->whereHas('drug', function ($q) use ($value) {
            $q->where('name', 'like', '%' . $value . '%');
        });
    }

    /**
     * 按开始日期过滤
     */
    protected function filterStartDate($value): void
    {
        if (strtotime($value)) {
            $this->query->whereHas('apply', function ($q) use ($value) {
                $q->where('apply_time', '>=', $value);
            });
        }
    }

    /**
     * 按结束日期过滤
     */
    protected function filterEndDate($value): void
    {
        if (strtotime($value)) {
            $this->query->whereHas('apply', function ($q) use ($value) {
                $q->where('apply_time', '<=', $value);
            });
        }
    }
}
