<?php

namespace App\Filters;

class MedicineFilter extends QueryFilter
{
    public function genericName($value)
    {
        return $this->builder->where('generic_name', 'like', "%{$value}%");
    }

    public function tradeName($value)
    {
        return $this->builder->where('trade_name', 'like', "%{$value}%");
    }

    public function approvalNumber($value)
    {
        return $this->builder->where('approval_number', 'like', "%{$value}%");
    }

    public function type($value)
    {
        return $this->builder->where('type', $value);
    }

    public function dosageForm($value)
    {
        return $this->builder->where('dosage_form', $value);
    }

    public function manufacturer($value)
    {
        return $this->builder->where('manufacturer', 'like', "%{$value}%");
    }

    public function prescriptionType($value)
    {
        return $this->builder->where('prescription_type', $value);
    }

    public function status($value)
    {
        return $this->builder->where('status', $value);
    }

    public function keyword($value)
    {
        return $this->builder->where(function ($q) use ($value) {
            $q->where('generic_name', 'like', "%{$value}%")
              ->orWhere('trade_name', 'like', "%{$value}%")
              ->orWhere('approval_number', 'like', "%{$value}%")
              ->orWhere('manufacturer', 'like', "%{$value}%");
        });
    }
}
