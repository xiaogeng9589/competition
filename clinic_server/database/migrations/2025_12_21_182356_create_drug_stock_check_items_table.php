<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_stock_check_items', function (Blueprint $table) {
            $table->id()->comment('盘点明细 ID');
            $table->foreignId('check_id')->constrained('drug_stock_checks')->onDelete('cascade')->comment('关联盘点 ID');
            $table->foreignId('drug_id')->constrained('drug_infos')->onDelete('cascade')->comment('药品 ID');
            $table->decimal('system_stock', 10, 2)->comment('系统库存数量');
            $table->decimal('actual_stock', 10, 2)->comment('实际盘点数量');
            $table->decimal('difference', 10, 2)->comment('差异数量（实际 - 系统）');
            $table->string('difference_reason', 200)->nullable()->comment('差异原因（如 "损耗"）');
            $table->tinyInteger('is_adjusted')->default(0)->comment('库存调整状态：0-未调整 / 1-已调整');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_stock_check_items');
    }
};