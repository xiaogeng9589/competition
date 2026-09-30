<?php

namespace App\Models\Clinic;
use App\Models\System\User;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicDepartment extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'name', 'leader_id', 'description', 'sort', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'leader_id' => 'integer',
        'sort' => 'integer',
        'status' => 'integer'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联科室负责人（多对一：负责人是用户）
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id')->withTrashed();
    }

    // 关联科室医生关联记录（一对多）
    public function doctorRelations(): HasMany
    {
        return $this->hasMany(DeptDoctorRelation::class, 'dept_id')->withTrashed();
    }
}