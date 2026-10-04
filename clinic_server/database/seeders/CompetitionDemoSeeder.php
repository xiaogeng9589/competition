<?php

namespace Database\Seeders;

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Deterministic, fictional records for the single-clinic competition demo.
 */
class CompetitionDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
            $departmentId = DB::table('clinic_departments')
                ->where('clinic_id', $clinicId)->where('name', '全科')->value('id');

            $staff = [
                'doctor' => ['DOCTOR', '林医生', 'CLINIC_DOCTOR_PASSWORD'],
                'nurse' => ['NURSE', '周护士', 'CLINIC_NURSE_PASSWORD'],
                'reception' => ['RECEPTIONIST', '陈前台', 'CLINIC_RECEPTION_PASSWORD'],
                'pharmacist' => ['PHARMACIST', '吴药师', 'CLINIC_PHARMACIST_PASSWORD'],
            ];
            $staffIds = [];
            foreach ($staff as $username => [$roleCode, $realName, $passwordKey]) {
                $roleId = DB::table('roles')->where('code', $roleCode)->whereNull('clinic_id')->value('id');
                $userId = DB::table('users')->where('username', $username)->value('id');
                if (! $userId) {
                    $userId = DB::table('users')->insertGetId([
                        'username' => $username,
                        'password' => Hash::make(env($passwordKey, '123456')),
                        'real_name' => $realName,
                        'role_id' => $roleId,
                        'clinic_id' => $clinicId,
                        'status' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                DB::table('users')->where('id', $userId)->where('real_name', '测试医生')
                    ->update(['real_name' => $realName, 'updated_at' => $now]);
                DB::table('user_clinics')->updateOrInsert(
                    ['user_id' => $userId, 'clinic_id' => $clinicId],
                    ['role_id' => $roleId, 'is_primary' => 1, 'status' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]
                );
                $staffIds[$username] = $userId;
            }
            app(SoleDoctorOwnershipService::class)->syncClinic((int) $clinicId);
            DB::table('clinic_departments')->where('id', $departmentId)
                ->update(['leader_id' => $staffIds['doctor'], 'updated_at' => $now]);

            $cases = [
                ['林青', 2, 29, '咳嗽两天', '上呼吸道感染'],
                ['许明', 1, 42, '头痛与乏力', '紧张性头痛'],
                ['赵宁', 2, 36, '胃部不适', '消化不良'],
                ['宋安', 1, 51, '复查血压', '血压偏高'],
                ['叶敏', 2, 24, '鼻塞与流涕', '过敏性鼻炎'],
                ['罗川', 1, 33, '咽部不适', '急性咽炎'],
                ['顾兰', 2, 58, '血糖随访', '血糖异常'],
                ['唐悦', 2, 31, '轻度发热', '发热待查'],
                ['何平', 1, 47, '皮肤瘙痒', '接触性皮炎'],
                ['沈佳', 2, 39, '睡眠欠佳', '睡眠障碍'],
                ['蒋文', 1, 44, '预约复诊', '上呼吸道感染复诊'],
                ['范琳', 2, 27, '健康咨询', '健康咨询'],
            ];
            $extraNames = [
                '陆晨', '秦月', '韩磊', '邵宁', '魏佳', '马思', '袁航', '董宁',
                '苏悦', '郑凯', '彭云', '曹敏', '丁然', '梁青', '谢文', '吕佳',
                '金浩', '夏雨', '程曦', '白宁', '任丽', '孟凡', '方悦', '贺林',
            ];
            foreach ($extraNames as $index => $extraName) {
                $template = $cases[$index % 7];
                $cases[] = [$extraName, $index % 2 + 1, 22 + ($index * 3) % 49, $template[3], $template[4]];
            }
            $patientIds = [];
            foreach ($cases as $index => [$name, $gender, $age]) {
                $phone = '1390000'.str_pad((string) (1001 + $index), 4, '0', STR_PAD_LEFT);
                DB::table('patient_infos')->updateOrInsert(
                    ['clinic_id' => $clinicId, 'phone' => $phone],
                    ['name' => $name, 'gender' => $gender, 'age' => $age, 'address' => '演示数据', 'created_at' => $now, 'updated_at' => $now]
                );
                $patientIds[] = DB::table('patient_infos')->where('clinic_id', $clinicId)->where('phone', $phone)->value('id');
            }

            foreach ($cases as $index => [$name, $gender, $age, $complaint, $diagnosis]) {
                $patientId = $patientIds[$index];
                if ($index < 26) {
                    $visitDay = $index < 20 ? $now->copy()->subDays(20 - $index) : $now->copy();
                    $queueNo = 'DEMO'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                    DB::table('register_records')->updateOrInsert(
                        ['clinic_id' => $clinicId, 'queue_no' => $queueNo],
                        [
                            'patient_id' => $patientId,
                            'dept_id' => $departmentId,
                            'doctor_id' => $staffIds['doctor'],
                            'type' => '普通门诊',
                            'fee' => 12,
                            'register_time' => $visitDay->copy()->setTime(8, 30),
                            'visit_date' => $visitDay->toDateString(),
                            'status' => $index < 20 ? 2 : 1,
                            'created_at' => $visitDay,
                            'updated_at' => $now,
                        ]
                    );
                    $registerId = DB::table('register_records')->where('clinic_id', $clinicId)->where('queue_no', $queueNo)->value('id');

                    $visitId = null;
                    if ($index < 20) {
                        DB::table('patient_visit_records')->updateOrInsert(
                            ['clinic_id' => $clinicId, 'register_id' => $registerId],
                            [
                                'patient_id' => $patientId,
                                'dept_id' => $departmentId,
                                'doctor_id' => $staffIds['doctor'],
                                'visit_time' => $visitDay->copy()->setTime(9, 15),
                                'complaint' => $complaint,
                                'present_illness' => '比赛演示用模拟病历，无真实患者信息。',
                                'diagnosis' => $diagnosis,
                                'suggestion' => '按门诊流程随访。',
                                'status' => 2,
                                'created_at' => $visitDay,
                                'updated_at' => $now,
                            ]
                        );
                        $visitId = DB::table('patient_visit_records')->where('clinic_id', $clinicId)->where('register_id', $registerId)->value('id');
                    }

                    foreach (['挂号费' => 12, '诊疗费' => 25] as $feeType => $amount) {
                        if ($feeType === '诊疗费' && ! $visitId) {
                            continue;
                        }
                        DB::table('fee_items')->updateOrInsert(
                            ['clinic_id' => $clinicId, 'patient_id' => $patientId, 'type' => $feeType, 'relate_id' => $registerId],
                            [
                                'visit_id' => $visitId,
                                'amount' => $amount,
                                'discount' => 0,
                                'actual_amount' => $amount,
                                'status' => $visitId ? 2 : 1,
                                'paid_at' => $visitId ? $visitDay->copy()->setTime(10, 30) : null,
                                'created_at' => $visitDay,
                                'updated_at' => $now,
                            ]
                        );
                    }

                    if ($visitId) {
                        $settlementNo = 'DEMO-SETTLE-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                        DB::table('settlement_records')->updateOrInsert(
                            ['no' => $settlementNo],
                            [
                                'clinic_id' => $clinicId,
                                'patient_id' => $patientId,
                                'total' => 37,
                                'discount' => 0,
                                'actual_pay' => 37,
                                'pay_type' => $index % 2 ? '微信' : '现金',
                                'insurance_pay' => 0,
                                'personal_pay' => 37,
                                'pay_time' => $visitDay->copy()->setTime(10, 30),
                                'status' => 1,
                                'operator_id' => $staffIds['reception'],
                                'created_at' => $visitDay,
                                'updated_at' => $now,
                            ]
                        );
                        if ($index < 8) {
                            DB::table('patient_nursing_records')->updateOrInsert(
                                ['clinic_id' => $clinicId, 'visit_id' => $visitId, 'type' => '生命体征测量'],
                                [
                                    'patient_id' => $patientId,
                                    'nurse_id' => $staffIds['nurse'],
                                    'content' => '演示记录：体温及血压已测量，数据仅供流程展示。',
                                    'nursing_time' => $visitDay->copy()->setTime(9, 40),
                                    'created_at' => $visitDay,
                                    'updated_at' => $now,
                                ]
                            );
                        }
                    }
                }

                if ($index >= 26) {
                    $appointment = $now->copy()->addDays($index - 25)->setTime(10, 0);
                    DB::table('appointment_records')->updateOrInsert(
                        ['clinic_id' => $clinicId, 'patient_id' => $patientId, 'doctor_id' => $staffIds['doctor']],
                        [
                            'dept_id' => $departmentId,
                            'appoint_time' => $appointment,
                            'status' => 2,
                            'remind_status' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }

            $drugs = [
                ['布洛芬片', '0.2g×24片', '西药', 38, 12, 6.8, 12.5],
                ['氯雷他定片', '10mg×6片', '西药', 45, 10, 5.5, 11.0],
                ['维生素C片', '100mg×100片', '西药', 75, 15, 4.0, 8.0],
                ['奥美拉唑肠溶胶囊', '20mg×14粒', '西药', 27, 10, 10.0, 19.0],
                ['蒙脱石散', '3g×10袋', '西药', 8, 12, 8.0, 15.0],
                ['医用棉签', '100支/包', '耗材', 60, 20, 2.0, 4.5],
            ];
            foreach ($drugs as $index => [$name, $spec, $type, $stock, $warningStock, $purchasePrice, $sellPrice]) {
                DB::table('drug_infos')->updateOrInsert(
                    ['clinic_id' => $clinicId, 'name' => $name],
                    [
                        'spec' => $spec,
                        'type' => $type,
                        'manufacturer' => '比赛演示供应商',
                        'batch_no' => 'DEMO-B'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                        'expiry_date' => $now->copy()->addMonths(18)->toDateString(),
                        'purchase_price' => $purchasePrice,
                        'sell_price' => $sellPrice,
                        'stock' => $stock,
                        'warning_stock' => $warningStock,
                        'status' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
                $drugId = DB::table('drug_infos')->where('clinic_id', $clinicId)->where('name', $name)->value('id');
                DB::table('drug_batches')->updateOrInsert(
                    ['drug_id' => $drugId, 'batch_no' => 'DEMO-B'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)],
                    [
                        'clinic_id' => $clinicId,
                        'production_date' => $now->copy()->subMonths(4)->toDateString(),
                        'expiry_date' => $now->copy()->addMonths(18)->toDateString(),
                        'quantity' => $stock,
                        'purchase_price' => $purchasePrice,
                        'sell_price' => $sellPrice,
                        'supplier' => '比赛演示供应商',
                        'manufacturer' => '比赛演示供应商',
                        'status' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        });
    }
}
