<?php

namespace App\Models\Drug;
use App\Models\Clinic\ClinicInfo;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrugExpiryAlert extends Model
{
    use \App\Models\Concerns\BelongsToClinic;
    protected $fillable = [
        'clinic_id', 'warning_days', 'danger_days', 'enable_notification'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'warning_days' => 'integer',
        'danger_days' => 'integer',
        'enable_notification' => 'integer'
    ];

    // 关联诊所
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class);
    }
}
