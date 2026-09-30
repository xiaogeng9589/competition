<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('messages', function (Blueprint $table) {
            $table->id()->comment('消息 ID');
            $table->bigInteger('clinic_id')->nullable()->comment('所属诊所 ID（全局消息为 NULL）');
            $table->foreignId('sender_id')->constrained('users')->comment('发送人 ID（管理员）');
            $table->bigInteger('role_id')->nullable()->comment('接收角色 ID（如全体医生）');
            $table->bigInteger('user_id')->nullable()->comment('接收用户 ID（指定个人）');
            $table->string('title', 100)->comment('消息标题');
            $table->text('content')->comment('消息内容');
            $table->dateTime('send_time')->useCurrent()->comment('发送时间');
            $table->tinyInteger('status')->default(1)->comment('消息状态：1-已发送 / 2-已撤回');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('messages');
    }
};