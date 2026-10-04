<?php

namespace App\Models\Clinic;

use App\Models\BaseModel;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTempSchedule extends BaseModel
{
    use HasFactory;

    protected $table = 'employee_temp_schedules';

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'dept_id',
        'schedule_date',
        'am_start',
        'am_end',
        'pm_start',
        'pm_end',
        'night_start',
        'night_end',
        'status',
        'remark',
        'shift_details',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'doctor_id' => 'integer',
        'dept_id' => 'integer',
        'schedule_date' => 'date',
        'status' => 'integer',
        'shift_details' => 'array',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(ClinicDepartment::class, 'dept_id')->withTrashed();
    }
}
