<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('prescription_orders', function (Blueprint $table) {
            $table->id()->comment('处方单 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->bigInteger('visit_id')->comment('关联就诊 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('开单医生 ID');
            $table->string('no', 50)->unique()->comment('处方单号（如 "CF20251220001"）');
            $table->tinyInteger('status')->default(1)->comment('处方状态：1-未审核 / 2-已审核 / 3-已执行 / 4-已作废');
            $table->decimal('amount', 10, 2)->default(0.00)->comment('处方总金额');
            $table->string('invalid_reason', 200)->nullable()->comment('作废原因');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('prescription_orders');
    }
};