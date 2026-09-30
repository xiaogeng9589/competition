<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('clinic_infos', function (Blueprint $table) {
            $table->id()->comment('诊所唯一标识');
            $table->string('name', 100)->comment('诊所名称');
            $table->string('address', 500)->comment('诊所地址');
            $table->string('phone', 20)->comment('联系电话');
            $table->string('license', 50)->nullable()->comment('营业执照号');
            $table->string('scope', 500)->nullable()->comment('诊疗范围');
            $table->bigInteger('principal_id')->nullable()->comment('诊所负责人 ID（关联 users 表，可后续指定）');
            $table->string('hours', 100)->nullable()->comment('营业时间（如 "08:00-18:00"）');
            $table->tinyInteger('status')->default(1)->comment('诊所状态：1-启用 / 0-停用');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('clinic_infos');
    }
};