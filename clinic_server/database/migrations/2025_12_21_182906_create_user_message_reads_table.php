<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('user_message_reads', function (Blueprint $table) {
            $table->id()->comment('阅读记录 ID');
            $table->foreignId('msg_id')->constrained('messages')->onDelete('cascade')->comment('关联消息 ID');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('阅读用户 ID');
            $table->dateTime('read_time')->nullable()->comment('阅读时间');
            $table->tinyInteger('status')->default(0)->comment('阅读状态：0-未读 / 1-已读');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('user_message_reads');
    }
};