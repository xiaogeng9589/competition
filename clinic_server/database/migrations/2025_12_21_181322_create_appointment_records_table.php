<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('appointment_records', function (Blueprint $table) {
            $table->id()->comment('预约 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('dept_id')->constrained('clinic_departments')->comment('预约科室 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('预约医生 ID');
            $table->dateTime('appoint_time')->comment('预约就诊时间');
            $table->tinyInteger('status')->default(1)->comment('预约状态：1-待确认 / 2-已确认 / 3-已取消 / 4-已履约');
            $table->tinyInteger('remind_status')->default(0)->comment('提醒状态：0-未提醒 / 1-已提醒');
            $table->string('cancel_reason', 200)->nullable()->comment('取消原因');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('appointment_records');
    }
};
