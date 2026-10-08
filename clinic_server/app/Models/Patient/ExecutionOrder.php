<?php

namespace App\Models\Patient;

use Illuminate\Database\Eloquent\Model;

class ExecutionOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['completed_at' => 'datetime'];

    public function patient()
    {
        return $this->belongsTo(PatientInfo::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(ExecutionOrderItem::class, 'order_id');
    }

    public function records()
    {
        return $this->hasMany(ExecutionRecord::class, 'order_id')->orderByDesc('id');
    }
}
