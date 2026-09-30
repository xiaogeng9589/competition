<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 更新就诊状态设计
 *
 * register_records.status: 1=待就诊, 2=就诊中, 3=已完成, 4=已取消
 * patient_visit_records.status: 1=草稿, 2=已完成
 */
return new class extends Migration
{
    public function up(): void
    {
        // 添加注释说明状态含义（MySQL 支持）
        Schema::table('register_records', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->comment('1=待就诊,2=就诊中,3=已完成,4=已取消')->change();
        });

        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->comment('1=草稿,2=已完成')->change();
        });
    }

    public function down(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->comment('')->change();
        });

        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->comment('')->change();
        });
    }
};
