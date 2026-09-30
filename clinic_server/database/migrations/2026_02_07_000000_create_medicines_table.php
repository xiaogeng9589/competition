<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('medicines')) {
            return;
        }
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            // 基础信息
            $table->string('generic_name', 191)->index()->comment('通用名');
            $table->string('trade_name', 191)->nullable()->comment('商品名');
            $table->string('approval_number', 50)->unique()->comment('批准文号');
            $table->string('type', 50)->comment('类型(一级分类)');
            $table->string('sub_type', 50)->nullable()->comment('自定义二级类型');
            $table->unsignedInteger('department_id')->nullable()->comment('科室分类');
            $table->string('dosage_form', 50)->comment('剂型');
            $table->string('manufacturer', 255)->comment('生产厂家');
            $table->string('barcode', 50)->nullable()->comment('条码');
            $table->decimal('dosage', 10, 2)->nullable()->comment('剂量(成分含量)');
            $table->string('dosage_unit', 10)->nullable()->comment('剂量单位');
            $table->unsignedInteger('min_pack_qty')->comment('最小包装数量');
            $table->string('min_pack_unit', 10)->comment('最小包装单位');
            $table->string('pack_unit', 10)->comment('包装单位');
            $table->string('drug_code', 50)->nullable()->unique()->comment('商品编码');
            $table->tinyInteger('trace_code_flag')->default(0)->comment('药品标识码 1=有码 0=无码');
            $table->string('trace_code_prefix', 20)->nullable()->comment('追溯码前7位');
            $table->string('label', 255)->nullable()->comment('标签');

            // 扩展信息
            $table->string('prescription_type', 20)->comment('处方药/OTC');
            $table->string('controlled_drug', 50)->nullable()->comment('精麻毒放/麻黄碱');
            $table->tinyInteger('antibacterial_drug')->default(0)->comment('是否抗菌药物 0/1');
            $table->decimal('ddd_value', 10, 2)->nullable()->comment('DDD值');

            // 定价信息
            $table->string('pricing_mode', 20)->default('固定售价')->comment('定价模式');
            $table->decimal('retail_price', 10, 2)->comment('零售价格');
            $table->tinyInteger('allow_split_sale')->default(0)->comment('允许拆零销售 0/1');
            $table->decimal('split_price', 10, 4)->nullable()->comment('拆零单价');
            $table->decimal('input_tax_rate', 5, 2)->default(1.00)->comment('进项税率%');
            $table->decimal('output_tax_rate', 5, 2)->default(5.00)->comment('销项税率%');

            // 医保信息
            $table->string('medical_insurance_code', 50)->nullable()->comment('医保对码');
            $table->string('medical_insurance_name', 255)->nullable()->comment('医保名称');
            $table->string('medical_insurance_spec', 255)->nullable()->comment('医保规格');
            $table->string('medical_insurance_manufacturer', 255)->nullable()->comment('医保厂家');
            $table->string('medical_insurance_approval', 50)->nullable()->comment('医保批准文号');
            $table->string('medical_insurance_price', 50)->nullable()->comment('挂网价');
            $table->string('medical_insurance_limit_price', 50)->nullable()->comment('限价');
            $table->string('medical_insurance_settlement', 20)->default('优先统筹')->comment('医保结算方式');

            // 其他
            $table->text('remarks')->nullable()->comment('备注');
            $table->tinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
