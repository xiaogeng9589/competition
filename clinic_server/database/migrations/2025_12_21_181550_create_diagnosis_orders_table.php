<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('diagnosis_orders', function (Blueprint $table) {
            $table->id()->comment('诊断单 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->bigInteger('visit_id')->comment('关联就诊 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('开单医生 ID');
            $table->string('code', 50)->nullable()->comment('诊断编码（ICD-10）');
            $table->text('conclusion')->comment('诊断结论');
            $table->text('plan')->nullable()->comment('治疗方案');
            $table->tinyInteger('archive_status')->default(0)->comment('归档状态（归档后不可修改）：0-未归档 / 1-已归档');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('diagnosis_orders');
    }
};