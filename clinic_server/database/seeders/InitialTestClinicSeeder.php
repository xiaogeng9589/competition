<?php

namespace Database\Seeders;

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Keep the demo accounts in one clinic and one department without replacing business records. */
class InitialTestClinicSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $clinic = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->whereNull('deleted_at')->first();
            if (! $clinic) {
                throw new \RuntimeException('请先运行 SingleClinicSeeder 创建初始诊所');
            }
            if (in_array($clinic->name, ['青禾社区诊所', '测试诊所', '初始测试诊所'], true)) {
                DB::table('clinic_infos')->where('id', $clinic->id)->update(['name' => env('CLINIC_NAME', '初始测试诊所'), 'updated_at' => $now]);
            }
            $departmentId = DB::table('clinic_departments')->where('clinic_id', $clinic->id)->where('name', '全科')->value('id');
            $departmentValues = ['status' => 1, 'deleted_at' => null, 'updated_at' => $now];
            if ($departmentId) {
                DB::table('clinic_departments')->where('id', $departmentId)->update($departmentValues);
            } else {
                $departmentId = DB::table('clinic_departments')->insertGetId($departmentValues + [
                    'clinic_id' => $clinic->id, 'name' => '全科', 'description' => '初始测试账号统一所属科室',
                    'sort' => 1, 'created_at' => $now,
                ]);
            }

            $accounts = [
                env('CLINIC_ADMIN_USERNAME', 'admin') => ['ADMIN', '门店管理员', 'CLINIC_ADMIN_PASSWORD'],
                'doctor' => ['DOCTOR', '林医生', 'CLINIC_DOCTOR_PASSWORD'],
                'nurse' => ['NURSE', '周护士', 'CLINIC_NURSE_PASSWORD'],
                'reception' => ['RECEPTIONIST', '陈前台', 'CLINIC_RECEPTION_PASSWORD'],
                'pharmacist' => ['PHARMACIST', '吴药师', 'CLINIC_PHARMACIST_PASSWORD'],
            ];
            foreach ($accounts as $username => [$code, $name, $passwordKey]) {
                $roleId = DB::table('roles')->where('code', $code)->where('scope_type', 'clinic')
                    ->where('clinic_id', $code === 'ADMIN' ? $clinic->id : null)->whereNull('deleted_at')->where('status', 1)->value('id');
                if (! $roleId) {
                    throw new \RuntimeException("初始测试角色 {$code} 未初始化");
                }
                $userId = DB::table('users')->where('username', $username)->value('id');
                $values = ['clinic_id' => $clinic->id, 'role_id' => $roleId, 'status' => 1, 'deleted_at' => null, 'updated_at' => $now];
                if ($userId) {
                    DB::table('users')->where('id', $userId)->update($values);
                } else {
                    $userId = DB::table('users')->insertGetId($values + [
                        'username' => $username, 'real_name' => $name, 'password' => Hash::make(env($passwordKey, '123456')), 'created_at' => $now,
                    ]);
                }

                // Only the known demo accounts are consolidated; unrelated clinics and staff stay intact.
                DB::table('user_clinics')->where('user_id', $userId)->where('clinic_id', '!=', $clinic->id)
                    ->update(['is_primary' => 0, 'status' => 2, 'deleted_at' => $now, 'updated_at' => $now]);
                DB::table('user_clinics')->updateOrInsert(['user_id' => $userId, 'clinic_id' => $clinic->id], [
                    'role_id' => $roleId, 'department_id' => $departmentId, 'is_primary' => 1, 'status' => 1,
                    'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('dept_doctor_relations')->where('doctor_id', $userId)->where('dept_id', '!=', $departmentId)
                    ->update(['is_primary' => 0, 'deleted_at' => $now, 'updated_at' => $now]);
                if ($code === 'DOCTOR') {
                    DB::table('clinic_departments')->where('id', $departmentId)->update(['leader_id' => $userId]);
                    DB::table('dept_doctor_relations')->updateOrInsert(['doctor_id' => $userId, 'dept_id' => $departmentId], [
                        'is_primary' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
            app(SoleDoctorOwnershipService::class)->syncClinic((int) $clinic->id);
        });
    }
}
