<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('prescription_drug_items', function (Blueprint $table) {
            $table->id()->comment('明细 ID');
            $table->foreignId('prescription_id')->constrained('prescription_orders')->onDelete('cascade')->comment('关联处方单 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->bigInteger('drug_id')->comment('药品 ID');
            $table->string('spec', 50)->comment('药品规格（如 "500mg / 片"）');
            $table->decimal('dosage', 10, 2)->comment('单次剂量（如 "1.0"）');
            $table->string('unit', 20)->comment('剂量单位（如 "片" "ml"）');
            $table->string('frequency', 50)->comment('使用频次（如 "每日 3 次"）');
            $table->integer('course')->comment('疗程（天）');
            $table->decimal('quantity', 10, 2)->comment('总数量');
            $table->decimal('unit_price', 10, 2)->comment('单价');
            $table->decimal('amount', 10, 2)->comment('金额（单价 × 数量）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('prescription_drug_items');
    }
};