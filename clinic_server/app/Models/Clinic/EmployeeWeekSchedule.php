<?php

namespace App\Models\Clinic;

use App\Models\System\User;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeWeekSchedule extends Model
{
    use HasFactory, Filterable;

    protected $table = 'employee_week_schedules';

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'dept_id',
        'weekday',
        'am_start',
        'am_end',
        'pm_start',
        'pm_end',
        'night_start',
        'night_end',
        'status',
        'remark'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'doctor_id' => 'integer',
        'dept_id' => 'integer',
        'weekday' => 'integer',
        'status' => 'integer'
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
