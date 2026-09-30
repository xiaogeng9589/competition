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
        if (Schema::hasTable('drug_expiry_alerts')) {
            return;
        }
        Schema::create('drug_expiry_alerts', function (Blueprint $table) {
            $table->id()->comment('预警配置ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所ID');
            $table->integer('warning_days')->default(90)->comment('预警天数（效期前N天）');
            $table->integer('danger_days')->default(30)->comment('危险天数（效期前N天）');
            $table->tinyInteger('enable_notification')->default(1)->comment('是否启用通知：1是 0否');
            $table->timestamps();
            
            $table->unique('clinic_id');
            
            $table->comment('药品效期预警配置表');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drug_expiry_alerts');
    }
};
