<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicRegistrationApplication extends BaseModel
{
    public const PENDING = 0;

    public const APPROVED = 1;

    public const REJECTED = 2;

    protected $fillable = [
        'user_id', 'clinic_name', 'clinic_phone', 'clinic_address', 'status', 'reviewed_by', 'reviewed_at', 'review_remark',
    ];

    protected $casts = [
        'user_id' => 'integer', 'status' => 'integer', 'reviewed_by' => 'integer', 'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }
}
