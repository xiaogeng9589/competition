<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformPayment extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'order_id', 'channel', 'out_trade_no', 'provider_transaction_id', 'status',
        'amount_cents', 'code_url', 'notified_at', 'provider_meta',
    ];

    protected $casts = [
        'order_id' => 'integer', 'amount_cents' => 'integer', 'notified_at' => 'datetime', 'provider_meta' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PlatformOrder::class);
    }
}
