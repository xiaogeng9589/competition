<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('clinic_departments', function (Blueprint $table) {
            $table->id()->comment('科室 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所 ID');
            $table->string('name', 100)->comment('科室名称');
            $table->foreignId('leader_id')->nullable()->constrained('users')->onDelete('set null')->comment('科室负责人 ID');
            $table->text('description')->nullable()->comment('科室描述');
            $table->integer('sort')->default(0)->comment('排序');
            $table->tinyInteger('status')->default(1)->comment('状态：1-启用 / 0-禁用');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('clinic_departments');
    }
};