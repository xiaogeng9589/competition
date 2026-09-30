<?php

namespace App\Models\Clinic;
use App\Models\System\User;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeSalary extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $table = 'employee_salaries';

    protected $fillable = [
        'user_id',
        'clinic_id',
        'month',
        'base_salary',
        'bonus',
        'deduction',
        'actual_salary',
        'pay_status',
        'pay_date',
        'remark',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'bonus' => 'decimal:2',
        'deduction' => 'decimal:2',
        'actual_salary' => 'decimal:2',
        'pay_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function clinic()
    {
        return $this->belongsTo(ClinicInfo::class, 'clinic_id');
    }
}
