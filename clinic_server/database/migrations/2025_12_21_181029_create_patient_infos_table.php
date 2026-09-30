<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('patient_infos', function (Blueprint $table) {
            $table->id()->comment('患者唯一标识');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('所属诊所 ID');
            $table->string('name', 50)->comment('患者姓名');
            $table->tinyInteger('gender')->default(0)->comment('性别：1-男 / 2-女 / 0-未知');
            $table->integer('age')->nullable()->comment('年龄');
            $table->string('id_card', 20)->unique()->nullable()->comment('身份证号（唯一）');
            $table->string('phone', 20)->nullable()->comment('联系电话');
            $table->string('address', 500)->nullable()->comment('居住地址');
            $table->text('past_history')->nullable()->comment('既往病史');
            $table->text('allergy_history')->nullable()->comment('过敏史（如 "青霉素过敏"）');
            $table->string('insurance_no', 50)->nullable()->comment('医保卡号');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('patient_infos');
    }
};