<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;

class WarehouseLocation extends BaseModel
{
    protected $guarded = [];

    protected $casts = ['warehouse_id' => 'integer', 'is_default' => 'boolean', 'enabled' => 'boolean'];
}
