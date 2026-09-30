<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSubscription extends BaseModel
{
    protected $fillable = [
        'organization_id', 'edition_id', 'max_clinics', 'starts_at', 'expires_at', 'status', 'source', 'granted_by', 'plan_version_id', 'feature_codes',
    ];

    protected $casts = [
        'feature_codes' => 'array',
        'plan_version_id' => 'integer',
        'organization_id' => 'integer',
        'edition_id' => 'integer',
        'max_clinics' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'status' => 'integer',
        'granted_by' => 'integer',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(ClinicEdition::class, 'edition_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by')->withTrashed();
    }
}
