<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('dept_doctor_relations', function (Blueprint $table) {
            $table->id()->comment('关联记录 ID');
            $table->foreignId('dept_id')->constrained('clinic_departments')->onDelete('cascade')->comment('科室 ID');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade')->comment('医生 ID（关联 users 表）');
            $table->tinyInteger('is_primary')->default(0)->comment('是否为主属科室：1-是 / 0-否');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('dept_doctor_relations');
    }
};