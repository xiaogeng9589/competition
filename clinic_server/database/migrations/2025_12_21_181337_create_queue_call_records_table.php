<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('queue_call_records', function (Blueprint $table) {
            $table->id()->comment('叫号记录 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->foreignId('register_id')->constrained('register_records')->onDelete('cascade')->comment('关联挂号 ID');
            $table->string('queue_no', 20)->comment('排队号');
            $table->foreignId('person_id')->constrained('users')->comment('叫号人 ID（前台 / 护士）');
            $table->dateTime('call_time')->useCurrent()->comment('叫号时间');
            $table->tinyInteger('status')->default(1)->comment('叫号状态：1-已叫号 / 2-已就诊');
            $table->tinyInteger('is_adjusted')->default(0)->comment('是否调整排队顺序：0-未调整 / 1-已调整');
            $table->string('adjust_reason', 200)->nullable()->comment('调整原因（如 "急诊优先"）');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('queue_call_records');
    }
};