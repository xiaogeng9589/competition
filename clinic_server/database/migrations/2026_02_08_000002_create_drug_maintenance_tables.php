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
        // 1. 药品养护记录表
        Schema::create('drug_maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->comment('诊所ID');
            $table->unsignedBigInteger('drug_id')->nullable()->comment('药品ID（为空表示全库养护）');
            $table->unsignedBigInteger('batch_id')->nullable()->comment('批次ID');
            $table->unsignedBigInteger('maintenance_person_id')->comment('养护人ID');
            $table->timestamp('maintenance_time')->comment('养护时间');
            $table->string('maintenance_type', 20)->comment('养护类型：daily日常/special专项/emergency应急');
            $table->text('maintenance_content')->comment('养护内容');
            $table->string('maintenance_result', 20)->comment('养护结论：normal正常/abnormal异常');
            $table->text('problem_description')->nullable()->comment('问题描述');
            $table->text('treatment_measures')->nullable()->comment('处理措施');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('clinic_id')->references('id')->on('clinic_infos')->onDelete('cascade');
            $table->foreign('drug_id')->references('id')->on('drug_infos')->onDelete('cascade');
            $table->foreign('batch_id')->references('id')->on('drug_batches')->onDelete('cascade');
            $table->foreign('maintenance_person_id')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['clinic_id', 'maintenance_time']);
            $table->index('drug_id');
        });

        // 2. 温湿度监测记录表
        Schema::create('temperature_humidity_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->comment('诊所ID');
            $table->string('storage_area', 50)->comment('储存区域：常温区/阴凉区/冷藏区/冷冻区');
            $table->decimal('temperature', 5, 2)->comment('温度(℃)');
            $table->decimal('humidity', 5, 2)->comment('湿度(%)');
            $table->unsignedBigInteger('monitor_person_id')->comment('监测人ID');
            $table->timestamp('monitor_time')->comment('监测时间');
            $table->tinyInteger('is_abnormal')->default(0)->comment('是否异常：0正常 1异常');
            $table->text('abnormal_reason')->nullable()->comment('异常原因');
            $table->text('treatment_measures')->nullable()->comment('处理措施');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('clinic_id')->references('id')->on('clinic_infos')->onDelete('cascade');
            $table->foreign('monitor_person_id')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['clinic_id', 'monitor_time']);
            $table->index('storage_area');
        });

        // 3. 药品追溯记录表（用于记录药品流向）
        Schema::create('drug_trace_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->comment('诊所ID');
            $table->unsignedBigInteger('drug_id')->comment('药品ID');
            $table->unsignedBigInteger('batch_id')->comment('批次ID');
            $table->string('trace_type', 20)->comment('追溯类型：in入库/out出库/check盘点/maintenance养护');
            $table->string('related_type', 50)->nullable()->comment('关联类型：prescription处方/damage损耗/return退货');
            $table->unsignedBigInteger('related_id')->nullable()->comment('关联ID');
            $table->decimal('quantity', 10, 2)->comment('数量');
            $table->decimal('balance', 10, 2)->comment('结余数量');
            $table->unsignedBigInteger('operator_id')->comment('操作人ID');
            $table->timestamp('operate_time')->comment('操作时间');
            $table->text('remark')->nullable()->comment('备注');
            $table->timestamps();

            $table->foreign('clinic_id')->references('id')->on('clinic_infos')->onDelete('cascade');
            $table->foreign('drug_id')->references('id')->on('drug_infos')->onDelete('cascade');
            $table->foreign('batch_id')->references('id')->on('drug_batches')->onDelete('cascade');
            $table->foreign('operator_id')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['clinic_id', 'drug_id', 'batch_id']);
            $table->index('operate_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drug_trace_records');
        Schema::dropIfExists('temperature_humidity_records');
        Schema::dropIfExists('drug_maintenance_records');
    }
};
