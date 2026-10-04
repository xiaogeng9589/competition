<?php

namespace Database\Seeders;

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SingleClinicDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
            $doctorRoleId = DB::table('roles')->where('code', 'DOCTOR')->whereNull('clinic_id')->value('id');
            $doctorId = DB::table('users')->where('username', 'doctor')->value('id');
            if (! $doctorId) {
                $doctorId = DB::table('users')->insertGetId([
                    'username' => 'doctor',
                    'password' => Hash::make(env('CLINIC_DOCTOR_PASSWORD', '123456')),
                    'real_name' => '林医生',
                    'role_id' => $doctorRoleId,
                    'clinic_id' => $clinicId,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('user_clinics')->updateOrInsert(
                ['user_id' => $doctorId, 'clinic_id' => $clinicId],
                ['role_id' => $doctorRoleId, 'is_primary' => 1, 'status' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]
            );

            $departmentId = DB::table('clinic_departments')
                ->where('clinic_id', $clinicId)->where('name', '全科')->value('id');
            if (! $departmentId) {
                $departmentId = DB::table('clinic_departments')->insertGetId([
                    'clinic_id' => $clinicId,
                    'name' => '全科',
                    'leader_id' => $doctorId,
                    'sort' => 1,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('dept_doctor_relations')->updateOrInsert(
                ['dept_id' => $departmentId, 'doctor_id' => $doctorId],
                ['is_primary' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('patient_infos')->updateOrInsert(
                ['clinic_id' => $clinicId, 'name' => '测试患者'],
                ['gender' => 1, 'age' => 30, 'phone' => '13900000000', 'created_at' => $now, 'updated_at' => $now]
            );
            app(SoleDoctorOwnershipService::class)->syncClinic((int) $clinicId);
        });
    }
}
