<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('examination_results', function (Blueprint $table) {
            $table->id()->comment('检查结果 ID');
            $table->foreignId('exam_id')->constrained('examination_orders')->onDelete('cascade')->comment('关联检查单 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('executor_id')->constrained('users')->comment('执行人员 ID（护士 / 医生）');
            $table->text('content')->comment('检查结果内容');
            $table->string('report_url', 500)->nullable()->comment('检查报告图片 URL');
            $table->tinyInteger('audit_status')->default(0)->comment('医生审核状态：0-未审核 / 1-已审核');
            $table->bigInteger('auditor_id')->nullable()->comment('审核医生 ID');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('examination_results');
    }
};