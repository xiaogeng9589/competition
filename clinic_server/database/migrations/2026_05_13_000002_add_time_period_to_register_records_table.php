<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            if (!Schema::hasColumn('register_records', 'time_period')) {
                $table->string('time_period', 10)->default('am')->after('visit_date')->comment('时段：am=上午, pm=下午, night=晚上');
            }
        });

        // 将 visit_date 改为 date 类型
        if (Schema::hasColumn('register_records', 'visit_date')) {
            $table = 'register_records';
            \DB::statement("ALTER TABLE {$table} MODIFY COLUMN visit_date date NOT NULL COMMENT '就诊日期'");
        }
    }

    public function down(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            if (Schema::hasColumn('register_records', 'time_period')) {
                $table->dropColumn('time_period');
            }
        });
    }
};
