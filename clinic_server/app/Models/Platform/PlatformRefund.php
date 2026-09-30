<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformRefund extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'refund_no', 'order_id', 'payment_id', 'requested_by', 'provider_refund_id',
        'status', 'amount_cents', 'reason', 'notified_at',
    ];

    protected $casts = ['amount_cents' => 'integer', 'notified_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PlatformOrder::class, 'order_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
