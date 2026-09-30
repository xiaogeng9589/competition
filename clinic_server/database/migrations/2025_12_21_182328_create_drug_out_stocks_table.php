<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_out_stocks', function (Blueprint $table) {
            $table->id()->comment('出库 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('drug_id')->constrained('drug_infos')->onDelete('cascade')->comment('药品 ID');
            $table->bigInteger('prescription_id')->nullable()->comment('关联处方单 ID（门诊出库）');
            $table->decimal('quantity', 10, 2)->comment('出库数量');
            $table->decimal('price', 10, 2)->comment('出库单价（售价）');
            $table->string('type', 20)->comment('出库类型：门诊 / 领用 / 损耗');
            $table->dateTime('out_time')->useCurrent()->comment('出库时间');
            $table->foreignId('operator_id')->constrained('users')->comment('操作人 ID（护士 / 药房）');
            $table->bigInteger('recipient_id')->nullable()->comment('领取人 ID（如护士领用）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_out_stocks');
    }
};
