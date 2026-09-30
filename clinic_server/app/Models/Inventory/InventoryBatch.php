<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryBatch extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $guarded = [];

    protected $casts = [
        'clinic_id' => 'integer',
        'inventory_item_id' => 'integer',
        'warehouse_id' => 'integer',
        'location_id' => 'integer',
        'supplier_id' => 'integer',
        'production_date' => 'date',
        'expiry_date' => 'date',
        'unit_cost' => 'decimal:4',
        'is_frozen' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function balance(): HasOne
    {
        return $this->hasOne(InventoryBalance::class, 'batch_id');
    }
}
