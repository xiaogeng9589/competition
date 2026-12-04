<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\ClinicServiceItem;
use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\ExecutionRecord;
use App\Models\Patient\PatientInfo;
use App\Models\System\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExecutionTodayDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = (int) (ClinicInfo::query()->value('id') ?? 1);
        $patients = PatientInfo::query()->where('clinic_id', $clinicId)->orderBy('id')->get();
        if ($patients->count() < 4) {
            return;
        }

        $doctor = User::query()->where('clinic_id', $clinicId)->where('username', 'doctor')->first()
            ?? User::query()->where('clinic_id', $clinicId)->first();
        $nurse = User::query()->where('clinic_id', $clinicId)->where('username', 'nurse')->first()
            ?? $doctor;

        $serviceByName = ClinicServiceItem::query()
            ->where('clinic_id', $clinicId)
            ->get()
            ->keyBy('name');

        $pickService = function (string $name, float $fallbackPrice) use ($serviceByName): array {
            $svc = $serviceByName->get($name) ?? $serviceByName->first();

            return [
                'service_item_id' => $svc?->id ?? 1,
                'name' => $svc ? $name : '常规诊疗',
                'price' => $svc ? (float) $svc->price : $fallbackPrice,
            ];
        };

        $today = today();
        $p1 = $patients->get(1) ?? $patients->first();
        $p2 = $patients->get(2) ?? $patients->first();
        $p3 = $patients->get(3) ?? $patients->first();
        $p4 = $patients->get(4) ?? $patients->last();

        $specs = [
            [
                'no' => 'EX-TODAY-001',
                'patient_id' => $p1->id,
                'diagnosis' => '急性支气管炎，咳嗽伴少量白痰，予雾化吸入及穴位敷贴对症支持治疗',
                'source' => '门诊',
                'created_at' => $today->copy()->setTime(9, 15),
                'completed_at' => null,
                'items' => [
                    array_merge($pickService('雾化治疗', 25), [
                        'total_times' => 3,
                        'executed_times' => 2,
                        'frequency' => '1日1次',
                        'days' => 3,
                        'remark' => '布地奈德雾化吸入 15 分钟，治疗后清水漱口',
                    ]),
                    array_merge($pickService('穴位敷贴', 35), [
                        'total_times' => 2,
                        'executed_times' => 1,
                        'frequency' => '隔日1次',
                        'days' => 4,
                        'remark' => '贴敷大椎、肺俞穴，保留 2–4 小时',
                    ]),
                    array_merge($pickService('血常规', 25), [
                        'total_times' => 1,
                        'executed_times' => 0,
                        'frequency' => '1日1次',
                        'days' => 1,
                        'remark' => '复查白细胞及中性粒细胞比例',
                    ]),
                ],
                'records' => [
                    [
                        'time' => $today->copy()->setTime(9, 42),
                        'remark' => '首次雾化及穴位敷贴顺利完成，患者无憋闷不适，嘱多饮温水。',
                        'snaps' => [[0, 1], [1, 1]],
                    ],
                    [
                        'time' => $today->copy()->setTime(14, 20),
                        'remark' => '第 2 次雾化吸入配合良好，咳嗽频次较上午明显减轻。',
                        'snaps' => [[0, 2]],
                    ],
                ],
            ],
            [
                'no' => 'EX-TODAY-002',
                'patient_id' => $p2->id,
                'diagnosis' => '颈型颈椎病，项背酸痛伴活动受限',
                'source' => '门诊',
                'created_at' => $today->copy()->setTime(10, 30),
                'completed_at' => null,
                'items' => [
                    array_merge($pickService('针灸治疗', 80), [
                        'total_times' => 3,
                        'executed_times' => 0,
                        'frequency' => '隔日1次',
                        'days' => 6,
                        'remark' => '颈夹脊、风池、肩井穴，留针 20 分钟',
                    ]),
                    array_merge($pickService('艾灸治疗', 68), [
                        'total_times' => 2,
                        'executed_times' => 0,
                        'frequency' => '1日1次',
                        'days' => 2,
                        'remark' => '温灸大椎穴 15 分钟，注意控制温度防烫伤',
                    ]),
                ],
                'records' => [],
            ],
            [
                'no' => 'EX-TODAY-003',
                'patient_id' => $p3->id,
                'diagnosis' => '右前臂浅表擦伤清创换药，伴轻度血压波动',
                'source' => '门诊',
                'created_at' => $today->copy()->setTime(11, 10),
                'completed_at' => null,
                'items' => [
                    array_merge($pickService('换药护理', 15), [
                        'total_times' => 2,
                        'executed_times' => 1,
                        'frequency' => '隔日1次',
                        'days' => 4,
                        'remark' => '生理盐水冲洗后碘伏消毒，无菌敷料包扎',
                    ]),
                    array_merge($pickService('血压监测', 8), [
                        'total_times' => 2,
                        'executed_times' => 1,
                        'frequency' => '1日1次',
                        'days' => 2,
                        'remark' => '静坐休息 5 分钟后复测右上肢血压',
                    ]),
                ],
                'records' => [
                    [
                        'time' => $today->copy()->setTime(11, 35),
                        'remark' => '创面清洁无渗血，复测血压 124/78 mmHg，状态平稳。',
                        'snaps' => [[0, 1], [1, 1]],
                    ],
                ],
            ],
            [
                'no' => 'EX-TODAY-004',
                'patient_id' => $p4->id,
                'diagnosis' => '慢性腰肌劳损，常规心血管筛查',
                'source' => '门诊',
                'created_at' => $today->copy()->setTime(8, 50),
                'completed_at' => $today->copy()->setTime(10, 15),
                'items' => [
                    array_merge($pickService('推拿调理', 98), [
                        'total_times' => 1,
                        'executed_times' => 1,
                        'frequency' => '1日1次',
                        'days' => 1,
                        'remark' => '腰背部舒筋放松推拿 25 分钟',
                    ]),
                    array_merge($pickService('拔罐治疗', 48), [
                        'total_times' => 1,
                        'executed_times' => 1,
                        'frequency' => '1日1次',
                        'days' => 1,
                        'remark' => '膀胱经走罐并留罐 8 分钟',
                    ]),
                    array_merge($pickService('心电图', 45), [
                        'total_times' => 1,
                        'executed_times' => 1,
                        'frequency' => '1日1次',
                        'days' => 1,
                        'remark' => '静息十二导联心电图检查',
                    ]),
                ],
                'records' => [
                    [
                        'time' => $today->copy()->setTime(9, 25),
                        'remark' => '十二导联心电图窦性心律，未见明显 ST-T 异常。',
                        'snaps' => [[2, 1]],
                    ],
                    [
                        'time' => $today->copy()->setTime(10, 15),
                        'remark' => '推拿及拔罐治疗全部完成，嘱 4 小时内避免冷水洗浴。',
                        'snaps' => [[0, 1], [1, 1]],
                    ],
                ],
            ],
        ];

        foreach ($specs as $spec) {
            $existing = ExecutionOrder::query()
                ->where('clinic_id', $clinicId)
                ->where('no', $spec['no'])
                ->first();
            if ($existing) {
                $existing->items()->delete();
                $existing->records()->delete();
                $existing->delete();
            }

            $order = new ExecutionOrder([
                'clinic_id' => $clinicId,
                'patient_id' => $spec['patient_id'],
                'no' => $spec['no'],
                'diagnosis' => $spec['diagnosis'],
                'source' => $spec['source'],
                'creator_id' => $doctor?->id ?? 1,
                'creator_name' => $doctor?->real_name ?: ($doctor?->username ?? '林医生'),
                'creator_username' => $doctor?->username ?? 'doctor',
                'creator_role_name' => '执业医生',
                'completed_at' => $spec['completed_at'],
            ]);
            $order->created_at = $spec['created_at'];
            $order->updated_at = $spec['completed_at'] ?: $spec['created_at'];
            $order->save();

            $createdItems = [];
            foreach ($spec['items'] as $it) {
                $createdItems[] = $order->items()->create($it);
            }

            foreach ($spec['records'] as $rec) {
                $snaps = [];
                foreach ($rec['snaps'] as [$idx, $seq]) {
                    $m = $createdItems[$idx];
                    $snaps[] = [
                        'id' => $m->id,
                        'name' => $m->name,
                        'sequence' => $seq,
                        'total_times' => $m->total_times,
                    ];
                }
                $record = new ExecutionRecord([
                    'clinic_id' => $clinicId,
                    'order_id' => $order->id,
                    'request_key' => (string) Str::uuid(),
                    'items' => $snaps,
                    'operator_id' => $nurse?->id ?? 1,
                    'operator_name' => $nurse?->real_name ?: ($nurse?->username ?? '周护士'),
                    'operator_username' => $nurse?->username ?? 'nurse',
                    'operator_role_name' => '护士',
                    'remark' => $rec['remark'],
                ]);
                $record->created_at = $rec['time'];
                $record->updated_at = $rec['time'];
                $record->save();
            }
        }
    }
}
