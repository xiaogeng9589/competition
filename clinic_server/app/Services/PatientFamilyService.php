<?php

namespace App\Services;

use App\Models\Patient\PatientInfo;

class PatientFamilyService
{
    public function snapshot(array $members): array
    {
        $patients = PatientInfo::whereIn('id', array_column($members, 'patient_id'))->get()->keyBy('id');

        return array_map(function (array $member) use ($patients) {
            $patient = $patients->get($member['patient_id']);
            abort_unless($patient, 422, '家庭成员档案不存在');

            return [
                'patient_id' => $patient->id,
                'relationship' => $member['relationship'],
                'name' => $patient->name,
                'phone' => $patient->phone,
            ];
        }, $members);
    }
}
