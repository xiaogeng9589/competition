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
        // 1. 药品信息表增加GSP字段
        Schema::table('drug_infos', function (Blueprint $table) {
            // 储存条件
            $table->string('storage_condition', 20)->nullable()->comment('储存条件：常温/阴凉/冷藏/冷冻');
            $table->decimal('temperature_min', 5, 2)->nullable()->comment('最低温度(℃)');
            $table->decimal('temperature_max', 5, 2)->nullable()->comment('最高温度(℃)');
            $table->decimal('humidity_min', 5, 2)->nullable()->comment('最低湿度(%)');
            $table->decimal('humidity_max', 5, 2)->nullable()->comment('最高湿度(%)');
            $table->tinyInteger('is_light_sensitive')->default(0)->comment('是否避光：0否 1是');
            
            // 特殊药品标识
            $table->tinyInteger('is_special_drug')->default(0)->comment('是否特殊药品：0否 1是');
            $table->string('special_drug_type', 50)->nullable()->comment('特殊药品类型：麻醉/精神/疫苗/血液制品');
            
            // 供应商信息（暂时用字符串，后续可关联供应商表）
            $table->string('supplier_name')->nullable()->comment('供应商名称');
            $table->string('supplier_contact')->nullable()->comment('供应商联系方式');
        });

        // 2. 药品入库表增加验收字段
        Schema::table('drug_in_stocks', function (Blueprint $table) {
            $table->tinyInteger('acceptance_status')->default(1)->comment('验收状态：1待验收 2已验收 3不合格');
            $table->unsignedBigInteger('acceptance_person_id')->nullable()->comment('验收人ID');
            $table->timestamp('acceptance_time')->nullable()->comment('验收时间');
            $table->text('acceptance_remark')->nullable()->comment('验收备注');
            $table->string('invoice_no')->nullable()->comment('发票号');
            $table->string('transport_no')->nullable()->comment('运输单号');
            
            // 验收检查项
            $table->tinyInteger('appearance_check')->nullable()->comment('外观检查：1合格 2不合格');
            $table->tinyInteger('package_check')->nullable()->comment('包装检查：1合格 2不合格');
            $table->tinyInteger('label_check')->nullable()->comment('标签检查：1合格 2不合格');
            $table->tinyInteger('document_check')->nullable()->comment('单据检查：1合格 2不合格');
            
            $table->foreign('acceptance_person_id')->references('id')->on('users')->onDelete('set null');
        });

        // 3. 药品出库表增加复核字段
        Schema::table('drug_out_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('reviewer_id')->nullable()->comment('复核人ID');
            $table->timestamp('review_time')->nullable()->comment('复核时间');
            $table->tinyInteger('is_near_expiry')->default(0)->comment('是否近效期出库：0否 1是');
            $table->text('review_remark')->nullable()->comment('复核备注');
            
            $table->foreign('reviewer_id')->references('id')->on('users')->onDelete('set null');
        });

        // 4. 药品批次表增加养护字段
        Schema::table('drug_batches', function (Blueprint $table) {
            $table->timestamp('last_maintenance_time')->nullable()->comment('最后养护时间');
            $table->string('maintenance_status', 20)->default('normal')->comment('养护状态：normal正常/warning警告/abnormal异常');
            $table->text('maintenance_remark')->nullable()->comment('养护备注');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->dropColumn([
                'storage_condition', 'temperature_min', 'temperature_max',
                'humidity_min', 'humidity_max', 'is_light_sensitive',
                'is_special_drug', 'special_drug_type',
                'supplier_name', 'supplier_contact'
            ]);
        });

        Schema::table('drug_in_stocks', function (Blueprint $table) {
            $table->dropForeign(['acceptance_person_id']);
            $table->dropColumn([
                'acceptance_status', 'acceptance_person_id', 'acceptance_time',
                'acceptance_remark', 'invoice_no', 'transport_no',
                'appearance_check', 'package_check', 'label_check', 'document_check'
            ]);
        });

        Schema::table('drug_out_stocks', function (Blueprint $table) {
            $table->dropForeign(['reviewer_id']);
            $table->dropColumn(['reviewer_id', 'review_time', 'is_near_expiry', 'review_remark']);
        });

        Schema::table('drug_batches', function (Blueprint $table) {
            $table->dropColumn(['last_maintenance_time', 'maintenance_status', 'maintenance_remark']);
        });
    }
};
