<?php

namespace App\Filters;

class DrugInfoFilter extends QueryFilter
{
    public function name($value)
    {
        return $this->builder->where('name', 'like', "%{$value}%");
    }

    public function code($value)
    {
        return $this->builder->where('code', 'like', "%{$value}%");
    }

    public function genericName($value)
    {
        return $this->builder->where('generic_name', 'like', "%{$value}%");
    }

    public function categoryId($value)
    {
        return $this->builder->where('category_id', $value);
    }

    public function manufacturer($value)
    {
        return $this->builder->where('manufacturer', 'like', "%{$value}%");
    }

    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    public function clinicId($value)
    {
        return $this->builder->where('clinic_id', $value);
    }

    public function lowStock($value)
    {
        if ($value == 1) {
            return $this->builder->whereColumn('stock', '<=', 'min_stock');
        }
        return $this->builder;
    }

    public function overStock($value)
    {
        if ($value == 1) {
            return $this->builder->whereColumn('stock', '>=', 'max_stock')
                ->where('max_stock', '>', 0);
        }
        return $this->builder;
    }
}
