<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('drug_batches')) {
            return;
        }
        Schema::create('drug_batches', function (Blueprint $table) {
            $table->id()->comment('批次ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所ID');
            $table->foreignId('drug_id')->constrained('drug_infos')->onDelete('cascade')->comment('药品ID');
            $table->string('batch_no', 50)->comment('批次号');
            $table->date('production_date')->nullable()->comment('生产日期');
            $table->date('expiry_date')->comment('有效期至');
            $table->decimal('quantity', 10, 2)->default(0)->comment('当前库存数量');
            $table->decimal('purchase_price', 10, 2)->comment('采购单价');
            $table->decimal('sell_price', 10, 2)->comment('销售单价');
            $table->string('supplier', 100)->nullable()->comment('供应商');
            $table->string('manufacturer', 100)->nullable()->comment('生产厂家');
            $table->tinyInteger('status')->default(1)->comment('状态：1正常 2近效期 3已过期 0禁用');
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['drug_id', 'batch_no', 'expiry_date'], 'unique_drug_batch');
            $table->index(['clinic_id', 'status']);
            $table->index(['drug_id', 'expiry_date']);
            $table->index('expiry_date');
            
            $table->comment('药品批次表');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drug_batches');
    }
};
