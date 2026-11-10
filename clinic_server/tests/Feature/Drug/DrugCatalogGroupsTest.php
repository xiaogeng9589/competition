<?php

use App\Filters\GetDrugListFilter;
use App\Models\Drug\DrugInfo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('flat catalog groups distinguish proprietary medicine from western drugs and preserve clinic boundaries', function () {
    Schema::create('medicines', function (Blueprint $table) {
        $table->id();
        $table->string('type')->nullable();
        $table->string('dosage_form')->nullable();
        $table->softDeletes();
    });
    Schema::create('drug_categories', function (Blueprint $table) {
        $table->id();
        $table->integer('clinic_id');
        $table->string('name');
        $table->softDeletes();
    });
    Schema::create('drug_infos', function (Blueprint $table) {
        $table->id();
        $table->integer('clinic_id');
        $table->integer('status');
        $table->string('name');
        $table->string('type')->nullable();
        $table->integer('medicine_id')->nullable();
        $table->integer('category_id')->nullable();
        $table->softDeletes();
    });
    DB::table('drug_categories')->insert([['id' => 1, 'clinic_id' => 1, 'name' => '西药'], ['id' => 2, 'clinic_id' => 1, 'name' => '中药饮片']]);
    DB::table('medicines')->insert([['id' => 1, 'type' => '化学药', 'dosage_form' => '片剂'], ['id' => 2, 'type' => '中成药', 'dosage_form' => '丸剂'], ['id' => 3, 'type' => '化学药', 'dosage_form' => '注射剂']]);
    foreach ([[1, 1, 1, '测试片', '西药', 1, 1], [2, 1, 1, '测试丸', '西药', 2, 1], [3, 1, 1, '测试草药', '中药', null, 2], [4, 1, 1, '测试注射液', '西药', 3, 1], [5, 1, 1, '测试膏', '西药', null, 1], [6, 2, 1, '其他诊所片', '西药', 1, 1], [7, 1, 0, '停用片', '西药', 1, 1], [8, 1, 1, '未关联档案丸', '中成药', null, 1], [9, 1, 1, '未标类型片', null, null, 1]] as [$id,$clinic,$status,$name,$type,$medicine,$category]) {
        DB::table('drug_infos')->insert(['id' => $id, 'clinic_id' => $clinic, 'status' => $status, 'name' => $name, 'type' => $type, 'medicine_id' => $medicine, 'category_id' => $category]);
    }
    foreach (['western' => [1, 9], 'proprietary' => [2, 8], 'herbal' => [3], 'infusion' => [4], 'external' => [5]] as $group => $expected) {
        $query = DrugInfo::query()->where('clinic_id', 1)->where('status', 1);
        expect((new GetDrugListFilter($query, ['catalog_group' => $group]))->apply()->pluck('id')->all())->toEqualCanonicalizing($expected);
    }
});
