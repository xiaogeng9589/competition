<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_diagnosis_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('patient_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('ai_diagnosis_logs')->whereNull('patient_id')->exists()) {
            throw new RuntimeException('存在未关联患者的分析日志，无法恢复 patient_id 非空约束。');
        }
        Schema::table('ai_diagnosis_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('patient_id')->nullable(false)->change();
        });
    }
};
