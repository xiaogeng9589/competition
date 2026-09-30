<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use App\Models\Clinic\ClinicInfo;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'owner_user_id', 'primary_clinic_id', 'max_clinics', 'status',
        'service_status', 'service_lock_reason', 'service_locked_at', 'service_locked_by',
    ];

    protected $casts = [
        'owner_user_id' => 'integer', 'primary_clinic_id' => 'integer', 'max_clinics' => 'integer',
        'status' => 'integer', 'service_locked_at' => 'datetime', 'service_locked_by' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id')->withTrashed();
    }

    public function clinics(): HasMany
    {
        return $this->hasMany(ClinicInfo::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(OrganizationSubscription::class);
    }

    public function primaryClinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class, 'primary_clinic_id');
    }
}
