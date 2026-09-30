<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('configs', function (Blueprint $table) {
            $table->id()->comment('参数 ID');
            $table->string('key', 100)->unique()->comment('参数键（如 "DEFAULT_REGISTER_FEE"）');
            $table->string('value', 500)->comment('参数值（如 "15.00"）');
            $table->bigInteger('clinic_id')->nullable()->comment('所属诊所 ID（全局参数为 NULL）');
            $table->string('description', 200)->nullable()->comment('参数描述（如 "默认挂号费"）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configs');
    }
};
