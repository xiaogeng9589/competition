<?php

namespace App\Models\System;

use App\Models\BaseModel;
use App\Models\Clinic\ClinicInfo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'clinic_id',
        'title',
        'content',
        'level',
        'target_type',
        'target_label',
        'recipient_count',
    ];

    protected $casts = [
        'sender_id' => 'integer',
        'clinic_id' => 'integer',
        'recipient_count' => 'integer',
    ];

    /**
     * 用户接收通知的中间表关联
     */
    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    /**
     * 发送者
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }

    /**
     * 所属诊所
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }
}
