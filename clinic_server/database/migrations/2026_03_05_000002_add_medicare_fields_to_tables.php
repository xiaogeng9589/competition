<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // drug_infos 新增医保编码和医保类别
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->string('medicare_code', 30)->nullable()->after('code')->comment('国家医保药品编码（本位码）');
            $table->string('medicare_type', 5)->nullable()->after('medicare_code')->comment('医保类别：A甲/B乙/C丙(自费)');
        });

        // prescription_drug_items 新增医保类别快照
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->string('medicare_type', 5)->nullable()->after('amount')->comment('开方时记录的医保类别（快照）');
        });

        // settlement_records 新增医保交易字段
        Schema::table('settlement_records', function (Blueprint $table) {
            $table->string('medicare_trans_id', 64)->nullable()->after('pay_no')->comment('医保交易流水号');
            $table->decimal('fund_pay', 10, 2)->default(0)->after('medicare_trans_id')->comment('统筹基金支付金额');
            $table->decimal('acct_pay', 10, 2)->default(0)->after('fund_pay')->comment('个人账户支付金额');
            $table->decimal('cash_pay', 10, 2)->default(0)->after('acct_pay')->comment('现金自费金额');
            $table->json('pre_settle_info')->nullable()->after('cash_pay')->comment('预结算返回的原始明细JSON');
        });
    }

    public function down(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->dropColumn(['medicare_code', 'medicare_type']);
        });

        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->dropColumn(['medicare_type']);
        });

        Schema::table('settlement_records', function (Blueprint $table) {
            $table->dropColumn(['medicare_trans_id', 'fund_pay', 'acct_pay', 'cash_pay', 'pre_settle_info']);
        });
    }
};
