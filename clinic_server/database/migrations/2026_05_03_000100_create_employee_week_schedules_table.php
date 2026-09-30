<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('employee_week_schedules')) {
            return;
        }

        Schema::create('employee_week_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所ID');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade')->comment('员工ID');
            $table->foreignId('dept_id')->nullable()->constrained('clinic_departments')->nullOnDelete()->comment('科室ID');
            $table->tinyInteger('weekday')->comment('星期(1-7, 周一到周日)');
            $table->time('am_start')->nullable()->comment('上午开始时间');
            $table->time('am_end')->nullable()->comment('上午结束时间');
            $table->time('pm_start')->nullable()->comment('下午开始时间');
            $table->time('pm_end')->nullable()->comment('下午结束时间');
            $table->tinyInteger('status')->default(1)->comment('状态:1正常出诊,2休息停诊');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();

            $table->unique(['clinic_id', 'doctor_id', 'weekday'], 'uniq_employee_weekday');
            $table->index(['clinic_id', 'dept_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('employee_week_schedules');
    }
};
