<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformPlanVersion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['feature_codes' => 'array', 'price_cents' => 'integer', 'duration_months' => 'integer', 'version' => 'integer'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlatformPlan::class, 'plan_id');
    }
}
