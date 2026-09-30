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
        Schema::table('drug_in_stocks', function (Blueprint $table) {
            // 添加批次关联
            if (!Schema::hasColumn('drug_in_stocks', 'batch_id')) {
                $table->foreignId('batch_id')->nullable()->after('drug_id')->comment('批次ID');
            }
            // 添加入库单号
            if (!Schema::hasColumn('drug_in_stocks', 'in_no')) {
                $table->string('in_no', 50)->nullable()->after('id')->comment('入库单号');
            }
            // 添加生产日期
            if (!Schema::hasColumn('drug_in_stocks', 'production_date')) {
                $table->date('production_date')->nullable()->after('batch_no')->comment('生产日期');
            }
            // 添加供应商
            if (!Schema::hasColumn('drug_in_stocks', 'supplier')) {
                $table->string('supplier', 100)->nullable()->after('manufacturer')->comment('供应商');
            }
            // 添加备注
            if (!Schema::hasColumn('drug_in_stocks', 'remark')) {
                $table->text('remark')->nullable()->after('supplier')->comment('备注');
            }
            
            // $table->index('in_no');
            // $table->index(['clinic_id', 'in_time']);
            
            // 添加表注释
            // $table->comment('药品入库记录表');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_in_stocks', function (Blueprint $table) {
            $table->dropIndex(['in_no']);
            $table->dropIndex(['clinic_id', 'in_time']);
            $table->dropColumn(['batch_id', 'in_no', 'production_date', 'supplier', 'remark']);
        });
    }
};
