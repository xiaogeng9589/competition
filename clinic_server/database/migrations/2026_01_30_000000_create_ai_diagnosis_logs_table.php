<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_diagnosis_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade');
            $table->bigInteger('visit_record_id')->nullable()->comment('关联就诊记录ID');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade');

            // 输入上下文
            $table->json('input_context')->comment('输入的医疗上下文');

            // AI 响应
            $table->json('ai_response')->comment('AI完整响应');
            $table->string('model_version', 50)->comment('模型版本');

            // 使用情况
            $table->boolean('diagnosis_adopted')->default(false)->comment('诊断建议是否被采纳');
            $table->boolean('examination_adopted')->default(false)->comment('检查建议是否被采纳');
            $table->boolean('prescription_adopted')->default(false)->comment('处方建议是否被采纳');
            $table->boolean('advice_adopted')->default(false)->comment('医嘱建议是否被采纳');

            // API 调用信息
            $table->unsignedInteger('api_latency_ms')->nullable()->comment('API响应时间(毫秒)');
            $table->unsignedInteger('tokens_used')->nullable()->comment('消耗的token数');

            $table->timestamps();

            $table->index(['clinic_id', 'created_at']);
            $table->index('patient_id');
            $table->index('doctor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_diagnosis_logs');
    }
};
