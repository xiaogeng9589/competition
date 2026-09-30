<?php

namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemperatureHumidityRecord extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory;

    protected $fillable = [
        'clinic_id', 'storage_area', 'temperature', 'humidity',
        'monitor_person_id', 'monitor_time', 'is_abnormal',
        'abnormal_reason', 'treatment_measures'
    ];

    protected $casts = [
        'temperature' => 'decimal:2',
        'humidity' => 'decimal:2',
        'monitor_time' => 'datetime',
        'is_abnormal' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class);
    }

    // 关联监测人
    public function monitorPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'monitor_person_id');
    }
}
