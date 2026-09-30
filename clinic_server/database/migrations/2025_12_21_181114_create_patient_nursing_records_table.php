<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_nursing_records', function (Blueprint $table) {
            $table->id()->comment('护理记录 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->bigInteger('visit_id')->nullable()->comment('关联就诊 ID');
            $table->foreignId('nurse_id')->constrained('users')->comment('操作护士 ID');
            $table->string('type', 50)->comment('护理类型（如 "测血压" "输液"）');
            $table->text('content')->comment('护理内容（如 "血压：120/80mmHg"）');
            $table->dateTime('nursing_time')->comment('护理时间');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_nursing_records');
    }
};
