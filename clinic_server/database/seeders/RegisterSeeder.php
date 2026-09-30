<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient\RegisterRecord;
use App\Models\System\User;
use App\Models\System\Role;
use App\Models\Clinic\ClinicDepartment;
use Carbon\Carbon;

class RegisterSeeder extends Seeder
{
    /**
     * 填充挂号记录数据
     */
    public function run(): void
    {
        RegisterRecord::truncate();

        // 获取医生
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();
        
        // 获取科室
        $clinic1Depts = ClinicDepartment::where('clinic_id', 1)->get();
        $clinic2Depts = ClinicDepartment::where('clinic_id', 2)->get();

        $registers = [
            // 诊所1的挂号记录
            [
                'clinic_id' => 1,
                'patient_id' => 1, // 张三
                'dept_id' => $clinic1Depts[0]->id ?? 1, // 内科
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'type' => '普通门诊',
                'fee' => 10.00,
                'register_time' => Carbon::now()->subDays(2),
                'visit_date' => Carbon::now()->subDays(2)->toDateString(),
                'queue_no' => 'A001',
                'status' => 2, // 已就诊
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 2, // 李四
                'dept_id' => $clinic1Depts[1]->id ?? 2, // 外科
                'doctor_id' => $clinic1Doctors[1]->id ?? 4,
                'type' => '专家门诊',
                'fee' => 30.00,
                'register_time' => Carbon::now()->subDay(),
                'visit_date' => Carbon::now()->subDay()->toDateString(),
                'queue_no' => 'B001',
                'status' => 2, // 已就诊
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 3, // 王五
                'dept_id' => $clinic1Depts[0]->id ?? 1, // 内科
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'type' => '普通门诊',
                'fee' => 10.00,
                'register_time' => Carbon::now(),
                'visit_date' => Carbon::now()->toDateString(),
                'queue_no' => 'A002',
                'status' => 1, // 待就诊
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 1, // 张三复诊
                'dept_id' => $clinic1Depts[0]->id ?? 1,
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'type' => '复诊',
                'fee' => 10.00,
                'register_time' => Carbon::now(),
                'visit_date' => Carbon::now()->toDateString(),
                'queue_no' => 'A003',
                'status' => 0, // 待叫号
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的挂号记录
            [
                'clinic_id' => 2,
                'patient_id' => 4, // 赵六
                'dept_id' => $clinic2Depts[0]->id ?? 4, // 内科
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'type' => '普通门诊',
                'fee' => 10.00,
                'register_time' => Carbon::now()->subDays(3),
                'visit_date' => Carbon::now()->subDays(3)->toDateString(),
                'queue_no' => 'C001',
                'status' => 2, // 已就诊
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 5, // 钱七
                'dept_id' => $clinic2Depts[1]->id ?? 5, // 中医科
                'doctor_id' => $clinic2Doctors[1]->id ?? 12,
                'type' => '中医门诊',
                'fee' => 20.00,
                'register_time' => Carbon::now(),
                'visit_date' => Carbon::now()->toDateString(),
                'queue_no' => 'D001',
                'status' => 1, // 待就诊
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 6, // 孙八
                'dept_id' => $clinic2Depts[0]->id ?? 4,
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'type' => '普通门诊',
                'fee' => 10.00,
                'register_time' => Carbon::now(),
                'visit_date' => Carbon::now()->toDateString(),
                'queue_no' => 'C002',
                'status' => 0, // 待叫号
                'cancel_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        RegisterRecord::insert($registers);
    }
}
