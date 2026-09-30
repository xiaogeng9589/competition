<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient\PatientInfo;

class PatientSeeder extends Seeder
{
    /**
     * 填充患者数据
     */
    public function run(): void
    {
        PatientInfo::truncate();

        $patients = [
            // 诊所1的患者
            [
                'clinic_id' => 1,
                'name' => '张三',
                'gender' => 1, // 1=男，2=女
                'age' => 35,
                'id_card' => '110101198801011234',
                'phone' => '13900001001',
                'address' => '北京市朝阳区建国路100号',
                'past_history' => '高血压病史5年',
                'allergy_history' => '青霉素过敏',
                'insurance_no' => 'YB202501001',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'name' => '李四',
                'gender' => 2,
                'age' => 28,
                'id_card' => '110101199501021235',
                'phone' => '13900001002',
                'address' => '北京市朝阳区望京街50号',
                'past_history' => '无',
                'allergy_history' => '无',
                'insurance_no' => 'YB202501002',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'name' => '王五',
                'gender' => 1,
                'age' => 45,
                'id_card' => '110101197801031236',
                'phone' => '13900001003',
                'address' => '北京市朝阳区三里屯路20号',
                'past_history' => '糖尿病病史3年',
                'allergy_history' => '磺胺类药物过敏',
                'insurance_no' => 'YB202501003',
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的患者
            [
                'clinic_id' => 2,
                'name' => '赵六',
                'gender' => 1,
                'age' => 50,
                'id_card' => '110101197301041237',
                'phone' => '13900002001',
                'address' => '北京市海淀区中关村大街1号',
                'past_history' => '冠心病病史2年',
                'allergy_history' => '无',
                'insurance_no' => 'YB202502001',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'name' => '钱七',
                'gender' => 2,
                'age' => 32,
                'id_card' => '110101199101051238',
                'phone' => '13900002002',
                'address' => '北京市海淀区学院路10号',
                'past_history' => '无',
                'allergy_history' => '海鲜过敏',
                'insurance_no' => 'YB202502002',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'name' => '孙八',
                'gender' => 1,
                'age' => 60,
                'id_card' => '110101196301061239',
                'phone' => '13900002003',
                'address' => '北京市海淀区西直门外大街5号',
                'past_history' => '高血压、糖尿病',
                'allergy_history' => '无',
                'insurance_no' => 'YB202502003',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        PatientInfo::insert($patients);
    }
}
