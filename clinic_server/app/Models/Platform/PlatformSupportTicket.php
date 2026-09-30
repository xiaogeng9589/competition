<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\Organization\Organization;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformSupportTicket extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_no', 'organization_id', 'created_by', 'subject', 'category', 'priority',
        'status', 'assigned_to', 'resolved_at',
    ];

    protected $casts = [
        'organization_id' => 'integer', 'created_by' => 'integer', 'assigned_to' => 'integer', 'resolved_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(PlatformSupportMessage::class, 'ticket_id');
    }
}
