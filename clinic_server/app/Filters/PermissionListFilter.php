<?php

namespace App\Filters;

class PermissionListFilter extends QueryFilter
{
    /**
     * 按关键词筛选（名称或编码）
     */
    public function keyword($value)
    {
        return $this->builder->where(function ($query) use ($value) {
            $query->where('name', 'like', "%{$value}%")
                  ->orWhere('code', 'like', "%{$value}%");
        });
    }
}
