<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->string('code', 40)->comment('仓库编码');
            $table->string('name', 120)->comment('仓库名称');
            $table->boolean('is_default')->default(false)->comment('是否默认仓库');
            $table->boolean('enabled')->default(true)->comment('是否启用');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['clinic_id', 'code']);
            $table->index(['clinic_id', 'is_default', 'enabled']);
        });

        Schema::create('warehouse_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete()->comment('仓库ID');
            $table->string('code', 40)->comment('库位编码');
            $table->string('name', 120)->comment('库位名称');
            $table->string('storage_condition', 60)->nullable()->comment('储存条件');
            $table->boolean('is_default')->default(false)->comment('是否默认库位');
            $table->boolean('enabled')->default(true)->comment('是否启用');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['warehouse_id', 'code']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->unsignedBigInteger('drug_id')->nullable()->comment('临床药品档案ID');
            $table->string('item_type', 20)->comment('类型：drug/consumable');
            $table->string('item_code', 80)->comment('库存档案编码');
            $table->string('name', 200)->comment('名称');
            $table->string('generic_name', 200)->nullable()->comment('通用名');
            $table->string('specification', 200)->nullable()->comment('规格');
            $table->string('manufacturer', 200)->nullable()->comment('生产厂家');
            $table->string('minimum_unit', 30)->comment('最小计量单位');
            $table->decimal('warning_quantity', 14, 4)->default(0)->comment('预警数量');
            $table->decimal('reference_cost', 14, 4)->default(0)->comment('参考成本单价');
            $table->boolean('is_special')->default(false)->comment('是否特殊药品');
            $table->boolean('trace_required')->default(false)->comment('是否要求追溯');
            $table->boolean('enabled')->default(true)->comment('是否启用');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['clinic_id', 'item_code']);
            $table->unique(['clinic_id', 'drug_id']);
            $table->index(['clinic_id', 'item_type', 'enabled']);
        });

        Schema::create('inventory_item_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete()->comment('库存档案ID');
            $table->string('unit_name', 30)->comment('包装单位');
            $table->decimal('conversion_to_minimum', 14, 4)->comment('换算为最小单位的倍数');
            $table->boolean('is_base')->default(false)->comment('是否最小单位');
            $table->timestamps();
            $table->unique(['inventory_item_id', 'unit_name']);
        });

        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete()->comment('库存档案ID');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete()->comment('仓库ID');
            $table->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete()->comment('库位ID');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->comment('供应商ID');
            $table->string('batch_no', 100)->comment('生产批号');
            $table->date('production_date')->nullable()->comment('生产日期');
            $table->date('expiry_date')->nullable()->comment('有效期至');
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('最小单位成本');
            $table->string('quality_status', 20)->default('qualified')->comment('质量状态：qualified/pending/unqualified');
            $table->boolean('is_frozen')->default(false)->comment('是否冻结');
            $table->string('source_document_no', 80)->nullable()->comment('来源单据号');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['warehouse_id', 'inventory_item_id', 'batch_no'], 'uniq_inventory_batch');
            $table->index(['clinic_id', 'expiry_date', 'quality_status']);
        });

        Schema::create('inventory_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete()->comment('库存档案ID');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete()->comment('仓库ID');
            $table->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete()->comment('库位ID');
            $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete()->comment('库存批次ID');
            $table->decimal('available_qty', 14, 4)->default(0)->comment('可用库存');
            $table->decimal('frozen_qty', 14, 4)->default(0)->comment('冻结库存');
            $table->decimal('reserved_qty', 14, 4)->default(0)->comment('预占库存');
            $table->unsignedBigInteger('lock_version')->default(0)->comment('乐观锁版本');
            $table->timestamps();
            $table->unique('batch_id');
            $table->index(['clinic_id', 'inventory_item_id', 'warehouse_id'], 'idx_inv_balance_item_warehouse');
        });

        Schema::create('inventory_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete()->comment('仓库ID');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->comment('供应商ID');
            $table->string('document_no', 80)->unique()->comment('单据号');
            $table->string('document_type', 30)->comment('receipt/issue/damage/count');
            $table->string('status', 20)->default('draft')->comment('业务状态');
            $table->string('idempotency_key', 160)->comment('幂等键');
            $table->string('department_name', 120)->nullable()->comment('领用科室');
            $table->unsignedBigInteger('applicant_id')->nullable()->comment('申请人ID');
            $table->unsignedBigInteger('receiver_id')->nullable()->comment('领取人ID');
            $table->timestamp('signed_at')->nullable()->comment('签收时间');
            $table->decimal('total_amount', 14, 2)->default(0)->comment('含税总金额');
            $table->boolean('approval_required')->default(false)->comment('是否需要审核');
            $table->unsignedBigInteger('created_by')->comment('创建人ID');
            $table->unsignedBigInteger('submitted_by')->nullable()->comment('提交人ID');
            $table->unsignedBigInteger('approved_by')->nullable()->comment('审核人ID');
            $table->unsignedBigInteger('completed_by')->nullable()->comment('完成人ID');
            $table->timestamp('submitted_at')->nullable()->comment('提交时间');
            $table->timestamp('approved_at')->nullable()->comment('审核时间');
            $table->timestamp('completed_at')->nullable()->comment('完成时间');
            $table->string('approval_remark', 500)->nullable()->comment('审核意见');
            $table->string('remark', 500)->nullable()->comment('业务备注');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['clinic_id', 'idempotency_key']);
            $table->index(['clinic_id', 'document_type', 'status']);
        });

        Schema::create('inventory_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('inventory_documents')->cascadeOnDelete()->comment('单据ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete()->comment('库存档案ID');
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete()->comment('指定批次ID');
            $table->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete()->comment('指定库位ID');
            $table->string('batch_no', 100)->nullable()->comment('到货生产批号');
            $table->date('production_date')->nullable()->comment('生产日期');
            $table->date('expiry_date')->nullable()->comment('有效期至');
            $table->decimal('requested_qty', 14, 4)->default(0)->comment('申请/到货数量');
            $table->decimal('qualified_qty', 14, 4)->default(0)->comment('合格数量');
            $table->decimal('pending_qty', 14, 4)->default(0)->comment('待处理数量');
            $table->decimal('unqualified_qty', 14, 4)->default(0)->comment('不合格数量');
            $table->decimal('actual_qty', 14, 4)->nullable()->comment('盘点实盘数量');
            $table->decimal('system_qty', 14, 4)->nullable()->comment('盘点账面数量快照');
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('最小单位成本');
            $table->decimal('tax_rate', 8, 4)->default(0)->comment('税率');
            $table->decimal('line_amount', 14, 2)->default(0)->comment('行含税金额');
            $table->json('snapshot')->nullable()->comment('档案快照');
            $table->timestamps();
            $table->index(['document_id', 'inventory_item_id'], 'idx_inv_doc_item');
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete()->comment('库存档案ID');
            $table->foreignId('batch_id')->constrained('inventory_batches')->restrictOnDelete()->comment('批次ID');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete()->comment('仓库ID');
            $table->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete()->comment('库位ID');
            $table->foreignId('document_id')->nullable()->constrained('inventory_documents')->nullOnDelete()->comment('来源单据ID');
            $table->string('movement_type', 30)->comment('opening/receipt/issue/damage/count_gain/count_loss/reserve/release/dispense');
            $table->decimal('quantity_delta', 14, 4)->comment('实存变更量');
            $table->decimal('frozen_delta', 14, 4)->default(0)->comment('冻结库存变更量');
            $table->decimal('reserved_delta', 14, 4)->default(0)->comment('预占变更量');
            $table->decimal('before_available', 14, 4)->comment('变更前可用');
            $table->decimal('after_available', 14, 4)->comment('变更后可用');
            $table->decimal('before_frozen', 14, 4)->default(0)->comment('变更前冻结库存');
            $table->decimal('after_frozen', 14, 4)->default(0)->comment('变更后冻结库存');
            $table->decimal('before_reserved', 14, 4)->default(0)->comment('变更前预占');
            $table->decimal('after_reserved', 14, 4)->default(0)->comment('变更后预占');
            $table->decimal('unit_cost', 14, 4)->default(0)->comment('单位成本');
            $table->string('idempotency_key', 160)->comment('流水幂等键');
            $table->unsignedBigInteger('operator_id')->comment('操作人ID');
            $table->timestamp('occurred_at')->useCurrent()->comment('发生时间');
            $table->timestamps();
            $table->unique(['clinic_id', 'idempotency_key']);
            $table->index(['clinic_id', 'inventory_item_id', 'occurred_at'], 'idx_inventory_movement_item_time');
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('prescription_id')->constrained('prescription_orders')->cascadeOnDelete()->comment('处方ID');
            $table->foreignId('prescription_item_id')->nullable()->constrained('prescription_drug_items')->cascadeOnDelete()->comment('处方明细ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete()->comment('库存档案ID');
            $table->foreignId('batch_id')->constrained('inventory_batches')->restrictOnDelete()->comment('预占批次ID');
            $table->decimal('quantity', 14, 4)->comment('预占数量');
            $table->string('status', 20)->default('active')->comment('active/consumed/released/expired');
            $table->string('idempotency_key', 160)->comment('预占幂等键');
            $table->timestamp('reserved_at')->useCurrent()->comment('预占时间');
            $table->timestamp('expires_at')->nullable()->comment('失效时间');
            $table->timestamp('released_at')->nullable()->comment('释放时间');
            $table->timestamp('consumed_at')->nullable()->comment('消耗时间');
            $table->timestamps();
            $table->unique(['prescription_id', 'batch_id', 'idempotency_key'], 'uniq_prescription_batch_reservation');
            $table->index(['clinic_id', 'prescription_id', 'status']);
        });

        Schema::create('supplier_settlement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_apply_id')->constrained('supplier_settlement_applies')->cascadeOnDelete()->comment('结算申请ID');
            $table->foreignId('receipt_document_id')->constrained('inventory_documents')->restrictOnDelete()->comment('已完成入库单ID');
            $table->decimal('receipt_amount', 14, 2)->comment('入库含税金额');
            $table->decimal('invoice_amount', 14, 2)->default(0)->comment('发票金额');
            $table->decimal('difference_amount', 14, 2)->default(0)->comment('差异金额');
            $table->string('difference_reason', 500)->nullable()->comment('差异原因');
            $table->timestamps();
            $table->unique('receipt_document_id');
        });

        Schema::create('nhsa_drug_catalogs', function (Blueprint $table) {
            $table->id();
            $table->string('version', 80)->comment('国家目录版本');
            $table->string('med_list_codg', 80)->comment('医疗目录编码');
            $table->string('drug_name', 250)->comment('药品名称');
            $table->string('generic_name', 250)->nullable()->comment('通用名');
            $table->string('dosage_form', 100)->nullable()->comment('剂型');
            $table->string('specification', 250)->nullable()->comment('规格');
            $table->string('manufacturer', 250)->nullable()->comment('生产厂家');
            $table->date('effective_from')->nullable()->comment('生效日期');
            $table->date('effective_to')->nullable()->comment('失效日期');
            $table->boolean('active')->default(true)->comment('是否有效');
            $table->string('source_file_hash', 64)->nullable()->comment('导入文件SHA256');
            $table->timestamps();
            $table->unique(['version', 'med_list_codg']);
            $table->index(['med_list_codg', 'active']);
        });

        Schema::create('inventory_item_catalog_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete()->comment('库存档案ID');
            $table->foreignId('catalog_id')->constrained('nhsa_drug_catalogs')->restrictOnDelete()->comment('国家医保目录ID');
            $table->string('status', 20)->default('confirmed')->comment('pending/confirmed/invalid');
            $table->unsignedBigInteger('confirmed_by')->nullable()->comment('确认人ID');
            $table->timestamp('confirmed_at')->nullable()->comment('确认时间');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['clinic_id', 'inventory_item_id'], 'uniq_clinic_inventory_mapping');
            $table->index(['clinic_id', 'catalog_id', 'status'], 'idx_inv_catalog_mapping_status');
        });

        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->string('inventory_status', 20)->default('unreserved')->comment('unreserved/reserved/shortage/dispensed/released')->after('status');
            $table->string('inventory_message', 500)->nullable()->comment('库存处理说明')->after('inventory_status');
            $table->timestamp('inventory_reserved_at')->nullable()->comment('库存预占时间')->after('inventory_message');
        });
    }

    public function down(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->dropColumn(['inventory_status', 'inventory_message', 'inventory_reserved_at']);
        });
        Schema::dropIfExists('inventory_item_catalog_mappings');
        Schema::dropIfExists('nhsa_drug_catalogs');
        Schema::dropIfExists('supplier_settlement_items');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_document_items');
        Schema::dropIfExists('inventory_documents');
        Schema::dropIfExists('inventory_balances');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_item_units');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('warehouse_locations');
        Schema::dropIfExists('warehouses');
    }
};
