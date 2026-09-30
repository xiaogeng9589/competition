<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_in_stocks', function (Blueprint $table) {
            $table->id()->comment('入库 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('drug_id')->constrained('drug_infos')->onDelete('cascade')->comment('药品 ID');
            $table->decimal('quantity', 10, 2)->comment('入库数量');
            $table->decimal('price', 10, 2)->comment('入库单价');
            $table->string('batch_no', 50)->comment('批号');
            $table->date('expiry_date')->comment('有效期');
            $table->string('manufacturer', 100)->nullable()->comment('生产厂家');
            $table->dateTime('in_time')->useCurrent()->comment('入库时间');
            $table->foreignId('operator_id')->constrained('users')->comment('操作人 ID');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_in_stocks');
    }
};