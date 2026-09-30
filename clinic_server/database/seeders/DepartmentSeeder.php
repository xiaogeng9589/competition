<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Clinic\ClinicDepartment;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\System\Role;
use App\Models\System\User;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 清空科室表和科室医生关联表
        ClinicDepartment::truncate();
        DeptDoctorRelation::truncate();

        // 获取医生角色
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        
        // 获取各诊所的医生
        $clinic1Doctors = User::where('clinic_id', 1)
            ->where('role_id', $doctorRole->id)
            ->get();
        $clinic2Doctors = User::where('clinic_id', 2)
            ->where('role_id', $doctorRole->id)
            ->get();

        // 诊所1科室
        $clinic1Depts = [
            [
                'clinic_id' => 1,
                'name' => '内科',
                'leader_id' => $clinic1Doctors[0]->id ?? null,
                'description' => '负责常见内科疾病的诊断和治疗，包括呼吸系统、消化系统、心血管系统等疾病',
                'sort' => 1,
                'status' => 1,
                'doctors' => [$clinic1Doctors[0]->id ?? null]
            ],
            [
                'clinic_id' => 1,
                'name' => '外科',
                'leader_id' => $clinic1Doctors[1]->id ?? null,
                'description' => '负责外科常见疾病的诊断和治疗，包括创伤、骨科、普外等',
                'sort' => 2,
                'status' => 1,
                'doctors' => [$clinic1Doctors[1]->id ?? null]
            ],
            [
                'clinic_id' => 1,
                'name' => '儿科',
                'leader_id' => $clinic1Doctors[0]->id ?? null,
                'description' => '负责儿童常见疾病的诊断和治疗',
                'sort' => 3,
                'status' => 1,
                'doctors' => [$clinic1Doctors[0]->id ?? null, $clinic1Doctors[1]->id ?? null]
            ],
        ];

        // 诊所2科室
        $clinic2Depts = [
            [
                'clinic_id' => 2,
                'name' => '内科',
                'leader_id' => $clinic2Doctors[0]->id ?? null,
                'description' => '负责常见内科疾病的诊断和治疗',
                'sort' => 1,
                'status' => 1,
                'doctors' => [$clinic2Doctors[0]->id ?? null]
            ],
            [
                'clinic_id' => 2,
                'name' => '中医科',
                'leader_id' => $clinic2Doctors[1]->id ?? null,
                'description' => '中医诊断和治疗，包括针灸、推拿、中药调理等',
                'sort' => 2,
                'status' => 1,
                'doctors' => [$clinic2Doctors[1]->id ?? null]
            ],
            [
                'clinic_id' => 2,
                'name' => '口腔科',
                'leader_id' => $clinic2Doctors[0]->id ?? null,
                'description' => '口腔疾病的诊断和治疗，包括牙齿修复、洗牙等',
                'sort' => 3,
                'status' => 1,
                'doctors' => [$clinic2Doctors[0]->id ?? null, $clinic2Doctors[1]->id ?? null]
            ],
        ];

        $allDepts = array_merge($clinic1Depts, $clinic2Depts);

        // 插入科室数据并绑定医生
        foreach ($allDepts as $deptData) {
            $doctors = $deptData['doctors'];
            unset($deptData['doctors']);
            
            $department = ClinicDepartment::create($deptData);
            
            // 绑定医生
            $isPrimary = 1;
            foreach ($doctors as $doctorId) {
                if ($doctorId) {
                    DeptDoctorRelation::create([
                        'dept_id' => $department->id,
                        'doctor_id' => $doctorId,
                        'is_primary' => $isPrimary
                    ]);
                    $isPrimary = 0; // 只有第一个是主要科室
                }
            }
        }
    }
}
