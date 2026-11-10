<?php

namespace App\Models\Patient;

use Illuminate\Database\Eloquent\Model;

class ExecutionOrderItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['total_times' => 'integer', 'executed_times' => 'integer', 'days' => 'integer', 'price' => 'decimal:2'];
}
