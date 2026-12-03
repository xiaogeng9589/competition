<?php

namespace Database\Seeders;

use App\Models\Fee\FeeItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 为报表模块生成近 45 天真实关联的门诊/处方/收费/结算演示数据（可重复安全执行）
 */
class ReportDemoSeeder extends Seeder
{
    private const PREFIX = 'RPTDEMO-';

    public function run(): void
    {
        $clinic = DB::table('clinic_infos')->orderBy('id')->first();
        if (!$clinic) {
            return;
        }
        $clinicId = (int) $clinic->id;

        $dept = DB::table('clinic_departments')->where('clinic_id', $clinicId)->orderBy('id')->first();
        $deptId = $dept ? (int) $dept->id : 1;

        $doctor = DB::table('users')
            ->where('clinic_id', $clinicId)
            ->where('username', 'doctor')
            ->first()
            ?? DB::table('users')->where('clinic_id', $clinicId)->orderBy('id')->first();

        if (!$doctor) {
            return;
        }
        $doctorId = (int) $doctor->id;

        $operator = DB::table('users')
            ->where('clinic_id', $clinicId)
            ->where('username', 'reception')
            ->first()
            ?? $doctor;
        $operatorId = (int) $operator->id;

        $patients = DB::table('patient_infos')
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $drugs = DB::table('drug_infos')
            ->where('clinic_id', $clinicId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->limit(12)
            ->get(['id', 'name', 'spec', 'unit', 'sell_price']);

        if (empty($patients) || $drugs->isEmpty()) {
            return;
        }

        // 幂等清理旧的 RPTDEMO 演示流水，避免重复叠加
        $oldSettlementIds = DB::table('settlement_records')
            ->where('clinic_id', $clinicId)
            ->where('no', 'like', self::PREFIX . '%')
            ->pluck('id')
            ->all();

        if (!empty($oldSettlementIds)) {
            $oldVisitIds = DB::table('fee_items')
                ->whereIn('settlement_id', $oldSettlementIds)
                ->pluck('visit_id')
                ->filter()
                ->unique()
                ->all();

            $oldRxIds = DB::table('prescription_orders')
                ->where('clinic_id', $clinicId)
                ->where('no', 'like', self::PREFIX . '%')
                ->pluck('id')
                ->all();

            if (!empty($oldRxIds)) {
                DB::table('prescription_drug_items')->whereIn('prescription_id', $oldRxIds)->delete();
                DB::table('prescription_orders')->whereIn('id', $oldRxIds)->delete();
            }

            DB::table('fee_items')->whereIn('settlement_id', $oldSettlementIds)->delete();
            DB::table('settlement_records')->whereIn('id', $oldSettlementIds)->delete();

            if (!empty($oldVisitIds)) {
                DB::table('diagnosis_orders')->whereIn('visit_id', $oldVisitIds)->delete();
                DB::table('patient_visit_records')->whereIn('id', $oldVisitIds)->delete();
            }
        }

        // 同步让近 24 位演示患者的建档日期自然分布在近 30 天内，保证患者增长曲线饱满
        $recentPatients = array_slice($patients, -24);
        $now = Carbon::now();
        foreach ($recentPatients as $idx => $pid) {
            $daysAgo = (int) floor(($idx / max(1, count($recentPatients) - 1)) * 29);
            $createdAt = $now->copy()->subDays($daysAgo)->setTime(9 + ($idx % 8), ($idx * 13) % 60, 0);
            DB::table('patient_infos')->where('id', $pid)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $diagnoses = [
            ['name' => '急性上呼吸道感染', 'complaint' => '咽痛、鼻塞2天'],
            ['name' => '过敏性鼻炎', 'complaint' => '阵发性喷嚏、流清涕1周'],
            ['name' => '慢性胃炎', 'complaint' => '上腹隐痛伴反酸3天'],
            ['name' => '急性咽炎', 'complaint' => '咽干咽痒、轻咳3天'],
            ['name' => '功能性消化不良', 'complaint' => '餐后腹胀纳差5天'],
            ['name' => '急性支气管炎', 'complaint' => '咳嗽咳痰4天'],
            ['name' => '湿热蕴脾证', 'complaint' => '口苦乏力、舌苔黄腻1周'],
            ['name' => '颈肩肌筋膜炎', 'complaint' => '颈肩酸痛僵硬3天'],
        ];

        $payTypes = ['微信', '微信', '微信', '医保', '医保', '支付宝', '支付宝', '现金'];
        $drugList = $drugs->values();
        $drugCount = $drugList->count();
        $patientCount = count($patients);

        $seq = 1;
        // 覆盖过去 45 天（含今天），使近 30 天与前 30 天环比均有真实数据，且近期呈稳健上升趋势
        for ($dayOffset = 44; $dayOffset >= 0; $dayOffset--) {
            $day = $now->copy()->subDays($dayOffset);
            $isWeekend = $day->isWeekend();
            // 前 15 天日均 2-3 单，近 30 天日均 3-5 单（体现诊所经营稳步增长）
            $baseCount = $dayOffset >= 30 ? 2 : 3;
            $visitCountToday = $baseCount + ($isWeekend ? 1 : 0) + (($dayOffset * 7 + 3) % 3 === 0 ? 1 : 0);

            for ($i = 0; $i < $visitCountToday; $i++) {
                $hour = min(18, 9 + $i * 2 + (($dayOffset + $i) % 2));
                $minute = (($seq * 17) % 50) + 5;
                $visitTime = $day->copy()->setTime($hour, $minute, 0);
                if ($visitTime->greaterThan($now)) {
                    $visitTime = $now->copy()->subMinutes(10 + $i * 5);
                }

                // 让前 20 位老患者更频繁复诊，形成真实复诊率
                $patientId = ($seq % 3 === 0)
                    ? $patients[$seq % min(18, $patientCount)]
                    : $patients[($seq * 5 + $dayOffset) % $patientCount];

                $diag = $diagnoses[($seq + $dayOffset) % count($diagnoses)];

                $visitId = DB::table('patient_visit_records')->insertGetId([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patientId,
                    'dept_id' => $deptId,
                    'doctor_id' => $doctorId,
                    'visit_time' => $visitTime,
                    'complaint' => $diag['complaint'],
                    'present_illness' => $diag['complaint'] . '，无明显发热寒战。',
                    'past_history' => '既往体健，未见明显异常',
                    'allergy_history' => '否认药物过敏史',
                    'diagnosis' => $diag['name'],
                    'template_type' => 'western',
                    'status' => 2,
                    'created_at' => $visitTime,
                    'updated_at' => $visitTime,
                ]);

                DB::table('diagnosis_orders')->insert([
                    'clinic_id' => $clinicId,
                    'visit_id' => $visitId,
                    'patient_id' => $patientId,
                    'doctor_id' => $doctorId,
                    'chief_complaint' => $diag['complaint'],
                    'diagnosis_name' => $diag['name'],
                    'diagnosis_desc' => $diag['name'],
                    'treatment_plan' => '对症支持治疗，规范按疗程用药。',
                    'medical_advice' => '多饮温水，注意休息，不适随诊。',
                    'created_at' => $visitTime,
                    'updated_at' => $visitTime,
                ]);

                // 生成处方及 1~3 种药品明细
                $pickedCount = 1 + (($seq + $i) % 3);
                $rxAmount = 0.0;
                $rxItems = [];
                for ($d = 0; $d < $pickedCount; $d++) {
                    $drug = $drugList[($seq * 3 + $d * 2 + $dayOffset) % $drugCount];
                    $qty = 1 + (($seq + $d) % 2);
                    $unitPrice = round((float) ($drug->sell_price ?: 12.0), 2);
                    $lineAmount = round($unitPrice * $qty, 2);
                    $rxAmount = round($rxAmount + $lineAmount, 2);
                    $rxItems[] = [
                        'drug_id' => $drug->id,
                        'spec' => $drug->spec ?? '',
                        'unit' => $drug->unit ?? '盒',
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'amount' => $lineAmount,
                    ];
                }

                $rxNo = self::PREFIX . 'RX-' . $visitTime->format('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $rxId = DB::table('prescription_orders')->insertGetId([
                    'clinic_id' => $clinicId,
                    'visit_id' => $visitId,
                    'patient_id' => $patientId,
                    'doctor_id' => $doctorId,
                    'no' => $rxNo,
                    'status' => 2,
                    'amount' => $rxAmount,
                    'created_at' => $visitTime,
                    'updated_at' => $visitTime,
                ]);

                foreach ($rxItems as $rxItem) {
                    DB::table('prescription_drug_items')->insert([
                        'prescription_id' => $rxId,
                        'clinic_id' => $clinicId,
                        'drug_id' => $rxItem['drug_id'],
                        'spec' => $rxItem['spec'],
                        'dosage' => '1',
                        'unit' => $rxItem['unit'],
                        'frequency' => '每日2次',
                        'course' => 3,
                        'quantity' => $rxItem['quantity'],
                        'unit_price' => $rxItem['unit_price'],
                        'amount' => $rxItem['amount'],
                        'created_at' => $visitTime,
                        'updated_at' => $visitTime,
                    ]);
                }

                // 费用明细与结算记录（完全一致、已支付）
                $registerFee = 12.00;
                $consultFee = 25.00;
                $therapyFee = ($seq % 3 === 0) ? (30.00 + (($seq % 3) * 15.00)) : 0.00;
                $totalPay = round($registerFee + $consultFee + $rxAmount + $therapyFee, 2);
                $payType = $payTypes[$seq % count($payTypes)];
                $payTime = $visitTime->copy()->addMinutes(12);
                if ($payTime->greaterThan($now)) {
                    $payTime = $now->copy();
                }

                $settleNo = self::PREFIX . 'ST-' . $payTime->format('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $settlementId = DB::table('settlement_records')->insertGetId([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patientId,
                    'no' => $settleNo,
                    'total' => $totalPay,
                    'discount' => 0,
                    'actual_pay' => $totalPay,
                    'pay_type' => $payType,
                    'insurance_pay' => $payType === '医保' ? round($totalPay * 0.65, 2) : 0,
                    'personal_pay' => $payType === '医保' ? round($totalPay * 0.35, 2) : $totalPay,
                    'pay_time' => $payTime,
                    'status' => 1,
                    'operator_id' => $operatorId,
                    'created_at' => $payTime,
                    'updated_at' => $payTime,
                ]);

                $feeRows = [
                    ['type' => '挂号费', 'relate_id' => $visitId, 'amount' => $registerFee],
                    ['type' => '诊疗费', 'relate_id' => $visitId, 'amount' => $consultFee],
                    ['type' => '药品费', 'relate_id' => $rxId, 'amount' => $rxAmount],
                ];
                if ($therapyFee > 0) {
                    $feeRows[] = ['type' => '治疗费', 'relate_id' => $visitId, 'amount' => $therapyFee];
                }

                foreach ($feeRows as $feeRow) {
                    DB::table('fee_items')->insert([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'visit_id' => $visitId,
                        'type' => $feeRow['type'],
                        'relate_id' => $feeRow['relate_id'],
                        'amount' => $feeRow['amount'],
                        'discount' => 0,
                        'actual_amount' => $feeRow['amount'],
                        'settled_amount' => $feeRow['amount'],
                        'settlement_id' => $settlementId,
                        'status' => FeeItem::STATUS_PAID,
                        'paid_at' => $payTime,
                        'created_at' => $payTime,
                        'updated_at' => $payTime,
                    ]);
                }

                $seq++;
            }
        }
    }
}
