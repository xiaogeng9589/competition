<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformInvoice extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'order_id', 'organization_id', 'requested_by', 'provider', 'provider_invoice_id', 'status',
        'amount_cents', 'profile_snapshot', 'file_path', 'error_message', 'issued_at',
    ];

    protected $casts = [
        'order_id' => 'integer', 'organization_id' => 'integer', 'requested_by' => 'integer',
        'amount_cents' => 'integer', 'profile_snapshot' => 'array', 'issued_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PlatformOrder::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
