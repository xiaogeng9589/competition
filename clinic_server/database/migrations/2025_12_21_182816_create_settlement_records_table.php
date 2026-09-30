<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('settlement_records', function (Blueprint $table) {
            $table->id()->comment('结算 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->string('no', 50)->unique()->comment('结算单号（如 "JS20251220001"）');
            $table->decimal('total', 10, 2)->default(0.00)->comment('总费用');
            $table->decimal('discount', 10, 2)->default(0.00)->comment('总减免金额');
            $table->decimal('actual_pay', 10, 2)->default(0.00)->comment('实际支付金额');
            $table->string('pay_type', 20)->comment('支付方式：现金 / 医保 / 微信 / 支付宝');
            $table->decimal('insurance_pay', 10, 2)->default(0.00)->comment('医保支付金额');
            $table->decimal('personal_pay', 10, 2)->default(0.00)->comment('个人自付金额');
            $table->string('pay_no', 100)->nullable()->comment('支付单号（微信 / 支付宝 / 医保）');
            $table->dateTime('pay_time')->useCurrent()->comment('支付时间');
            $table->tinyInteger('status')->default(1)->comment('结算状态：1-已结算 / 2-已退费');
            $table->foreignId('operator_id')->constrained('users')->comment('操作人 ID（前台）');
            $table->string('receipt_url', 500)->nullable()->comment('电子票据 URL');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('settlement_records');
    }
};