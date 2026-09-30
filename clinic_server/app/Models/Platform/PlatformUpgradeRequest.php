<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\Organization;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformUpgradeRequest extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'requested_by', 'from_edition_id', 'to_edition_id', 'status',
        'reviewed_by', 'reviewed_at', 'review_remark',
    ];

    protected $casts = [
        'organization_id' => 'integer', 'requested_by' => 'integer', 'from_edition_id' => 'integer',
        'to_edition_id' => 'integer', 'reviewed_by' => 'integer', 'reviewed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function fromEdition(): BelongsTo
    {
        return $this->belongsTo(ClinicEdition::class, 'from_edition_id');
    }

    public function toEdition(): BelongsTo
    {
        return $this->belongsTo(ClinicEdition::class, 'to_edition_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(PlatformOrder::class, 'upgrade_request_id');
    }
}
