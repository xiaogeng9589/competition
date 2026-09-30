<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;

class InventoryDocumentItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'production_date' => 'date',
        'expiry_date' => 'date',
        'requested_qty' => 'decimal:4',
        'qualified_qty' => 'decimal:4',
        'pending_qty' => 'decimal:4',
        'unqualified_qty' => 'decimal:4',
        'actual_qty' => 'decimal:4',
        'system_qty' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'tax_rate' => 'decimal:4',
        'line_amount' => 'decimal:2',
        'snapshot' => 'array',
    ];
}
