<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->id()->comment('通知 ID');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('接收用户 ID');
            $table->foreignId('sender_id')->nullable()->constrained('users')->onDelete('set null')->comment('发送者 ID');
            $table->foreignId('clinic_id')->nullable()->constrained('clinic_infos')->onDelete('set null')->comment('所属诊所 ID');
            $table->string('title', 100)->comment('通知标题');
            $table->string('content', 1000)->comment('通知内容');
            $table->enum('level', ['info', 'success', 'warning', 'error'])->default('info')->comment('通知级别');
            $table->boolean('is_read')->default(false)->comment('是否已读');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();

            $table->index(['user_id', 'is_read']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            Schema::dropIfExists('notifications');
        }
    }
};
