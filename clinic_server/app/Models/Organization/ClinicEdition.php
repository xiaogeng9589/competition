<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicEdition extends BaseModel
{
    public const SOLO = 'SOLO';

    public const MULTI_CLINIC = 'MULTI_CLINIC';

    protected $fillable = ['code', 'name', 'default_max_clinics', 'status'];

    protected $casts = ['default_max_clinics' => 'integer', 'status' => 'integer'];

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(ClinicFeature::class, 'clinic_edition_features', 'edition_id', 'feature_id')->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(OrganizationSubscription::class, 'edition_id');
    }
}
