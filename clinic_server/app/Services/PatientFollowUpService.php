<?php

namespace App\Services;

use App\Models\Patient\PatientFollowUp;
use App\Models\Patient\PatientInfo;
use Illuminate\Support\Facades\DB;

class PatientFollowUpService
{
    public function patient(int $clinicId, int $patientId): PatientInfo
    {
        return PatientInfo::where('clinic_id', $clinicId)->findOrFail($patientId);
    }

    public function plans(int $clinicId, int $patientId)
    {
        $this->patient($clinicId, $patientId);

        return PatientFollowUp::where('clinic_id', $clinicId)->where('patient_id', $patientId)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('scheduled_date')->orderBy('id')->get();
    }

    public function create(int $clinicId, int $patientId, int $userId, array $data): PatientFollowUp
    {
        $this->patient($clinicId, $patientId);

        return PatientFollowUp::create([...$data, 'clinic_id' => $clinicId, 'patient_id' => $patientId, 'created_by' => $userId, 'status' => 'pending']);
    }

    public function complete(int $clinicId, int $patientId, int $id, int $userId, string $result): PatientFollowUp
    {
        $this->patient($clinicId, $patientId);

        return DB::transaction(function () use ($clinicId, $patientId, $id, $userId, $result) {
            $plan = PatientFollowUp::where('clinic_id', $clinicId)->where('patient_id', $patientId)->lockForUpdate()->findOrFail($id);
            abort_unless($plan->status === 'pending', 409, '该随访计划已完成，请刷新列表');
            $plan->update(['status' => 'completed', 'result' => $result, 'completed_by' => $userId, 'completed_at' => now()]);

            return $plan;
        });
    }
}
