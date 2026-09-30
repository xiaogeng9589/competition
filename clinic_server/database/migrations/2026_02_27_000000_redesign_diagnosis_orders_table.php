<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('diagnosis_orders', function (Blueprint $table) {
            // 新增字段
            $table->string('chief_complaint', 500)->nullable()->after('doctor_id')->comment('主诉');
            $table->tinyInteger('diagnosis_type')->default(1)->after('chief_complaint')->comment('诊断类型：1=西医 2=中医 3=中西医结合');
            $table->string('diagnosis_name', 200)->nullable()->after('code')->comment('西医诊断名称');
            $table->text('diagnosis_desc')->nullable()->after('diagnosis_name')->comment('诊断描述/补充说明');
            $table->tinyInteger('severity')->nullable()->after('diagnosis_desc')->comment('严重程度：1=轻度 2=中度 3=重度');
            $table->string('tcm_syndrome', 200)->nullable()->after('severity')->comment('中医证型');
            $table->string('tcm_tongue', 200)->nullable()->after('tcm_syndrome')->comment('舌象');
            $table->string('tcm_pulse', 200)->nullable()->after('tcm_tongue')->comment('脉象');
            $table->string('tcm_treatment_method', 500)->nullable()->after('tcm_pulse')->comment('中医治法');
            $table->text('medical_advice')->nullable()->after('plan')->comment('医嘱');
            $table->date('follow_up_date')->nullable()->after('medical_advice')->comment('随访日期');
        });

        // 数据迁移：将 conclusion 内容复制到 diagnosis_name
        DB::statement('UPDATE diagnosis_orders SET diagnosis_name = LEFT(conclusion, 200) WHERE conclusion IS NOT NULL');

        // 重命名字段
        Schema::table('diagnosis_orders', function (Blueprint $table) {
            $table->renameColumn('code', 'icd_code');
            $table->renameColumn('conclusion', 'treatment_plan');
        });

        // 删除旧的 plan 字段（数据已由 treatment_plan 替代）
        // 先把 plan 数据追加到 treatment_plan
        DB::statement("UPDATE diagnosis_orders SET treatment_plan = CONCAT(IFNULL(treatment_plan, ''), '\n', IFNULL(plan, '')) WHERE plan IS NOT NULL AND plan != ''");

        Schema::table('diagnosis_orders', function (Blueprint $table) {
            $table->dropColumn('plan');
        });
    }

    public function down(): void
    {
        Schema::table('diagnosis_orders', function (Blueprint $table) {
            $table->text('plan')->nullable()->after('conclusion')->comment('治疗方案');
        });

        Schema::table('diagnosis_orders', function (Blueprint $table) {
            $table->renameColumn('icd_code', 'code');
            $table->renameColumn('treatment_plan', 'conclusion');
        });

        Schema::table('diagnosis_orders', function (Blueprint $table) {
            $table->dropColumn([
                'chief_complaint', 'diagnosis_type', 'diagnosis_name',
                'diagnosis_desc', 'severity', 'tcm_syndrome', 'tcm_tongue',
                'tcm_pulse', 'tcm_treatment_method', 'medical_advice', 'follow_up_date'
            ]);
        });
    }
};
