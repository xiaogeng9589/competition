<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $guarded = [];

    protected $casts = [
        'clinic_id' => 'integer',
        'drug_id' => 'integer',
        'warning_quantity' => 'decimal:4',
        'reference_cost' => 'decimal:4',
        'is_special' => 'boolean',
        'trace_required' => 'boolean',
        'enabled' => 'boolean',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(InventoryItemUnit::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }
}
