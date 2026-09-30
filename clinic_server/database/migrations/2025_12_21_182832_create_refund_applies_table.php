<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('refund_applies', function (Blueprint $table) {
            $table->id()->comment('退费申请 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('settle_id')->constrained('settlement_records')->onDelete('cascade')->comment('关联结算 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->foreignId('applicant_id')->constrained('users')->comment('申请人 ID（患者 / 前台）');
            $table->decimal('amount', 10, 2)->comment('申请退费金额');
            $table->string('reason', 200)->comment('退费原因');
            $table->tinyInteger('status')->default(1)->comment('申请状态：1-待审核 / 2-已审核 / 3-已拒绝 / 4-已退费');
            $table->bigInteger('auditor_id')->nullable()->comment('审核人 ID（诊所管理员）');
            $table->dateTime('audit_time')->nullable()->comment('审核时间');
            $table->string('reject_reason', 200)->nullable()->comment('拒绝原因');
            $table->dateTime('refund_time')->nullable()->comment('退费时间');
            $table->bigInteger('refund_operator_id')->nullable()->comment('退费操作人 ID（前台）');
            $table->string('refund_type', 20)->nullable()->comment('退费方式（现金 / 原路返回）');
            $table->string('refund_no', 100)->nullable()->comment('退费单号');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('refund_applies');
    }
};