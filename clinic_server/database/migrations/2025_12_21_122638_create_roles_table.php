<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id()->comment('角色唯一标识');
            $table->string('name', 50)->comment('角色名称（如 "诊所管理员"）');
            $table->string('code', 50)->index()->comment('角色编码（如 "CLINIC_ADMIN"）');
            $table->bigInteger('clinic_id')->nullable()->comment('所属诊所 ID（系统级角色为 NULL）');
            $table->string('description', 200)->nullable()->comment('角色描述');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();

            $table->index(['clinic_id', 'code'], 'idx_roles_clinic_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
