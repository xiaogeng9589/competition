<?php

use App\Services\AiDiagnosisService;
use App\Services\AiPrescriptionFieldService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Schema::create('medicines', function (Blueprint $t) {
        $t->id();
        $t->string('type')->nullable();
        $t->string('dosage_form')->nullable();
        $t->string('dosage')->nullable();
        $t->string('dosage_unit')->nullable();
        $t->softDeletes();
    });
    Schema::create('drug_categories', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->string('name');
        $t->softDeletes();
    });
    Schema::create('drug_infos', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->integer('status');
        $t->string('name');
        $t->string('type')->nullable();
        $t->integer('medicine_id')->nullable();
        $t->integer('category_id')->nullable();
        $t->string('spec')->nullable();
        $t->string('unit');
        $t->decimal('stock');
        $t->decimal('sell_price');
        $t->string('min_pack_unit')->nullable();
        $t->softDeletes();
    });
    Schema::create('clinic_service_items', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->boolean('enabled');
        $t->string('name');
        $t->string('type');
        $t->string('category');
        $t->decimal('price');
        $t->softDeletes();
    });
    Schema::create('prescription_drug_items', function (Blueprint $t) {
        $t->id();
        foreach (AiPrescriptionFieldService::FIELDS as $field) {
            $t->string($field)->nullable();
        } $t->string('internal_only')->nullable();
    });
    DB::table('drug_categories')->insert([['id' => 1, 'clinic_id' => 1, 'name' => '西药'], ['id' => 2, 'clinic_id' => 1, 'name' => '中药饮片']]);
    DB::table('medicines')->insert([['id' => 1, 'type' => '化学药', 'dosage_form' => '片剂', 'dosage_unit' => '片'], ['id' => 2, 'type' => '中成药', 'dosage_form' => '丸剂', 'dosage_unit' => '丸'], ['id' => 3, 'type' => '化学药', 'dosage_form' => '注射剂', 'dosage_unit' => 'ml']]);
    foreach ([[1, 1, '示例片', '盒', 1, 1], [2, 1, '示例丸', '盒', 2, 1], [3, 1, '示例草药', 'g', null, 2], [4, 1, '示例注射液', '瓶', 3, 1], [5, 1, '示例贴', '盒', null, 1], [6, 2, '其他诊所片', '盒', 1, 1], [7, 1, '零库存片', '盒', 1, 1]] as [$id,$clinic,$name,$unit,$medicine,$category]) {
        DB::table('drug_infos')->insert(['id' => $id, 'clinic_id' => $clinic, 'name' => $name, 'unit' => $unit, 'medicine_id' => $medicine, 'category_id' => $category, 'status' => 1, 'stock' => $id === 7 ? 0 : 100, 'sell_price' => 5, 'spec' => '示例规格', 'min_pack_unit' => $id === 5 ? '贴' : '片']);
    }
    foreach ([[1, 1, 1, '示例项目'], [2, 2, 1, '其他诊所项目'], [3, 1, 0, '停用项目']] as [$id,$clinic,$enabled,$name]) {
        DB::table('clinic_service_items')->insert(['id' => $id, 'clinic_id' => $clinic, 'enabled' => $enabled, 'name' => $name, 'type' => '护理费', 'category' => '治疗理疗', 'price' => 20]);
    }
});

function fieldDrug(int $id, string $name, string $kind = 'western', string $usage = '口服', string $unit = '盒'): array
{
    return ['drug_id' => $id, 'drug_name' => $name, 'prescription_kind' => $kind, 'usage' => $usage, 'dosage' => 0.5, 'dosage_unit' => '片', 'frequency' => '每日一次', 'course' => 2, 'quantity' => 1, 'unit' => $unit, 'group_no' => 0, 'remark' => '需医生核对', 'drop_rate' => null, 'skin_test' => null];
}

function fieldProject(int $id = 1, string $name = '示例项目'): array
{
    return ['service_item_id' => $id, 'service_name' => $name, 'quantity' => 2, 'frequency' => '每日一次', 'days' => 2, 'remark' => '待核对'];
}

