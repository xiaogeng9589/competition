<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_applies', function (Blueprint $table) {
            $table->id()->comment('领用申请 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('applicant_id')->constrained('users')->comment('申请人 ID（护士）');
            $table->dateTime('apply_time')->useCurrent()->comment('申请时间');
            $table->tinyInteger('status')->default(1)->comment('申请状态：1-待审核 / 2-已审核 / 3-已拒绝 / 4-已领用');
            $table->bigInteger('auditor_id')->nullable()->comment('审核人 ID（诊所管理员）');
            $table->dateTime('audit_time')->nullable()->comment('审核时间');
            $table->string('reject_reason', 200)->nullable()->comment('拒绝原因');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_applies');
    }
};