<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\Organization\ClinicEdition;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformPlan extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['edition_id', 'code', 'name', 'annual_price_cents', 'currency', 'status'];

    protected $casts = ['edition_id' => 'integer', 'annual_price_cents' => 'integer', 'status' => 'integer'];

    public function edition(): BelongsTo
    {
        return $this->belongsTo(ClinicEdition::class, 'edition_id');
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlatformPlanVersion::class, 'plan_id');
    }
}