test('generation reads the actual database columns and only the current clinic drug and project catalog', function () {
    $context = app(AiPrescriptionFieldService::class)->context(1);
    expect($context['database_fields'])->toBe(AiPrescriptionFieldService::FIELDS)->not->toContain('internal_only');
    expect(array_column($context['catalog'], 'drug_id'))->not->toContain(6);
    expect(array_column($context['services'], 'id'))->toBe([1]);
    DB::table('drug_infos')->where('id', 1)->update(['min_pack_unit' => null, 'spec' => '0.2g×24片']);
    $withSpec = app(AiPrescriptionFieldService::class)->context(1);
    $units = collect($withSpec['catalog'])->firstWhere('drug_id', 1)['allowed_dosage_units'];
    expect($units)->toContain('片')->toContain('g')->not->toContain('盒');
    $medical = app(AiDiagnosisService::class)->buildMedicalContext(['medical_record' => ['chief_complaint' => '界面测试'], 'patient_age' => 30, 'patient_gender' => 1], 1);
    $method = new ReflectionMethod(AiDiagnosisService::class, 'buildChatCompletionRequestBody');
    $body = $method->invoke(app(AiDiagnosisService::class), $medical, ['mode' => 'western', 'response_style' => 'structured'], true);
    expect($body['messages'][0]['content'])->toContain('database_fields')->toContain('prescription_drug_items')->toContain('示例贴')->toContain('示例项目')->not->toContain('其他诊所片');
});

test('all prescription kinds and project fields resolve without guessed defaults and use current database prices', function () {
    $herb = [...fieldDrug(3, '示例草药', 'herbal', '煎服', 'g'), 'dosage_unit' => 'g', 'quantity' => 1];
    $infusion = [...fieldDrug(4, '示例注射液', 'infusion', '静脉滴注', '瓶'), 'dosage_unit' => 'ml', 'group_no' => 1];
    $input = ['items' => [fieldDrug(1, '示例片'), fieldDrug(2, '示例丸'), $herb, $infusion, [...fieldDrug(5, '示例贴', 'external', '外用'), 'dosage_unit' => '贴']], 'services' => [fieldProject()]];
    $result = app(AiPrescriptionFieldService::class)->resolve($input, 1);
    expect($result['items'])->toHaveCount(5);
    expect($result['herbal_regimen']['volume'])->toBeNull();
    expect($result['herbal_regimen']['dailyDoses'])->toBeNull();
    $input['herbal_regimen'] = ['doses' => 2, 'dailyDoses' => 2, 'volume' => 100];
    $withRegimen = app(AiPrescriptionFieldService::class)->resolve($input, 1);
    expect($withRegimen['herbal_regimen']['volume'])->toBe(100);
    expect($withRegimen['herbal_regimen']['dailyDoses'])->toBe(2);
    expect($result['items'][3]['drop_rate'])->toBeNull();
    expect($result['items'][4]['usage'])->toBe('外用');
    expect($result['services'][0]['price'])->toBe('20.00');
    expect($result['services'][0]['frequency'])->toBe('每日一次');
    DB::table('drug_infos')->where('id', 1)->update(['stock' => 0, 'sell_price' => 8]);
    $fresh = app(AiPrescriptionFieldService::class)->resolve(['items' => [fieldDrug(1, '示例片')], 'services' => []], 1);
    expect($fresh['items'][0]['stock_issue'])->toBe('无库存');
    expect($fresh['items'][0]['price'])->toBe(8.0);
});

test('invalid ids routes package doses incomplete fields and forged skin test results are rejected', function () {
    $invalid = [[...fieldDrug(5, '示例贴', 'external', '外用'), 'dosage_unit' => 'g'], fieldDrug(6, '其他诊所片'), fieldDrug(99, '不存在药品'), fieldDrug(5, '示例贴', 'external', '口服'), [...fieldDrug(1, '示例片'), 'dosage_unit' => '盒'], [...fieldDrug(1, '示例片'), 'dosage' => null], [...fieldDrug(1, '示例片'), 'skin_test' => '阴性'], [...fieldDrug(1, '示例片'), 'price' => 0]];
    foreach ($invalid as $row) {
        expect(fn () => app(AiPrescriptionFieldService::class)->resolve(['items' => [$row], 'services' => []], 1))->toThrow(ValidationException::class);
    }
    foreach ([fieldProject(2, '其他诊所项目'), fieldProject(3, '停用项目')] as $row) {
        expect(fn () => app(AiPrescriptionFieldService::class)->resolve(['items' => [], 'services' => [$row]], 1))->toThrow(ValidationException::class);
    }
});
