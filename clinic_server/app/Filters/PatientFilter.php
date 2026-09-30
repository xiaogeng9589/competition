<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class PatientFilter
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
     * 按患者姓名过滤
     */
    protected function filterName($value): void
    {
        $this->query->where('name', 'like', '%' . $value . '%');
    }

    /**
     * 按身份证号过滤
     */
    protected function filterIdCard($value): void
    {
        $this->query->where('id_card', 'like', '%' . $value . '%');
    }

    /**
     * 按手机号过滤
     */
    protected function filterPhone($value): void
    {
        $this->query->where('phone', 'like', '%' . $value . '%');
    }

    /**
     * 按诊所ID过滤
     */
    protected function filterClinicId($value): void
    {
        if (is_numeric($value)) {
            $this->query->where('clinic_id', $value);
        }
    }
}
