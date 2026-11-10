<?php

namespace Database\Seeders;

use App\Models\Patient\PatientInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 当日虚构门诊病例；重复运行不覆盖已有记录。 */
class TodayOutpatientDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->whereNull('deleted_at')->value('id');
        $doctorId = DB::table('users')->where('clinic_id', $clinicId)->where('username', 'doctor')->whereNull('deleted_at')->value('id');
        $departmentId = DB::table('clinic_departments')->where('clinic_id', $clinicId)->where('name', '全科')->whereNull('deleted_at')->value('id');
        if (! $clinicId || ! $doctorId || ! $departmentId) {
            throw new \RuntimeException('请先创建默认诊所、全科和演示医生。');
        }

        $cases = [
            ['安宁', 2, 32, 'chinese', '咳嗽、咽痒 3 天', '3 天前出现咽痒、间断咳嗽，少量白痰，无明显气促及胸痛。', '咳嗽', '风邪犯肺证', '疏风宣肺', '舌淡红，苔薄白', '脉浮'],
            ['泽宇', 1, 45, 'western', '鼻塞、流清涕 1 周', '晨起鼻塞、喷嚏及清涕，接触灰尘后明显，无发热。', '过敏性鼻炎（拟）', null, null, null, null],
            ['雨晴', 2, 28, 'chinese', '睡眠欠佳、易醒 2 周', '近两周入睡较慢，夜间易醒，伴疲倦，近期工作繁忙。', '不寐', '心脾两虚证（拟）', '健脾养心', '舌淡，苔薄白', '脉细'],
            ['明远', 1, 52, 'western', '餐后上腹胀满 5 天', '餐后上腹胀满，偶有嗳气，无呕吐及黑便，近期进餐不规律。', '消化不良（拟）', null, null, null, null],
            ['若岚', 2, 39, 'chinese', '颈肩酸痛 1 周', '久坐后颈肩酸痛，转头时加重，休息后减轻，无肢体麻木。', '项痹', '气滞血瘀证（拟）', '活血通络', '舌淡暗，苔薄', '脉弦'],
            ['知秋', 1, 61, 'western', '血压随访', '既往有血压升高史，本次携带家庭监测记录复诊，无头痛、胸闷。', '血压随访', null, null, null, null],
            ['清和', 2, 48, 'chinese', '食欲欠佳、乏力 10 天', '近 10 天食欲下降，餐后稍胀，伴乏力，二便基本正常。', '纳呆', '脾胃虚弱证（拟）', '健脾和胃', '舌淡，苔白', '脉缓'],
            ['星禾', 1, 24, 'western', '咽部不适 2 天', '近两天咽干、吞咽时轻度不适，偶有干咳，无呼吸困难。', '咽部不适待查', null, null, null, null],
        ];

        $today = now('Asia/Shanghai');
        $created = 0;
        DB::transaction(function () use ($clinicId, $doctorId, $departmentId, $cases, $today, &$created) {
            foreach ($cases as $index => [$name, $gender, $age, $format, $complaint, $illness, $diagnosis, $syndrome, $treatment, $look, $pulse]) {
                $queueNo = 'TODAY-DEMO-'.$today->format('ymd').'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                if (DB::table('register_records')->where('clinic_id', $clinicId)->where('queue_no', $queueNo)->exists()) {
                    continue;
                }

                $phone = '19900003'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                $patient = PatientInfo::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('phone', $phone)->first();
                if (! $patient) {
                    $patient = PatientInfo::create([
                        'clinic_id' => $clinicId, 'name' => '模拟'.$name, 'gender' => $gender, 'age' => $age,
                        'phone' => $phone, 'address' => '虚构演示地址',
                    ]);
                }

                $time = $today->copy()->startOfDay()->addMinutes(min($today->hour * 60 + $today->minute, 8 * 60 + $index * 35));
                $completed = $index >= 5;
                $registerId = DB::table('register_records')->insertGetId([
                    'clinic_id' => $clinicId, 'patient_id' => $patient->id, 'doctor_id' => $doctorId,
                    'dept_id' => $departmentId, 'queue_no' => $queueNo, 'type' => '普通门诊', 'fee' => 0,
                    'register_time' => $time, 'visit_date' => $today->toDateString(), 'status' => $completed ? 3 : 2,
                    'created_at' => $time, 'updated_at' => $time,
                ]);
                DB::table('patient_visit_records')->insert([
                    'clinic_id' => $clinicId, 'patient_id' => $patient->id, 'register_id' => $registerId,
                    'doctor_id' => $doctorId, 'dept_id' => $departmentId, 'visit_time' => $time,
                    'complaint' => $complaint, 'present_illness' => $illness.'（虚构演示病历）',
                    'past_history' => $index === 5 ? '既往血压升高，具体用药待核实（演示）。' : '既往史无特殊记录（演示）。',
                    'allergy_history' => '药物过敏史待核实（演示）。',
                    'diagnosis' => $diagnosis, 'template_type' => $format,
                    'look_diagnosis' => $look, 'pulse_diagnosis' => $pulse,
                    'ask_diagnosis' => $format === 'chinese' ? '食欲及二便情况见现病史，其他情况待进一步问诊。' : null,
                    'syndrome' => $syndrome, 'treatment' => $treatment,
                    'pe_temperature' => 36.5, 'pe_systolic_bp' => $index === 5 ? 138 : 120,
                    'pe_diastolic_bp' => $index === 5 ? 86 : 78, 'pe_heart_rate' => 76,
                    'suggestion' => '结合实际问诊及检查结果完善诊疗计划（模拟）。',
                    'advice_lifestyle' => '规律作息，记录症状变化；按医生建议复诊（模拟）。',
                    'status' => $completed ? 2 : 1, 'created_at' => $time, 'updated_at' => $time,
                ]);
                $created++;
            }
        });

        $this->command?->info('已添加 '.$created.' 条 '.$today->toDateString().' 的虚构门诊病历。');
    }
}
