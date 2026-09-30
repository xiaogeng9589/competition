<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('patient_messages', function (Blueprint $table) {
            // 添加用户ID字段（用于系统消息）
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->onDelete('cascade')->comment('用户 ID');
            
            // 添加标题字段
            $table->string('title', 100)->nullable()->after('type')->comment('消息标题');
            
            // 修改内容字段长度
            $table->string('content', 1000)->change();
            
            // 添加已读状态字段
            $table->boolean('is_read')->default(false)->after('status')->comment('是否已读');
            
            // 添加发送者ID字段
            $table->foreignId('sender_id')->nullable()->after('is_read')->constrained('users')->onDelete('set null')->comment('发送者 ID');
            
            // 添加关联类型字段
            $table->string('related_type', 50)->nullable()->after('relate_id')->comment('关联类型：appointment / settlement / diagnosis 等');
            
            // 修改 patient_id 为可空（系统消息可能不关联患者）
            $table->foreignId('patient_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patient_messages', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->dropColumn('title');
            $table->dropColumn('is_read');
            $table->dropForeign(['sender_id']);
            $table->dropColumn('sender_id');
            $table->dropColumn('related_type');
        });
    }
};
