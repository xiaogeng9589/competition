<?php

namespace App\Models\Clinic;

use App\Models\BaseModel;

class ClinicServiceItem extends BaseModel
{
    protected $fillable = ['clinic_id', 'name', 'type', 'category', 'package_items', 'price', 'duration_minutes', 'enabled'];

    protected $casts = [
        'clinic_id' => 'integer',
        'price' => 'decimal:2',
        'duration_minutes' => 'integer',
        'package_items' => 'array',
        'enabled' => 'boolean',
    ];
}
