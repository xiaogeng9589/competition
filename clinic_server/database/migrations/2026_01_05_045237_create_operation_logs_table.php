<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('operation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->comment('操作用户 ID');
            $table->integer('clinic_id')->comment('所属诊所 ID');
            $table->string('type', 20)->comment('操作类型（GET/POST/PUT/DELETE等）');
            $table->string('perm_code', 50)->comment('权限编码');
            $table->text('description')->comment('操作描述');
            $table->string('ip', 50)->comment('操作IP地址');
            $table->timestamp('operation_time')->useCurrent()->comment('操作时间');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operation_logs');
    }
};
