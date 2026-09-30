<?php

namespace App\Models\Organization;

use App\Models\BaseModel;

class ClinicFeature extends BaseModel
{
    protected $fillable = ['code', 'name', 'workspace_type', 'status'];

    protected $casts = ['status' => 'integer'];
}
