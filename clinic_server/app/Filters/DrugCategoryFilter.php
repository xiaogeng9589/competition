<?php

namespace App\Filters;

class DrugCategoryFilter extends QueryFilter
{
    public function name($value)
    {
        return $this->builder->where('name', 'like', "%{$value}%");
    }

    public function code($value)
    {
        return $this->builder->where('code', 'like', "%{$value}%");
    }

    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    public function clinicId($value)
    {
        return $this->builder->where('clinic_id', $value);
    }

    public function parentId($value)
    {
        if ($value === 'null' || $value === '0') {
            return $this->builder->whereNull('parent_id');
        }
        return $this->builder->where('parent_id', $value);
    }
}
