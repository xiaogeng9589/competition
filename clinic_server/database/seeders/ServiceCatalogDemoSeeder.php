<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicServiceItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceCatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['初诊诊查', '诊查费', '诊疗费', 30, 20],
            ['复诊诊查', '诊查费', '诊疗费', 20, 10],
            ['中医体质评估', '诊查费', '诊疗费', 40, 38],
            ['血常规', '检验', '检查费', 15, 25],
            ['尿常规', '检验', '检查费', 15, 18],
            ['血糖检测', '检验', '检查费', 10, 12],
            ['心电图', '检查', '检查费', 20, 45],
            ['血压监测', '检查', '检查费', 10, 8],
            ['针灸治疗', '治疗理疗', '护理费', 40, 80],
            ['艾灸治疗', '治疗理疗', '护理费', 40, 68],
            ['推拿调理', '治疗理疗', '护理费', 45, 98],
            ['拔罐治疗', '治疗理疗', '护理费', 30, 48],
            ['穴位敷贴', '其他', '护理费', 20, 35],
            ['健康指导', '其他', '诊疗费', 20, 25],
        ];

        $packages = [
            ['基础健康检查', 88, [['初诊诊查', 1], ['血常规', 1], ['尿常规', 1], ['血压监测', 1]]],
            ['中医体质调理', 198, [['中医体质评估', 1], ['艾灸治疗', 2], ['健康指导', 1]]],
            ['颈肩舒缓', 258, [['推拿调理', 2], ['拔罐治疗', 1], ['健康指导', 1]]],
            ['针灸疗程', 360, [['针灸治疗', 5]]],
            ['暖宫艾灸', 288, [['艾灸治疗', 5]]],
            ['常规复查', 62, [['复诊诊查', 1], ['血糖检测', 1], ['心电图', 1]]],
            ['腰背调理', 228, [['推拿调理', 2], ['穴位敷贴', 1]]],
            ['睡眠调养', 188, [['中医体质评估', 1], ['针灸治疗', 2]]],
            ['女性健康调理', 218, [['中医体质评估', 1], ['艾灸治疗', 2], ['穴位敷贴', 1]]],
            ['家庭健康筛查', 158, [['初诊诊查', 2], ['血压监测', 2], ['血糖检测', 2]]],
            ['经络放松', 178, [['推拿调理', 1], ['针灸治疗', 1], ['拔罐治疗', 1]]],
            ['日常养护', 128, [['复诊诊查', 1], ['艾灸治疗', 1], ['健康指导', 1]]],
        ];

        foreach (DB::table('clinic_infos')->whereNull('deleted_at')->pluck('id') as $clinicId) {
            $byName = [];
            foreach ($services as [$name, $category, $type, $duration, $price]) {
                $byName[$name] = ClinicServiceItem::firstOrCreate(
                    ['clinic_id' => $clinicId, 'name' => $name],
                    ['category' => $category, 'type' => $type, 'duration_minutes' => $duration, 'price' => $price, 'enabled' => true]
                );
            }

            foreach ($packages as [$name, $price, $parts]) {
                ClinicServiceItem::firstOrCreate(
                    ['clinic_id' => $clinicId, 'name' => $name],
                    [
                        'category' => '套餐',
                        'type' => '诊疗费',
                        'duration_minutes' => 30,
                        'price' => $price,
                        'enabled' => true,
                        'package_items' => array_map(fn ($part) => [
                            'service_item_id' => $byName[$part[0]]->id,
                            'name' => $part[0],
                            'quantity' => $part[1],
                        ], $parts),
                    ]
                );
            }
        }
    }
}
