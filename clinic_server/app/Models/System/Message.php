<?php
namespace App\Models\System;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'sender_id', 'role_id', 'user_id', 'title', 'content', 'send_time', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'sender_id' => 'integer',
        'role_id' => 'integer',
        'user_id' => 'integer',
        'send_time' => 'datetime',
        'status' => 'integer'
    ];

    // 关联发送人（多对一）
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withTrashed();
    }

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联角色（多对一）
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }

    // 关联接收用户（多对一）
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // 关联用户消息阅读记录（一对多）
    public function readRecords(): HasMany
    {
        return $this->hasMany(UserMessageRead::class, 'msg_id')->withTrashed();
    }
}
