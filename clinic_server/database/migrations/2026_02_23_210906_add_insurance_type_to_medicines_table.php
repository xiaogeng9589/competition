<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('insurance_type', 20)->nullable()->after('medical_insurance_code')
                ->comment('医保类别：甲类/乙类/丙类');
            $table->string('insurance_category', 50)->nullable()->after('insurance_type')
                ->comment('医保目录分类：西药/中成药/中药饮片/协议期谈判药品');
            $table->string('insurance_remark', 500)->nullable()->after('medical_insurance_settlement')
                ->comment('医保备注/限定支付范围');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['insurance_type', 'insurance_category', 'insurance_remark']);
        });
    }
};
