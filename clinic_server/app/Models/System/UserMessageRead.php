<?php

namespace App\Models\System;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMessageRead extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'msg_id', 'user_id', 'read_time', 'status'
    ];

    protected $casts = [
        'msg_id' => 'integer',
        'user_id' => 'integer',
        'read_time' => 'datetime',
        'status' => 'integer'
    ];

    // 关联消息（多对一）
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'msg_id')->withTrashed();
    }

    // 关联用户（多对一）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}