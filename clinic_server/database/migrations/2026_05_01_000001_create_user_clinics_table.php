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
        Schema::create('user_clinics', function (Blueprint $table) {
            $table->id()->comment('主键 ID');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('用户 ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所 ID');
            $table->boolean('is_primary')->default(false)->comment('是否默认诊所');
            $table->tinyInteger('status')->default(1)->comment('状态：1启用，2停用');
            $table->timestamp('created_at')->nullable()->comment('创建时间');
            $table->timestamp('updated_at')->nullable()->comment('更新时间');
            $table->softDeletes()->comment('删除时间');

            $table->unique(['user_id', 'clinic_id'], 'uk_user_clinics_user_clinic');
            $table->index(['clinic_id', 'status'], 'idx_user_clinics_clinic_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_clinics');
    }
};
