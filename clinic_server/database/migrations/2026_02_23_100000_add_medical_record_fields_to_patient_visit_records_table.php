<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            // 西医病历字段
            $table->text('past_history')->nullable()->after('present_illness')->comment('既往史');
            $table->text('allergy_history')->nullable()->after('past_history')->comment('过敏史');
            $table->text('family_history')->nullable()->after('allergy_history')->comment('家族史');
            $table->text('personal_history')->nullable()->after('family_history')->comment('个人史');

            // 中医四诊字段
            $table->text('look_diagnosis')->nullable()->after('personal_history')->comment('望诊');
            $table->text('listen_diagnosis')->nullable()->after('look_diagnosis')->comment('闻诊');
            $table->text('ask_diagnosis')->nullable()->after('listen_diagnosis')->comment('问诊');
            $table->text('pulse_diagnosis')->nullable()->after('ask_diagnosis')->comment('切诊');
            $table->text('syndrome')->nullable()->after('pulse_diagnosis')->comment('辨证');
            $table->text('treatment')->nullable()->after('syndrome')->comment('治法');

            // 体格检查
            $table->decimal('pe_temperature', 4, 1)->nullable()->after('treatment')->comment('体温(℃)');
            $table->integer('pe_systolic_bp')->nullable()->after('pe_temperature')->comment('收缩压(mmHg)');
            $table->integer('pe_diastolic_bp')->nullable()->after('pe_systolic_bp')->comment('舒张压(mmHg)');
            $table->integer('pe_heart_rate')->nullable()->after('pe_diastolic_bp')->comment('心率(次/分)');
            $table->integer('pe_respiratory_rate')->nullable()->after('pe_heart_rate')->comment('呼吸频率(次/分)');
            $table->integer('pe_height')->nullable()->after('pe_respiratory_rate')->comment('身高(cm)');
            $table->integer('pe_weight')->nullable()->after('pe_height')->comment('体重(kg)');

            // 鉴别诊断
            $table->text('differential_diagnosis')->nullable()->after('diagnosis')->comment('鉴别诊断');

            // 医嘱建议
            $table->text('advice_medication')->nullable()->after('suggestion')->comment('用药指导');
            $table->text('advice_lifestyle')->nullable()->after('advice_medication')->comment('生活建议');
            $table->date('advice_follow_up_date')->nullable()->after('advice_lifestyle')->comment('复诊日期');
            $table->text('advice_precautions')->nullable()->after('advice_follow_up_date')->comment('注意事项');

            // 病历格式
            $table->string('template_type', 20)->default('western')->after('advice_precautions')->comment('病历格式: western/chinese');
        });
    }

    public function down(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->dropColumn([
                'past_history',
                'allergy_history',
                'family_history',
                'personal_history',
                'look_diagnosis',
                'listen_diagnosis',
                'ask_diagnosis',
                'pulse_diagnosis',
                'syndrome',
                'treatment',
                'pe_temperature',
                'pe_systolic_bp',
                'pe_diastolic_bp',
                'pe_heart_rate',
                'pe_respiratory_rate',
                'pe_height',
                'pe_weight',
                'differential_diagnosis',
                'advice_medication',
                'advice_lifestyle',
                'advice_follow_up_date',
                'advice_precautions',
                'template_type',
            ]);
        });
    }
};
