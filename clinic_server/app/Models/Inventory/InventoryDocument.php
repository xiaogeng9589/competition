<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryDocument extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $guarded = [];

    protected $casts = [
        'clinic_id' => 'integer',
        'warehouse_id' => 'integer',
        'supplier_id' => 'integer',
        'total_amount' => 'decimal:2',
        'approval_required' => 'boolean',
        'signed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InventoryDocumentItem::class, 'document_id');
    }
}
