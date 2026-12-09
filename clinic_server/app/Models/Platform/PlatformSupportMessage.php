<?php

namespace App\Models\Platform;

use App\Models\System\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformSupportMessage extends Model
{
    protected $fillable = ['ticket_id', 'user_id', 'content', 'diagnostic_snapshot'];

    protected $casts = ['ticket_id' => 'integer', 'user_id' => 'integer', 'diagnostic_snapshot' => 'array'];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->setTimezone('Asia/Shanghai')->format('Y-m-d H:i:s');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(PlatformSupportTicket::class, 'ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
