<?php

namespace App\Models\Patient;

use Illuminate\Database\Eloquent\Model;

class PatientFollowUp extends Model
{
    protected $fillable = ['clinic_id', 'patient_id', 'title', 'scheduled_date', 'method', 'content', 'status', 'result', 'created_by', 'completed_by', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_date' => 'date:Y-m-d', 'completed_at' => 'datetime'];
    }
}
