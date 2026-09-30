<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('fee_items', function (Blueprint $table) {
            $table->id()->comment('费用 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->bigInteger('visit_id')->nullable()->comment('关联就诊 ID');
            $table->string('type', 20)->comment('费用类型：挂号费 / 诊疗费 / 检查费 / 药品费 / 护理费');
            $table->bigInteger('relate_id')->nullable()->comment('关联业务 ID（如挂号 ID）');
            $table->decimal('amount', 10, 2)->default(0.00)->comment('费用金额');
            $table->decimal('discount', 10, 2)->default(0.00)->comment('减免金额');
            $table->decimal('actual_amount', 10, 2)->default(0.00)->comment('实际应收金额（金额 - 减免）');
            $table->string('discount_reason', 200)->nullable()->comment('减免原因');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('fee_items');
    }
};