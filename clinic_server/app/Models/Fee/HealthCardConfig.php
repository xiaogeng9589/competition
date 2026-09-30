<?php

namespace App\Models\Fee;
use App\Models\Clinic\ClinicInfo;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HealthCardConfig extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'is_enabled',
        'app_id',
        'app_secret',
        'hospital_code',
        'public_key',
        'private_key',
    ];

    protected $hidden = [
        'app_secret',
        'private_key',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public function clinic()
    {
        return $this->belongsTo(ClinicInfo::class);
    }
}
