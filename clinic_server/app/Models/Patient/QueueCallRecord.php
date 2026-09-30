<?php

namespace App\Models\Patient;
use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\Clinic\ClinicInfo;
use App\Models\Patient\RegisterRecord;
use App\Models\System\User;

class QueueCallRecord extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'register_id', 'queue_no', 'person_id', 'call_time', 'status', 'is_adjusted', 'adjust_reason'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'register_id' => 'integer',
        'person_id' => 'integer',
        'call_time' => 'datetime',
        'status' => 'integer',
        'is_adjusted' => 'integer'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联挂号记录（多对一）
    public function register(): BelongsTo
    {
        return $this->belongsTo(RegisterRecord::class)->withTrashed();
    }

    // 关联叫号人（多对一）
    public function caller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'person_id')->withTrashed();
    }
}
