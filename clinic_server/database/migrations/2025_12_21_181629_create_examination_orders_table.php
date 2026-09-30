<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('examination_orders', function (Blueprint $table) {
            $table->id()->comment('检查单 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->bigInteger('visit_id')->comment('关联就诊 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('doctor_id')->constrained('users')->comment('开单医生 ID');
            $table->string('type', 50)->comment('检查类型（如 "血常规" "B 超"）');
            $table->string('part', 50)->nullable()->comment('检查部位');
            $table->string('requirement', 500)->nullable()->comment('检查要求');
            $table->decimal('fee', 10, 2)->default(0.00)->comment('检查费用');
            $table->tinyInteger('status')->default(1)->comment('检查状态：1-未执行 / 2-已执行 / 3-已作废');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examination_orders');
    }
};
