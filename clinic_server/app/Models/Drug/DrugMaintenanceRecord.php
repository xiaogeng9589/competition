<?php

namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugMaintenanceRecord extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory;

    protected $fillable = [
        'clinic_id', 'drug_id', 'batch_id', 'maintenance_person_id',
        'maintenance_time', 'maintenance_type', 'maintenance_content',
        'maintenance_result', 'problem_description', 'treatment_measures'
    ];

    protected $casts = [
        'maintenance_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class);
    }

    // 关联药品
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class);
    }

    // 关联批次
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DrugBatch::class);
    }

    // 关联养护人
    public function maintenancePerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maintenance_person_id');
    }
}
