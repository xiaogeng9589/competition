<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PatientNursingRecord;
use App\Models\System\User;
use App\Models\System\Role;
use App\Models\Clinic\ClinicDepartment;
use Carbon\Carbon;

class VisitRecordSeeder extends Seeder
{
    /**
     * 填充就诊记录和护理记录数据
     */
    public function run(): void
    {
        PatientVisitRecord::truncate();
        PatientNursingRecord::truncate();

        // 获取医生和护士
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $nurseRole = Role::where('code', 'NURSE')->first();
        
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();
        $clinic1Nurse = User::where('clinic_id', 1)->where('role_id', $nurseRole->id)->first();
        $clinic2Nurse = User::where('clinic_id', 2)->where('role_id', $nurseRole->id)->first();
        
        // 获取科室
        $clinic1Depts = ClinicDepartment::where('clinic_id', 1)->get();
        $clinic2Depts = ClinicDepartment::where('clinic_id', 2)->get();

        // 就诊记录
        $visitRecords = [
            // 诊所1的就诊记录
            [
                'clinic_id' => 1,
                'patient_id' => 1, // 张三
                'register_id' => 1,
                'dept_id' => $clinic1Depts[0]->id ?? 1,
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'visit_time' => Carbon::now()->subDays(2),
                'complaint' => '头痛、发热3天',
                'present_illness' => '患者3天前无明显诱因出现头痛，伴发热，体温最高38.5℃，伴有轻微咳嗽、流涕',
                'diagnosis' => '上呼吸道感染',
                'suggestion' => '多休息，多饮水，按时服药，如症状加重请及时复诊',
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 2, // 李四
                'register_id' => 2,
                'dept_id' => $clinic1Depts[1]->id ?? 2,
                'doctor_id' => $clinic1Doctors[1]->id ?? 4,
                'visit_time' => Carbon::now()->subDay(),
                'complaint' => '右手腕扭伤2天',
                'present_illness' => '患者2天前运动时不慎扭伤右手腕，局部肿胀疼痛，活动受限',
                'diagnosis' => '右腕关节扭伤',
                'suggestion' => '冷敷48小时后改热敷，制动休息，避免剧烈运动，1周后复查',
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的就诊记录
            [
                'clinic_id' => 2,
                'patient_id' => 4, // 赵六
                'register_id' => 5,
                'dept_id' => $clinic2Depts[0]->id ?? 4,
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'visit_time' => Carbon::now()->subDays(3),
                'complaint' => '胸闷、心悸1周',
                'present_illness' => '患者1周前开始出现胸闷、心悸，活动后加重，休息后可缓解，无胸痛',
                'diagnosis' => '冠状动脉粥样硬化性心脏病',
                'suggestion' => '规律服药，低盐低脂饮食，适当运动，定期复查心电图和心脏彩超',
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 6, // 孙八
                'register_id' => 7,
                'dept_id' => $clinic2Depts[0]->id ?? 4,
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'visit_time' => Carbon::now()->subDays(5),
                'complaint' => '血糖控制不佳1月',
                'present_illness' => '患者糖尿病病史3年，近1月血糖控制不佳，空腹血糖波动在8-12mmol/L',
                'diagnosis' => '2型糖尿病',
                'suggestion' => '调整降糖药物剂量，严格控制饮食，加强运动，定期监测血糖',
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        PatientVisitRecord::insert($visitRecords);

        // 护理记录
        $nursingRecords = [
            [
                'clinic_id' => 1,
                'patient_id' => 1, // 张三
                'visit_id' => 1,
                'nurse_id' => $clinic1Nurse->id ?? 5,
                'type' => '体温测量',
                'content' => '测量体温38.2℃，给予物理降温（温水擦浴），30分钟后复测体温37.8℃',
                'nursing_time' => Carbon::now()->subDays(2),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 1, // 张三
                'visit_id' => 1,
                'nurse_id' => $clinic1Nurse->id ?? 5,
                'type' => '采血',
                'content' => '采集静脉血5ml送检血常规，穿刺点无渗血',
                'nursing_time' => Carbon::now()->subDays(2)->addMinutes(30),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 2, // 李四
                'visit_id' => 2,
                'nurse_id' => $clinic1Nurse->id ?? 5,
                'type' => '伤口处理',
                'content' => '右手腕冷敷处理20分钟，弹力绷带固定，指导患者抬高患肢',
                'nursing_time' => Carbon::now()->subDay(),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 4, // 赵六
                'visit_id' => 3,
                'nurse_id' => $clinic2Nurse->id ?? 13,
                'type' => '心电图检查',
                'content' => '协助完成12导联心电图检查，结果显示窦性心律，ST-T改变',
                'nursing_time' => Carbon::now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 4, // 赵六
                'visit_id' => 3,
                'nurse_id' => $clinic2Nurse->id ?? 13,
                'type' => '血压测量',
                'content' => '测量血压145/95mmHg，嘱患者休息10分钟后复测，血压140/90mmHg',
                'nursing_time' => Carbon::now()->subDays(3)->addMinutes(15),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 6, // 孙八
                'visit_id' => 4,
                'nurse_id' => $clinic2Nurse->id ?? 13,
                'type' => '血糖监测',
                'content' => '测量空腹血糖9.8mmol/L，餐后2小时血糖14.2mmol/L，记录并报告医生',
                'nursing_time' => Carbon::now()->subDays(5),
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        PatientNursingRecord::insert($nursingRecords);
    }
}
