<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\Organization;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformOrder extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'order_no', 'organization_id', 'created_by', 'plan_id', 'edition_id', 'upgrade_request_id',
        'coupon_id', 'order_type', 'status', 'original_amount_cents', 'discount_amount_cents',
        'payable_amount_cents', 'currency', 'service_starts_at', 'service_expires_at', 'max_clinics',
        'price_snapshot', 'payment_expires_at', 'paid_at', 'closed_at',
    ];

    protected $casts = [
        'organization_id' => 'integer', 'created_by' => 'integer', 'plan_id' => 'integer',
        'edition_id' => 'integer', 'upgrade_request_id' => 'integer', 'coupon_id' => 'integer',
        'original_amount_cents' => 'integer', 'discount_amount_cents' => 'integer',
        'payable_amount_cents' => 'integer', 'max_clinics' => 'integer', 'price_snapshot' => 'array',
        'service_starts_at' => 'datetime', 'service_expires_at' => 'datetime',
        'payment_expires_at' => 'datetime', 'paid_at' => 'datetime', 'closed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlatformPlan::class, 'plan_id');
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(ClinicEdition::class, 'edition_id');
    }

    public function upgradeRequest(): BelongsTo
    {
        return $this->belongsTo(PlatformUpgradeRequest::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(PlatformPayment::class, 'order_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(PlatformInvoice::class, 'order_id');
    }
}
