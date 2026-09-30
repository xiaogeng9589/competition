<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drug_infos', function (Blueprint $table) {
            $table->id()->comment('药品 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('所属诊所 ID');
            $table->string('name', 100)->comment('药品名称');
            $table->string('spec', 50)->comment('药品规格');
            $table->string('manufacturer', 100)->nullable()->comment('生产厂家');
            $table->string('batch_no', 50)->nullable()->comment('批号');
            $table->date('expiry_date')->nullable()->comment('有效期');
            $table->decimal('purchase_price', 10, 2)->default(0.00)->comment('进价');
            $table->decimal('sell_price', 10, 2)->default(0.00)->comment('售价');
            $table->decimal('stock', 10, 2)->default(0.00)->comment('库存数量');
            $table->string('type', 50)->nullable()->comment('药品类型（如 "西药" "中成药"）');
            $table->decimal('warning_stock', 10, 2)->default(0.00)->comment('库存预警阈值');
            $table->tinyInteger('status')->default(1)->comment('药品状态：1-上架 / 0-下架');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_infos');
    }
};
