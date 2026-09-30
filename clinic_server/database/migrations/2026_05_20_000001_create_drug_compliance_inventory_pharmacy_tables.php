<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regulatory_platform_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->nullable()->constrained('clinic_infos')->nullOnDelete()->comment('诊所ID');
            $table->string('platform_type', 30)->comment('平台类型：medicare/trace/e_prescription');
            $table->string('province_code', 20)->nullable()->comment('省编码');
            $table->string('city_code', 20)->nullable()->comment('市编码');
            $table->string('interface_version', 50)->nullable()->comment('接口版本');
            $table->string('fixmedins_code', 80)->nullable()->comment('定点医药机构编码');
            $table->string('fixmedins_name', 200)->nullable()->comment('定点医药机构名称');
            $table->string('gateway_url', 500)->nullable()->comment('接口网关地址');
            $table->string('app_id', 120)->nullable()->comment('应用ID');
            $table->string('cert_sn', 120)->nullable()->comment('证书序列号');
            $table->boolean('sandbox_flag')->default(true)->comment('是否沙箱环境');
            $table->boolean('enabled')->default(false)->comment('是否启用');
            $table->timestamp('last_verified_at')->nullable()->comment('最后联通验证时间');
            $table->json('extra_config')->nullable()->comment('地区扩展配置');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'platform_type', 'enabled'], 'idx_reg_platform_clinic_type');
        });

        Schema::create('interface_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('config_id')->nullable()->constrained('regulatory_platform_configs')->cascadeOnDelete();
            $table->string('transaction_code', 50)->comment('交易编码');
            $table->string('transaction_name', 120)->comment('交易名称');
            $table->json('request_mapping')->nullable()->comment('请求字段映射');
            $table->json('response_mapping')->nullable()->comment('响应字段映射');
            $table->boolean('enabled')->default(true)->comment('是否启用');
            $table->timestamps();
        });

        Schema::create('medicine_insurance_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('medicine_id')->nullable()->index()->comment('通用药品档案ID');
            $table->string('med_list_codg', 80)->index()->comment('医疗目录编码');
            $table->string('poolarea_no', 30)->nullable()->comment('统筹区编码');
            $table->string('poolarea_name', 100)->nullable()->comment('统筹区名称');
            $table->string('chrgitm_lv', 20)->nullable()->comment('收费项目等级');
            $table->decimal('hi_pay_std', 12, 4)->nullable()->comment('医保支付标准');
            $table->decimal('selfpay_prop', 8, 4)->nullable()->comment('自付比例');
            $table->boolean('dualchnl_flag')->default(false)->comment('双通道标志');
            $table->boolean('oppool_flag')->default(false)->comment('门诊统筹标志');
            $table->text('pay_limit_desc')->nullable()->comment('限定支付范围说明');
            $table->date('begntime')->nullable()->comment('生效日期');
            $table->date('endtime')->nullable()->comment('失效日期');
            $table->string('source_version', 80)->nullable()->comment('医保目录版本');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['med_list_codg', 'poolarea_no'], 'idx_ins_rule_codg_area');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->string('supplier_code', 80)->nullable()->comment('供应商编码');
            $table->string('supplier_name', 200)->comment('供应商名称');
            $table->string('uscc', 80)->nullable()->comment('统一社会信用代码');
            $table->string('license_no', 120)->nullable()->comment('药品经营许可证号');
            $table->date('license_valid_from')->nullable()->comment('许可证有效期起');
            $table->date('license_valid_to')->nullable()->comment('许可证有效期止');
            $table->string('contact_name', 80)->nullable()->comment('联系人');
            $table->string('contact_phone', 50)->nullable()->comment('联系电话');
            $table->tinyInteger('status')->default(1)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'status']);
        });

        Schema::create('supplier_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete()->comment('供应商ID');
            $table->string('qual_type', 80)->comment('资质类型');
            $table->string('qual_no', 120)->nullable()->comment('资质编号');
            $table->date('valid_from')->nullable()->comment('有效期起');
            $table->date('valid_to')->nullable()->comment('有效期止');
            $table->string('file_url', 500)->nullable()->comment('附件地址');
            $table->tinyInteger('audit_status')->default(1)->comment('审核状态：1待审 2通过 3驳回');
            $table->unsignedBigInteger('auditor_id')->nullable()->comment('审核人ID');
            $table->timestamp('audit_time')->nullable()->comment('审核时间');
            $table->string('audit_remark', 500)->nullable()->comment('审核备注');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplier_settlement_applies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->comment('供应商ID');
            $table->string('settlement_no', 80)->unique()->comment('结算单号');
            $table->decimal('purchase_amount', 12, 2)->default(0)->comment('价税合计');
            $table->decimal('tax_amount', 12, 2)->default(0)->comment('税额');
            $table->string('invoice_no', 120)->nullable()->comment('发票号');
            $table->tinyInteger('status')->default(1)->comment('状态：1草稿 2已提交 3已审核 4驳回 5已付款 0作废');
            $table->unsignedBigInteger('submitter_id')->nullable()->comment('提交人ID');
            $table->timestamp('submit_time')->nullable()->comment('提交时间');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplier_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apply_id')->constrained('supplier_settlement_applies')->cascadeOnDelete()->comment('结算申请ID');
            $table->unsignedBigInteger('auditor_id')->nullable()->comment('审核人ID');
            $table->timestamp('audit_time')->nullable()->comment('审核时间');
            $table->string('audit_result', 20)->nullable()->comment('审核结果');
            $table->string('pay_status', 20)->default('unpaid')->comment('付款状态');
            $table->timestamp('pay_time')->nullable()->comment('付款时间');
            $table->string('pay_method', 50)->nullable()->comment('付款方式');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->timestamps();
        });

        Schema::create('drug_trace_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->unsignedBigInteger('drug_id')->index()->comment('药品ID');
            $table->unsignedBigInteger('batch_id')->nullable()->index()->comment('批次ID');
            $table->string('trace_code', 128)->comment('药品追溯码');
            $table->string('trace_code_raw', 255)->nullable()->comment('原始扫码内容');
            $table->string('trace_code_standard', 40)->nullable()->comment('追溯码标准');
            $table->string('drug_identification_code', 80)->nullable()->comment('药品标识码');
            $table->string('barcode_69', 80)->nullable()->comment('69商品码');
            $table->string('package_level', 30)->nullable()->comment('包装层级');
            $table->string('parent_trace_code', 128)->nullable()->comment('父级追溯码');
            $table->string('current_status', 30)->default('in_stock')->comment('当前状态');
            $table->unsignedBigInteger('patient_id')->nullable()->comment('患者ID');
            $table->unsignedBigInteger('settlement_id')->nullable()->comment('结算ID');
            $table->string('last_upload_status', 30)->default('pending')->comment('最后上传状态');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'trace_code'], 'uniq_clinic_trace_code');
            $table->index(['clinic_id', 'current_status'], 'idx_trace_status');
        });

        Schema::create('drug_trace_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete()->comment('诊所ID');
            $table->unsignedBigInteger('trace_code_id')->nullable()->index()->comment('追溯码ID');
            $table->unsignedBigInteger('drug_id')->index()->comment('药品ID');
            $table->unsignedBigInteger('batch_id')->nullable()->index()->comment('批次ID');
            $table->string('event_type', 30)->comment('事件类型：in/out/return/damage/destroy/transfer/reserve');
            $table->string('related_type', 80)->nullable()->comment('关联单据类型');
            $table->unsignedBigInteger('related_id')->nullable()->comment('关联单据ID');
            $table->string('med_list_codg', 80)->nullable()->comment('医疗目录编码');
            $table->string('fixmedins_hilist_id', 80)->nullable()->comment('机构目录编码');
            $table->decimal('quantity', 12, 4)->default(1)->comment('数量');
            $table->boolean('trdn_flag')->default(false)->comment('拆零标志');
            $table->string('no_trace_reason', 200)->nullable()->comment('无码/无法采集原因');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->timestamp('event_time')->useCurrent()->comment('事件时间');
            $table->timestamps();

            $table->index(['clinic_id', 'event_type', 'event_time'], 'idx_trace_event_type_time');
        });

        Schema::create('integration_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->nullable()->constrained('clinic_infos')->nullOnDelete()->comment('诊所ID');
            $table->string('platform_type', 30)->comment('平台类型');
            $table->string('transaction_code', 50)->comment('交易编码');
            $table->string('biz_no', 120)->nullable()->comment('业务单号');
            $table->string('request_id', 120)->nullable()->comment('请求ID');
            $table->string('idempotency_key', 160)->nullable()->unique()->comment('幂等键');
            $table->string('status', 30)->default('pending')->comment('状态');
            $table->unsignedInteger('retry_count')->default(0)->comment('重试次数');
            $table->timestamp('next_retry_at')->nullable()->comment('下次重试时间');
            $table->timestamp('deadline_at')->nullable()->comment('截止时间');
            $table->timestamps();

            $table->index(['platform_type', 'transaction_code', 'status'], 'idx_integration_job_status');
        });

        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->nullable()->constrained('integration_jobs')->nullOnDelete()->comment('任务ID');
            $table->string('request_id', 120)->nullable()->comment('请求ID');
            $table->json('request_header')->nullable()->comment('请求头');
            $table->longText('request_body_encrypted')->nullable()->comment('加密请求报文');
            $table->longText('response_body_encrypted')->nullable()->comment('加密响应报文');
            $table->unsignedSmallInteger('http_status')->nullable()->comment('HTTP状态码');
            $table->string('platform_code', 80)->nullable()->comment('平台错误码');
            $table->string('platform_msg', 500)->nullable()->comment('平台消息');
            $table->string('sign_cert_sn', 120)->nullable()->comment('签名证书序列号');
            $table->unsignedInteger('elapsed_ms')->nullable()->comment('耗时毫秒');
            $table->timestamps();

            $table->index(['request_id']);
            $table->index(['platform_code']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'med_list_codg', fn () => $table->string('med_list_codg', 80)->nullable()->index()->comment('医疗目录编码'));
            $this->addColumnIfMissing($table, 'nat_drug_no', fn () => $table->string('nat_drug_no', 80)->nullable()->comment('国家药品编号'));
            $this->addColumnIfMissing($table, 'drugstdcode', fn () => $table->string('drugstdcode', 80)->nullable()->comment('药品本位码'));
            $this->addColumnIfMissing($table, 'min_pacunt', fn () => $table->string('min_pacunt', 30)->nullable()->comment('最小包装单位'));
            $this->addColumnIfMissing($table, 'min_pac_cnt', fn () => $table->decimal('min_pac_cnt', 12, 4)->nullable()->comment('最小包装数量'));
            $this->addColumnIfMissing($table, 'min_prepunt', fn () => $table->string('min_prepunt', 30)->nullable()->comment('最小制剂单位'));
            $this->addColumnIfMissing($table, 'source_version', fn () => $table->string('source_version', 80)->nullable()->comment('目录版本'));
        });

        Schema::table('drug_infos', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'fixmedins_hilist_id', fn () => $table->string('fixmedins_hilist_id', 80)->nullable()->index()->comment('定点机构目录编码'));
            $this->addColumnIfMissing($table, 'med_list_codg', fn () => $table->string('med_list_codg', 80)->nullable()->index()->comment('医疗目录编码'));
            $this->addColumnIfMissing($table, 'rx_flag', fn () => $table->boolean('rx_flag')->default(false)->comment('处方药标志'));
            $this->addColumnIfMissing($table, 'vali_flag', fn () => $table->boolean('vali_flag')->default(true)->comment('有效标志'));
            $this->addColumnIfMissing($table, 'allow_insurance', fn () => $table->boolean('allow_insurance')->default(false)->comment('允许医保结算'));
            $this->addColumnIfMissing($table, 'allow_trace', fn () => $table->boolean('allow_trace')->default(true)->comment('需要追溯码'));
            $this->addColumnIfMissing($table, 'last_inventory_sync_at', fn () => $table->timestamp('last_inventory_sync_at')->nullable()->comment('医保库存最后同步时间'));
            $this->addColumnIfMissing($table, 'inventory_sync_status', fn () => $table->string('inventory_sync_status', 30)->default('pending')->comment('医保库存同步状态'));
        });

        Schema::table('drug_batches', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'manu_lotnum', fn () => $table->string('manu_lotnum', 80)->nullable()->comment('生产批号'));
            $this->addColumnIfMissing($table, 'available_quantity', fn () => $table->decimal('available_quantity', 12, 4)->default(0)->comment('可用库存'));
            $this->addColumnIfMissing($table, 'frozen_quantity', fn () => $table->decimal('frozen_quantity', 12, 4)->default(0)->comment('冻结库存'));
            $this->addColumnIfMissing($table, 'shelf_loc', fn () => $table->string('shelf_loc', 80)->nullable()->comment('货架位号'));
            $this->addColumnIfMissing($table, 'gsp_status', fn () => $table->string('gsp_status', 30)->default('normal')->comment('GSP状态'));
        });

        Schema::table('prescription_orders', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'hi_rxno', fn () => $table->string('hi_rxno', 120)->nullable()->index()->comment('医保处方编号'));
            $this->addColumnIfMissing($table, 'rx_chk_biz_sn', fn () => $table->string('rx_chk_biz_sn', 120)->nullable()->comment('处方审核业务流水号'));
            $this->addColumnIfMissing($table, 'rx_trace_code', fn () => $table->string('rx_trace_code', 120)->nullable()->comment('电子处方追溯码'));
            $this->addColumnIfMissing($table, 'rx_sign_verify_sn', fn () => $table->string('rx_sign_verify_sn', 120)->nullable()->comment('处方签名验签流水号'));
        });

        Schema::table('drug_out_stocks', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'rtal_docno', fn () => $table->string('rtal_docno', 120)->nullable()->comment('零售单据号'));
            $this->addColumnIfMissing($table, 'stoout_no', fn () => $table->string('stoout_no', 120)->nullable()->comment('销售出库单据号'));
            $this->addColumnIfMissing($table, 'med_list_codg', fn () => $table->string('med_list_codg', 80)->nullable()->index()->comment('医疗目录编码'));
            $this->addColumnIfMissing($table, 'fixmedins_hilist_id', fn () => $table->string('fixmedins_hilist_id', 80)->nullable()->comment('机构目录编码'));
            $this->addColumnIfMissing($table, 'drug_trace_codg', fn () => $table->string('drug_trace_codg', 128)->nullable()->comment('药品追溯码'));
            $this->addColumnIfMissing($table, 'drug_totlcnt_emp', fn () => $table->string('drug_totlcnt_emp', 30)->nullable()->comment('库存包装单位'));
            $this->addColumnIfMissing($table, 'upload_status', fn () => $table->string('upload_status', 30)->default('pending')->comment('监管上传状态'));
        });

        Schema::table('drug_in_stocks', function (Blueprint $table) {
            $this->addColumnIfMissing($table, 'supplier_id', fn () => $table->unsignedBigInteger('supplier_id')->nullable()->index()->comment('供应商ID'));
            $this->addColumnIfMissing($table, 'trace_upload_status', fn () => $table->string('trace_upload_status', 30)->default('pending')->comment('入库追溯上传状态'));
        });

        if (Schema::hasColumn('drug_batches', 'available_quantity')) {
            DB::statement('UPDATE drug_batches SET available_quantity = quantity WHERE available_quantity = 0');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('integration_jobs');
        Schema::dropIfExists('drug_trace_events');
        Schema::dropIfExists('drug_trace_codes');
        Schema::dropIfExists('supplier_settlements');
        Schema::dropIfExists('supplier_settlement_applies');
        Schema::dropIfExists('supplier_qualifications');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('medicine_insurance_rules');
        Schema::dropIfExists('interface_mappings');
        Schema::dropIfExists('regulatory_platform_configs');
    }

    private function addColumnIfMissing(Blueprint $table, string $column, callable $callback): void
    {
        if (!Schema::hasColumn($table->getTable(), $column)) {
            $callback();
        }
    }
};
