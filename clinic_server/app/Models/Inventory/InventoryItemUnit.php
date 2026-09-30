<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;

class InventoryItemUnit extends Model
{
    protected $guarded = [];

    protected $casts = ['inventory_item_id' => 'integer', 'conversion_to_minimum' => 'decimal:4', 'is_base' => 'boolean'];
}
