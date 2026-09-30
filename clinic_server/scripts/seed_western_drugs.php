<?php
// 1. 给现有药品补充 department_id
// 西药、化学药、抗生素 -> 内科(id=1)
$u1 = App\Models\Medicine::whereIn('type', ['西药', '化学药', '抗生素', '生物制品'])
    ->whereNull('department_id')->update(['department_id' => 1]);
// 中成药、中药饮片 -> 中医科(id=5)
$u2 = App\Models\Medicine::whereIn('type', ['中成药', '中药饮片'])
    ->whereNull('department_id')->update(['department_id' => 5]);
echo "已更新分类: 西药类={$u1}, 中药类={$u2}\n";

// 2. 插入常见西药（化学药、抗生素类）
$drugs = [
    // 感冒/退烧
    ['generic_name' => '布洛芬缓释胶囊', 'type' => '化学药', 'sub_type' => '解热镇痛药', 'dosage_form' => '胶囊', 'manufacturer' => '中美天津史克制药有限公司', 'dosage' => 0.30, 'dosage_unit' => 'g', 'min_pack_qty' => 20, 'min_pack_unit' => '粒', 'pack_unit' => '盒', 'retail_price' => 18.50, 'prescription_type' => '乙类非处方', 'department_id' => 1],
    ['generic_name' => '对乙酰氨基酚片', 'type' => '化学药', 'sub_type' => '解热镇痛药', 'dosage_form' => '片剂', 'manufacturer' => '华北制药股份有限公司', 'dosage' => 0.50, 'dosage_unit' => 'g', 'min_pack_qty' => 24, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 6.80, 'prescription_type' => '乙类非处方', 'department_id' => 1],
    ['generic_name' => '复方氨酚烷胺片', 'type' => '化学药', 'sub_type' => '感冒药', 'dosage_form' => '片剂', 'manufacturer' => '吉林省吴太感康药业有限公司', 'dosage' => null, 'dosage_unit' => '', 'min_pack_qty' => 12, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 12.00, 'prescription_type' => '甲类非处方', 'department_id' => 1],

    // 抗生素
    ['generic_name' => '阿莫西林胶囊', 'type' => '抗生素', 'sub_type' => '青霉素类', 'dosage_form' => '胶囊', 'manufacturer' => '珠海联邦制药股份有限公司', 'dosage' => 0.25, 'dosage_unit' => 'g', 'min_pack_qty' => 24, 'min_pack_unit' => '粒', 'pack_unit' => '盒', 'retail_price' => 8.50, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '头孢克肟分散片', 'type' => '抗生素', 'sub_type' => '头孢类', 'dosage_form' => '片剂', 'manufacturer' => '广州白云山制药股份有限公司', 'dosage' => 0.10, 'dosage_unit' => 'g', 'min_pack_qty' => 8, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 25.00, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '左氧氟沙星片', 'type' => '抗生素', 'sub_type' => '喹诺酮类', 'dosage_form' => '片剂', 'manufacturer' => '第一三共制药(北京)有限公司', 'dosage' => 0.50, 'dosage_unit' => 'g', 'min_pack_qty' => 6, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 32.00, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '阿奇霉素片', 'type' => '抗生素', 'sub_type' => '大环内酯类', 'dosage_form' => '片剂', 'manufacturer' => '辉瑞制药有限公司', 'dosage' => 0.25, 'dosage_unit' => 'g', 'min_pack_qty' => 6, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 28.00, 'prescription_type' => '处方药', 'department_id' => 1],

    // 消化系统
    ['generic_name' => '奥美拉唑肠溶胶囊', 'type' => '化学药', 'sub_type' => '消化系统药', 'dosage_form' => '胶囊', 'manufacturer' => '阿斯利康制药有限公司', 'dosage' => 20.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 14, 'min_pack_unit' => '粒', 'pack_unit' => '盒', 'retail_price' => 35.00, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '蒙脱石散', 'type' => '化学药', 'sub_type' => '止泻药', 'dosage_form' => '散剂', 'manufacturer' => '博福-益普生(天津)制药有限公司', 'dosage' => 3.00, 'dosage_unit' => 'g', 'min_pack_qty' => 10, 'min_pack_unit' => '袋', 'pack_unit' => '盒', 'retail_price' => 22.00, 'prescription_type' => '甲类非处方', 'department_id' => 1],
    ['generic_name' => '多潘立酮片', 'type' => '化学药', 'sub_type' => '消化系统药', 'dosage_form' => '片剂', 'manufacturer' => '西安杨森制药有限公司', 'dosage' => 10.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 30, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 25.00, 'prescription_type' => '甲类非处方', 'department_id' => 1],

    // 心血管
    ['generic_name' => '硝苯地平控释片', 'type' => '化学药', 'sub_type' => '心血管药', 'dosage_form' => '片剂', 'manufacturer' => '拜耳医药保健有限公司', 'dosage' => 30.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 7, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 32.00, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '缬沙坦胶囊', 'type' => '化学药', 'sub_type' => '心血管药', 'dosage_form' => '胶囊', 'manufacturer' => '北京诺华制药有限公司', 'dosage' => 80.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 7, 'min_pack_unit' => '粒', 'pack_unit' => '盒', 'retail_price' => 38.00, 'prescription_type' => '处方药', 'department_id' => 1],
    ['generic_name' => '阿托伐他汀钙片', 'type' => '化学药', 'sub_type' => '心血管药', 'dosage_form' => '片剂', 'manufacturer' => '辉瑞制药有限公司', 'dosage' => 20.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 7, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 45.00, 'prescription_type' => '处方药', 'department_id' => 1],

    // 呼吸系统
    ['generic_name' => '氨溴索口服液', 'type' => '化学药', 'sub_type' => '呼吸系统药', 'dosage_form' => '口服液', 'manufacturer' => '勃林格殷格翰药业有限公司', 'dosage' => 15.00, 'dosage_unit' => 'mg/5ml', 'min_pack_qty' => 100, 'min_pack_unit' => 'ml', 'pack_unit' => '瓶', 'retail_price' => 28.00, 'prescription_type' => '甲类非处方', 'department_id' => 1],
    ['generic_name' => '孟鲁司特钠咀嚼片', 'type' => '化学药', 'sub_type' => '呼吸系统药', 'dosage_form' => '片剂', 'manufacturer' => '杭州默沙东制药有限公司', 'dosage' => 5.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 5, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 42.00, 'prescription_type' => '处方药', 'department_id' => 1],

    // 维生素/矿物质
    ['generic_name' => '维生素C片', 'type' => '化学药', 'sub_type' => '维生素', 'dosage_form' => '片剂', 'manufacturer' => '东北制药集团沈阳第一制药有限公司', 'dosage' => 100.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 100, 'min_pack_unit' => '片', 'pack_unit' => '瓶', 'retail_price' => 5.00, 'prescription_type' => '乙类非处方', 'department_id' => 1],
    ['generic_name' => '碳酸钙D3片', 'type' => '化学药', 'sub_type' => '矿物质', 'dosage_form' => '片剂', 'manufacturer' => '惠氏制药有限公司', 'dosage' => 600.00, 'dosage_unit' => 'mg', 'min_pack_qty' => 30, 'min_pack_unit' => '片', 'pack_unit' => '盒', 'retail_price' => 38.00, 'prescription_type' => '乙类非处方', 'department_id' => 1],

    // 外用
    ['generic_name' => '红霉素眼膏', 'type' => '抗生素', 'sub_type' => '外用药', 'dosage_form' => '软膏', 'manufacturer' => '马应龙药业集团股份有限公司', 'dosage' => 0.50, 'dosage_unit' => '%', 'min_pack_qty' => 2, 'min_pack_unit' => 'g', 'pack_unit' => '支', 'retail_price' => 3.50, 'prescription_type' => '甲类非处方', 'department_id' => 1],
    ['generic_name' => '氧氟沙星滴眼液', 'type' => '抗生素', 'sub_type' => '外用药', 'dosage_form' => '滴眼液', 'manufacturer' => '参天制药(中国)有限公司', 'dosage' => 0.30, 'dosage_unit' => '%', 'min_pack_qty' => 5, 'min_pack_unit' => 'ml', 'pack_unit' => '支', 'retail_price' => 15.00, 'prescription_type' => '处方药', 'department_id' => 1],
];

$count = 0;
$now = now();
foreach ($drugs as $d) {
    // 检查是否已存在
    $exists = App\Models\Medicine::where('generic_name', $d['generic_name'])->exists();
    if (!$exists) {
        $seq = str_pad($count + 1, 6, '0', STR_PAD_LEFT);
        App\Models\Medicine::create(array_merge($d, [
            'approval_number' => 'H20260' . $seq,
            'status' => 1,
            'pricing_mode' => '固定售价',
            'trace_code_flag' => 0,
            'medical_insurance_settlement' => '优先统筹',
            'storage_condition' => '常温',
        ]));
        $count++;
    }
}
echo "新增西药: {$count} 条\n";
echo "完成!\n";
