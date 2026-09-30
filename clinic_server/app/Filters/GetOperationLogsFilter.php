<?php

namespace App\Filters;

class GetOperationLogsFilter extends QueryFilter
{
    /**
     * 按开始时间筛选
     */
    public function startTime($value)
    {
        return $this->builder->where('operation_time', '>=', $value);
    }

    /**
     * 按结束时间筛选
     */
    public function endTime($value)
    {
        return $this->builder->where('operation_time', '<=', $value);
    }

    /**
     * 按用户ID筛选
     */
    public function userId($value)
    {
        return $this->builder->where('user_id', $value);
    }

    /**
     * 按操作类型筛选
     */
    public function type($value)
    {
        return $this->builder->where('type', $value);
    }

    /**
     * 按角色筛选
     */
    public function role($value)
    {
        return $this->builder->whereHas('user', function ($q) use ($value) {
            $q->whereHas('role', function ($qq) use ($value) {
                $qq->where('name', $value);
            });
        });
    }
}
