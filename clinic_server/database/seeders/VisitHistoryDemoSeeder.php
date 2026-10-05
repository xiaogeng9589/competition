<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Fictional historical visits for checking the outpatient history layout. */
class VisitHistoryDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
        $doctorId = DB::table('users')->where('username', 'doctor')->where('clinic_id', $clinicId)->value('id');
        $departmentId = DB::table('clinic_departments')->where('clinic_id', $clinicId)
            ->where('name', '全科')->whereNull('deleted_at')->value('id');
        if (! $clinicId || ! $doctorId || ! $departmentId) {
            $this->command?->warn('请先创建默认诊所、全科和演示医生。');
            return;
        }

        $patients = DB::table('patient_infos')->where('clinic_id', $clinicId)
            ->where('phone', 'like', '1390000%')->whereNull('deleted_at')->get();
        $cases = [
            [7, 'western', '咳嗽、咽部不适 3 天', '上呼吸道感染',
                '3 天前出现咽部不适，伴间断干咳及少量白色痰，夜间较明显。无胸痛、气促，饮食和睡眠尚可。今日复诊，症状较前减轻。',
                '注意休息，适量饮水，记录症状变化；如有持续发热或呼吸困难，及时复诊。'],
            [14, 'western', '鼻塞、流涕 1 周', '过敏性鼻炎',
                '近一周晨起鼻塞、阵发性喷嚏，伴清水样鼻涕。无发热，接触灰尘后症状加重。',
                '保持室内通风，避免接触已知过敏原，按约定时间随访。'],
            [30, 'chinese', '睡眠欠佳，伴乏力 2 周', '不寐（心脾两虚证）',
                '入睡困难，夜间易醒，伴神疲乏力、食欲欠佳。二便正常，近期工作节奏较快。',
                '规律作息，睡前减少电子屏幕使用，适当运动；一周后复诊评估。'],
            [45, 'western', '餐后上腹胀满 5 天', '消化不良',
                '餐后上腹部胀满，偶有嗳气，无呕吐、黑便。近期饮食不规律，腹部无明显压痛。',
                '规律进餐，避免过饱，记录饮食与不适的关系。'],
            [75, 'chinese', '颈肩酸痛，活动受限 1 周', '项痹（气滞血瘀证）',
                '久坐后颈肩酸痛，转头时不适加重，休息后可缓解，无肢体麻木。',
                '减少久坐，适当活动颈肩，避免受凉，持续不适时复诊。'],
            [120, 'western', '健康检查及咨询', '健康咨询',
                '无明显不适，进行日常健康咨询，了解饮食、运动及作息情况。',
                '保持规律作息与均衡饮食，定期进行健康评估。'],
        ];
        $drug = DB::table('drug_infos')->where('clinic_id', $clinicId)
            ->where('name', '维生素C片')->whereNull('deleted_at')->first();

        DB::transaction(function () use ($clinicId, $doctorId, $departmentId, $patients, $cases, $drug) {
            foreach ($patients as $patient) {
                foreach ($cases as $index => [$days, $format, $complaint, $diagnosis, $illness, $advice]) {
                    $time = now('Asia/Shanghai')->subDays($days)->setTime(9 + $index, 15);
                    $queueNo = 'VH-'.$patient->id.'-'.$index;
                    DB::table('register_records')->updateOrInsert(
                        ['clinic_id' => $clinicId, 'queue_no' => $queueNo],
                        [
                            'patient_id' => $patient->id, 'dept_id' => $departmentId, 'doctor_id' => $doctorId,
                            'type' => '普通门诊', 'fee' => 0, 'register_time' => $time,
                            'visit_date' => $time->toDateString(), 'status' => 2,
                            'deleted_at' => null, 'created_at' => $time, 'updated_at' => $time,
                        ]
                    );
                    $registerId = DB::table('register_records')->where('clinic_id', $clinicId)
                        ->where('queue_no', $queueNo)->value('id');
                    DB::table('patient_visit_records')->updateOrInsert(
                        ['clinic_id' => $clinicId, 'register_id' => $registerId],
                        [
                            'patient_id' => $patient->id, 'dept_id' => $departmentId, 'doctor_id' => $doctorId,
                            'visit_time' => $time, 'complaint' => $complaint,
                            'present_illness' => $illness.'（模拟病历，仅用于排版演示。）',
                            'past_history' => '既往体健，无手术及外伤史（演示）。',
                            'allergy_history' => '未发现明确药物过敏史（演示）。',
                            'family_history' => '无特殊家族史（演示）。', 'personal_history' => '生活规律（演示）。',
                            'diagnosis' => $diagnosis, 'suggestion' => $advice,
                            'template_type' => $format,
                            'look_diagnosis' => $format === 'chinese' ? '神色尚可，舌淡，苔薄白。' : null,
                            'listen_diagnosis' => $format === 'chinese' ? '声音清晰，无特殊气味。' : null,
                            'ask_diagnosis' => $format === 'chinese' ? '纳食一般，二便正常，无明显寒热。' : null,
                            'pulse_diagnosis' => $format === 'chinese' ? '脉细。' : null,
                            'syndrome' => $format === 'chinese' ? $diagnosis : null,
                            'treatment' => $format === 'chinese' ? '结合四诊进行辨证调理（演示）。' : null,
                            'pe_temperature' => 36.5, 'pe_systolic_bp' => 120, 'pe_diastolic_bp' => 78,
                            'pe_heart_rate' => 76, 'pe_respiratory_rate' => 18,
                            'advice_lifestyle' => $advice, 'advice_precautions' => '本记录为模拟数据。',
                            'advice_follow_up_date' => $time->copy()->addDays(7)->toDateString(),
                            'status' => 2, 'deleted_at' => null, 'created_at' => $time, 'updated_at' => $time,
                        ]
                    );
                    // A completed demo prescription supplies amount and medicine summary layouts.
                    if ($drug && $index === 5) {
                        $visitId = DB::table('patient_visit_records')->where('clinic_id', $clinicId)
                            ->where('register_id', $registerId)->value('id');
                        $no = 'DEMO-HRX-'.$patient->id.'-'.$index;
                        DB::table('prescription_orders')->updateOrInsert(['no' => $no], [
                            'clinic_id' => $clinicId, 'visit_id' => $visitId, 'patient_id' => $patient->id,
                            'doctor_id' => $doctorId, 'status' => 3, 'amount' => $drug->sell_price,
                            'dispense_time' => $time, 'dispense_remark' => '模拟处方，仅用于排版演示。',
                            'deleted_at' => null, 'created_at' => $time, 'updated_at' => $time,
                        ]);
                        $prescriptionId = DB::table('prescription_orders')->where('no', $no)->value('id');
                        DB::table('prescription_drug_items')->updateOrInsert(
                            ['prescription_id' => $prescriptionId, 'drug_id' => $drug->id],
                            [
                                'clinic_id' => $clinicId, 'spec' => $drug->spec, 'dosage' => 1,
                                'unit' => '片', 'frequency' => '每日一次（演示）', 'course' => 3,
                                'quantity' => 1, 'unit_price' => $drug->sell_price, 'amount' => $drug->sell_price,
                                'deleted_at' => null, 'created_at' => $time, 'updated_at' => $time,
                            ]
                        );
                    }
                }
            }
        }, 3);

        $this->command?->info('已为 '.$patients->count().' 位演示患者补充 '.($patients->count() * count($cases)).' 条就诊历史。');
    }
}
