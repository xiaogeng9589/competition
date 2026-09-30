<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_stock_checks', function (Blueprint $table) {
            $table->id()->comment('盘点 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->date('check_date')->comment('盘点日期');
            $table->foreignId('checker_id')->constrained('users')->comment('盘点人 ID');
            $table->bigInteger('auditor_id')->nullable()->comment('审核人 ID（诊所管理员）');
            $table->tinyInteger('status')->default(1)->comment('盘点状态：1-盘点中 / 2-已审核');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_stock_checks');
    }
};