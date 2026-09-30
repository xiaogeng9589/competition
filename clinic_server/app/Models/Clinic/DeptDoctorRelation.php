<?php

namespace App\Models\Clinic;
use App\Models\System\User;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeptDoctorRelation extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'dept_id', 'doctor_id', 'is_primary'
    ];

    protected $casts = [
        'dept_id' => 'integer',
        'doctor_id' => 'integer',
        'is_primary' => 'integer'
    ];

    // 关联科室（多对一）
    public function department(): BelongsTo
    {
        return $this->belongsTo(ClinicDepartment::class, 'dept_id')->withTrashed();
    }

    // 关联医生（多对一）
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }
}