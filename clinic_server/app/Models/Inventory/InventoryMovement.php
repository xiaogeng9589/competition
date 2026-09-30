<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity_delta' => 'decimal:4',
        'frozen_delta' => 'decimal:4',
        'reserved_delta' => 'decimal:4',
        'before_available' => 'decimal:4',
        'after_available' => 'decimal:4',
        'before_frozen' => 'decimal:4',
        'after_frozen' => 'decimal:4',
        'before_reserved' => 'decimal:4',
        'after_reserved' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'occurred_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('库存流水不可修改'));
        static::deleting(fn () => throw new \LogicException('库存流水不可删除'));
    }
}
