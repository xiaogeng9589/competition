<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('patient_visit_records', function (Blueprint $table) {
            $table->id()->comment('就诊记录 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->bigInteger('register_id')->nullable()->comment('关联挂号 ID');
            $table->foreignId('dept_id')->constrained('clinic_departments')->comment('就诊科室 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('接诊医生 ID');
            $table->dateTime('visit_time')->comment('就诊时间');
            $table->string('complaint', 500)->comment('主诉（患者描述症状）');
            $table->text('present_illness')->nullable()->comment('现病史');
            $table->text('diagnosis')->nullable()->comment('诊断结论（医生填写）');
            $table->text('suggestion')->nullable()->comment('治疗建议');
            $table->tinyInteger('status')->default(1)->comment('就诊状态：1-就诊中 / 2-已完成 / 3-已取消');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('patient_visit_records');
    }
};