<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient\DiagnosisOrder;
use App\Models\Patient\ExaminationOrder;
use App\Models\Patient\ExaminationResult;
use App\Models\System\User;
use App\Models\System\Role;

class DiagnosisSeeder extends Seeder
{
    /**
     * 填充诊断单和检查单数据
     */
    public function run(): void
    {
        DiagnosisOrder::truncate();
        ExaminationOrder::truncate();
        ExaminationResult::truncate();

        // 获取医生和护士
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $nurseRole = Role::where('code', 'NURSE')->first();
        
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();
        $clinic1Nurse = User::where('clinic_id', 1)->where('role_id', $nurseRole->id)->first();
        $clinic2Nurse = User::where('clinic_id', 2)->where('role_id', $nurseRole->id)->first();

        // 诊断单
        $diagnosisOrders = [
            [
                'clinic_id' => 1,
                'visit_id' => 1,
                'patient_id' => 1, // 张三
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'code' => 'J06.9', // ICD-10编码
                'conclusion' => '急性上呼吸道感染',
                'plan' => "1. 口服抗病毒药物（利巴韦林）\n2. 对症治疗（退热、止咳）\n3. 多饮水、多休息\n4. 3天后复诊评估",
                'archive_status' => 1, // 已归档
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'visit_id' => 2,
                'patient_id' => 2, // 李四
                'doctor_id' => $clinic1Doctors[1]->id ?? 4,
                'code' => 'S63.5', // ICD-10编码
                'conclusion' => '右腕关节扭伤',
                'plan' => "1. 冷敷处理（48小时内）\n2. 弹力绷带固定\n3. 口服消炎止痛药\n4. 1周后复查X光",
                'archive_status' => 1, // 已归档
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 3,
                'patient_id' => 4, // 赵六
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'code' => 'I25.1', // ICD-10编码
                'conclusion' => '冠状动脉粥样硬化性心脏病',
                'plan' => "1. 规律服用抗血小板药物（阿司匹林）\n2. 服用他汀类药物控制血脂\n3. 控制血压（目标<140/90mmHg）\n4. 定期复查心电图、心脏彩超",
                'archive_status' => 1, // 已归档
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 4,
                'patient_id' => 6, // 孙八
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'code' => 'E11.9', // ICD-10编码
                'conclusion' => '2型糖尿病',
                'plan' => "1. 调整二甲双胍剂量至500mg bid\n2. 严格控制饮食，低糖低脂\n3. 每日运动30分钟\n4. 每周监测空腹及餐后血糖\n5. 1月后复查糖化血红蛋白",
                'archive_status' => 1, // 已归档
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        DiagnosisOrder::insert($diagnosisOrders);

        // 检查单
        $examinationOrders = [
            [
                'clinic_id' => 1,
                'visit_id' => 1,
                'patient_id' => 1, // 张三
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'type' => '血常规',
                'part' => '静脉血',
                'requirement' => '空腹采血',
                'fee' => 35.00,
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'visit_id' => 2,
                'patient_id' => 2, // 李四
                'doctor_id' => $clinic1Doctors[1]->id ?? 4,
                'type' => 'X光',
                'part' => '右手腕',
                'requirement' => '正侧位片',
                'fee' => 80.00,
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 3,
                'patient_id' => 4, // 赵六
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'type' => '心电图',
                'part' => '心脏',
                'requirement' => '常规12导联',
                'fee' => 50.00,
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 3,
                'patient_id' => 4, // 赵六
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'type' => '血脂四项',
                'part' => '静脉血',
                'requirement' => '空腹12小时',
                'fee' => 120.00,
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 4,
                'patient_id' => 6, // 孙八
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'type' => '糖化血红蛋白',
                'part' => '静脉血',
                'requirement' => '无需空腹',
                'fee' => 80.00,
                'status' => 2, // 已完成
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        ExaminationOrder::insert($examinationOrders);

        // 检查结果
        $examinationResults = [
            [
                'clinic_id' => 1,
                'exam_id' => 1,
                'patient_id' => 1,
                'content' => "白细胞计数：10.5×10^9/L（偏高↑）\n中性粒细胞比例：75%（偏高↑）\n淋巴细胞比例：20%\n红细胞计数：4.5×10^12/L（正常）\n血红蛋白：135g/L（正常）\n血小板计数：220×10^9/L（正常）\n\n结论：白细胞轻度升高，中性粒细胞比例偏高，提示细菌感染可能",
                'report_url' => null,
                'executor_id' => $clinic1Nurse->id ?? 5,
                'audit_status' => 1, // 已审核
                'auditor_id' => $clinic1Doctors[0]->id ?? 3,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'exam_id' => 2,
                'patient_id' => 2,
                'content' => "右腕关节正侧位X光片：\n1. 骨质结构完整，未见明显骨折线\n2. 关节间隙正常\n3. 软组织肿胀明显\n\n结论：右腕关节软组织损伤，未见骨折",
                'report_url' => null,
                'executor_id' => $clinic1Nurse->id ?? 5,
                'audit_status' => 1, // 已审核
                'auditor_id' => $clinic1Doctors[1]->id ?? 4,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'exam_id' => 3,
                'patient_id' => 4,
                'content' => "心电图报告：\n心率：72次/分\n心律：窦性心律\nP波：正常\nPR间期：0.16s\nQRS波群：正常\nST段：V4-V6导联ST段压低0.1mV\nT波：V4-V6导联T波低平\n\n结论：窦性心律，ST-T改变，提示心肌缺血可能",
                'report_url' => null,
                'executor_id' => $clinic2Nurse->id ?? 13,
                'audit_status' => 1, // 已审核
                'auditor_id' => $clinic2Doctors[0]->id ?? 11,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'exam_id' => 4,
                'patient_id' => 4,
                'content' => "血脂四项：\n总胆固醇(TC)：6.2mmol/L（偏高↑）\n甘油三酯(TG)：2.1mmol/L（偏高↑）\n高密度脂蛋白(HDL-C)：1.0mmol/L（偏低↓）\n低密度脂蛋白(LDL-C)：4.2mmol/L（偏高↑）\n\n结论：血脂异常，建议调整饮食并服用降脂药物",
                'report_url' => null,
                'executor_id' => $clinic2Nurse->id ?? 13,
                'audit_status' => 1, // 已审核
                'auditor_id' => $clinic2Doctors[0]->id ?? 11,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'exam_id' => 5,
                'patient_id' => 6,
                'content' => "糖化血红蛋白(HbA1c)：8.5%（偏高↑）\n\n参考范围：4.0-6.0%\n糖尿病控制目标：<7.0%\n\n结论：糖化血红蛋白偏高，提示近3个月血糖控制不佳，需调整治疗方案",
                'report_url' => null,
                'executor_id' => $clinic2Nurse->id ?? 13,
                'audit_status' => 1, // 已审核
                'auditor_id' => $clinic2Doctors[0]->id ?? 11,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        ExaminationResult::insert($examinationResults);
    }
}
