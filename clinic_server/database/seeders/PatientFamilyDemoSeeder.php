<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientFamilyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->whereNull('deleted_at')->value('id');
        if (! $clinicId) {
            return;
        }

        DB::transaction(function () use ($clinicId) {
            $families = [
                '13900000000' => [
                    ['周晓禾', 2, 29, '配偶', '配偶'],
                    ['陈建松', 1, 58, '父亲', '儿子'],
                    ['陈小满', 2, 5, '女儿', '父亲'],
                ],
                '13900001001' => [
                    ['沈知远', 1, 31, '配偶', '配偶'],
                    ['林建和', 1, 57, '父亲', '女儿'],
                    ['沈小禾', 2, 4, '女儿', '母亲'],
                ],
                '13900001002' => [
                    ['许悦宁', 2, 40, '配偶', '配偶'],
                    ['许志成', 1, 69, '父亲', '儿子'],
                    ['许星辰', 1, 12, '儿子', '父亲'],
                ],
            ];

            $index = 0;
            foreach ($families as $ownerPhone => $members) {
                $owner = DB::table('patient_infos')->where('clinic_id', $clinicId)
                    ->where('phone', (string) $ownerPhone)->whereNull('deleted_at')->first();
                foreach ($members as [$name, $gender, $age, $relationship, $reverseRelationship]) {
                    $phone = '13900009'.str_pad((string) ++$index, 3, '0', STR_PAD_LEFT);
                    if (! $owner) {
                        continue;
                    }
                    $query = DB::table('patient_infos')->where('clinic_id', $clinicId)
                        ->where('phone', $phone)->whereNull('deleted_at');
                    $member = $query->first();
                    if (! $member) {
                        $id = DB::table('patient_infos')->insertGetId([
                            'clinic_id' => $clinicId, 'name' => $name, 'phone' => $phone,
                            'gender' => $gender, 'age' => $age, 'address' => '家庭成员演示数据（虚构）',
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $member = DB::table('patient_infos')->where('id', $id)->first();
                    }
                    $this->appendMember((int) $clinicId, (int) $owner->id, $member, $relationship);
                    $this->appendMember((int) $clinicId, (int) $member->id, $owner, $reverseRelationship);
                }
            }
        });
    }

    private function appendMember(int $clinicId, int $patientId, object $member, string $relationship): void
    {
        $query = DB::table('patient_infos')->where('clinic_id', $clinicId)->where('id', $patientId);
        $members = json_decode($query->value('family_members') ?? '[]', true) ?: [];
        if (count($members) >= 20 || in_array((int) $member->id, array_column($members, 'patient_id'))) {
            return;
        }
        $members[] = [
            'patient_id' => (int) $member->id, 'relationship' => $relationship,
            'name' => $member->name, 'phone' => $member->phone,
        ];
        $query->update(['family_members' => json_encode($members, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }
}
