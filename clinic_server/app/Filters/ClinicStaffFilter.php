<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class ClinicStaffFilter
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
     * 按关键词过滤（用户名、真实姓名、手机号）
     */
    protected function filterKeyword($value): void
    {
        $this->query->where(function ($q) use ($value) {
            $q->where('username', 'like', "%{$value}%")
                ->orWhere('real_name', 'like', "%{$value}%")
                ->orWhere('phone', 'like', "%{$value}%");
        });
    }

    /**
     * 按角色ID过滤
     */
    protected function filterRoleId($value): void
    {
        if (is_numeric($value)) {
            $this->query->where('role_id', $value);
        }
    }
}
