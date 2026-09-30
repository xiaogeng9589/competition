<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;

class InventoryBalance extends Model
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $guarded = [];

    protected $casts = [
        'clinic_id' => 'integer',
        'inventory_item_id' => 'integer',
        'warehouse_id' => 'integer',
        'location_id' => 'integer',
        'batch_id' => 'integer',
        'available_qty' => 'decimal:4',
        'frozen_qty' => 'decimal:4',
        'reserved_qty' => 'decimal:4',
        'lock_version' => 'integer',
    ];
}
