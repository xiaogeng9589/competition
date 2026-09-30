<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('register_records', function (Blueprint $table) {
            $table->id()->comment('挂号 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('dept_id')->constrained('clinic_departments')->comment('挂号科室 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('挂号医生 ID');
            $table->string('type', 20)->comment('挂号类型：普通 / 专家 / 急诊');
            $table->decimal('fee', 10, 2)->default(0.00)->comment('挂号费');
            $table->dateTime('register_time')->useCurrent()->comment('挂号时间');
            $table->date('visit_date')->comment('就诊日期');
            $table->string('queue_no', 20)->comment('排队号（如 "001"）');
            $table->tinyInteger('status')->default(1)->comment('挂号状态：1-未就诊 / 2-已就诊 / 3-已取消');
            $table->string('cancel_reason', 200)->nullable()->comment('取消原因（仅已取消时填写）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_records');
    }
};
