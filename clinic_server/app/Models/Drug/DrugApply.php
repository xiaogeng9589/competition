<?php
namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugApply extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'applicant_id', 'title', 'remark', 'apply_time', 'status', 'auditor_id', 'audit_time', 'reject_reason'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'applicant_id' => 'integer',
        'apply_time' => 'datetime',
        'status' => 'integer',
        'auditor_id' => 'integer',
        'audit_time' => 'datetime'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联申请人（多对一）
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id')->withTrashed();
    }

    // 关联审核人（多对一）
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id')->withTrashed();
    }

    // 关联领用申请明细（一对多）
    public function items(): HasMany
    {
        return $this->hasMany(DrugApplyItem::class, 'apply_id')->withTrashed();
    }
}
