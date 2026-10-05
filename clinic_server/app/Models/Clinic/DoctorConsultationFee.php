<?php

namespace App\Models\Clinic;

use Illuminate\Database\Eloquent\Model;

class DoctorConsultationFee extends Model
{
    protected $fillable = ['clinic_id', 'doctor_id', 'price', 'cost', 'insurance_code'];

    protected $casts = ['price' => 'decimal:2', 'cost' => 'decimal:2'];
}
