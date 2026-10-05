<?php

namespace App\Services;

use App\Models\Clinic\ClinicSetting;
use App\Models\Clinic\DoctorConsultationFee;
use App\Models\System\User;

class DoctorConsultationFeeService
{
    private function doctors(int $clinicId)
    {
        return User::query()->where('status', 1)->whereHas('clinics', fn ($query) => $query
            ->where('clinic_infos.id', $clinicId)
            ->whereIn('user_clinics.role_id', function ($roles) {
                $roles->select('id')->from('roles')->whereIn('code', ['DOCTOR', 'DOCTOR_ADMIN'])->whereNull('deleted_at');
            }));
    }

    public function list(int $clinicId): array
    {
        $default = ClinicSetting::valuesForClinic($clinicId)['consultation_fee'];
        $fees = DoctorConsultationFee::where('clinic_id', $clinicId)->get()->keyBy('doctor_id');
        $doctors = $this->doctors($clinicId)->with(['deptRelations' => fn ($query) => $query
            ->whereNull('dept_doctor_relations.deleted_at')
            ->whereHas('department', fn ($departments) => $departments->where('clinic_id', $clinicId)->whereNull('deleted_at'))
            ->with('department')->orderByDesc('is_primary')])->orderBy('id')->get();
        return ['default_fee' => $default, 'list' => $doctors->map(function ($doctor) use ($fees, $default) {
            $fee = $fees->get($doctor->id);
            return [
                'id' => $doctor->id,
                'name' => $doctor->real_name ?: $doctor->username,
                'avatar' => $doctor->avatar,
                'department' => $doctor->deptRelations->pluck('department.name')->filter()->unique()->implode('、') ?: '默认',
                'price' => $fee?->price ?? $default,
                'use_default' => $fee?->price === null,
                'cost' => $fee?->cost ?? '0.00',
                'insurance_code' => $fee?->insurance_code,
            ];
        })->all()];
    }

    public function save(int $clinicId, int $doctorId, array $data): void
    {
        abort_unless($this->doctors($clinicId)->whereKey($doctorId)->exists(), 404, '医生不存在');
        DoctorConsultationFee::updateOrCreate(['clinic_id' => $clinicId, 'doctor_id' => $doctorId], $data);
    }
}
