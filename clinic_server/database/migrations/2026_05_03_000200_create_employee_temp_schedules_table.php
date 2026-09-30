<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('employee_temp_schedules')) {
            return;
        }

        Schema::create('employee_temp_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所ID');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade')->comment('员工ID');
            $table->foreignId('dept_id')->nullable()->constrained('clinic_departments')->nullOnDelete()->comment('科室ID');
            $table->date('schedule_date')->comment('排班日期');
            $table->time('am_start')->nullable()->comment('上午开始时间');
            $table->time('am_end')->nullable()->comment('上午结束时间');
            $table->time('pm_start')->nullable()->comment('下午开始时间');
            $table->time('pm_end')->nullable()->comment('下午结束时间');
            $table->tinyInteger('status')->default(1)->comment('状态:1正常出诊,3临时停诊');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'doctor_id', 'schedule_date'], 'uniq_employee_date');
            $table->index(['clinic_id', 'dept_id', 'schedule_date']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('employee_temp_schedules');
    }
};
