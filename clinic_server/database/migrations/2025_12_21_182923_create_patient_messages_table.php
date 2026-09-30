<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('patient_messages', function (Blueprint $table) {
            $table->id()->comment('消息 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('patient_id')->constrained('patient_infos')->onDelete('cascade')->comment('患者 ID');
            $table->string('type', 20)->comment('消息类型：就诊提醒 / 复查提醒 / 缴费提醒');
            $table->string('content', 500)->comment('消息内容');
            $table->string('channel', 20)->comment('发送渠道：短信 / 微信 / 系统内');
            $table->tinyInteger('status')->default(0)->comment('发送状态：0-未发送 / 1-已发送 / 2-发送失败');
            $table->dateTime('send_time')->nullable()->comment('发送时间');
            $table->bigInteger('relate_id')->nullable()->comment('关联业务 ID（如预约 ID）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('patient_messages');
    }
};