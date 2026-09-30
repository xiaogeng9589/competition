<?php

namespace App\Models\Platform;

use App\Models\BaseModel;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformSupportMessage extends BaseModel
{
    protected $fillable = ['ticket_id', 'user_id', 'content', 'diagnostic_snapshot'];

    protected $casts = ['ticket_id' => 'integer', 'user_id' => 'integer', 'diagnostic_snapshot' => 'array'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PlatformSupportTicket::class, 'ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
