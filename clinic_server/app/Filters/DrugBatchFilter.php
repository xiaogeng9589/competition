<?php

namespace App\Filters;

use Carbon\Carbon;

class DrugBatchFilter extends QueryFilter
{
    public function drugId($value)
    {
        return $this->builder->where('drug_id', $value);
    }

    public function batchNo($value)
    {
        return $this->builder->where('batch_no', 'like', "%{$value}%");
    }

    public function clinicId($value)
    {
        return $this->builder->where('clinic_id', $value);
    }

    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    public function inStock($value)
    {
        if ($value == 1) {
            return $this->builder->where('quantity', '>', 0);
        }
        return $this->builder;
    }

    public function nearExpiry($value)
    {
        if ($value) {
            $days = is_numeric($value) ? $value : 90;
            $targetDate = Carbon::now()->addDays($days);
            return $this->builder->where('expiry_date', '<=', $targetDate)
                ->where('expiry_date', '>=', Carbon::now());
        }
        return $this->builder;
    }

    public function expired($value)
    {
        if ($value == 1) {
            return $this->builder->where('expiry_date', '<', Carbon::now());
        }
        return $this->builder;
    }

    public function expiryDateStart($value)
    {
        return $this->builder->where('expiry_date', '>=', $value);
    }

    public function expiryDateEnd($value)
    {
        return $this->builder->where('expiry_date', '<=', $value);
    }
}
