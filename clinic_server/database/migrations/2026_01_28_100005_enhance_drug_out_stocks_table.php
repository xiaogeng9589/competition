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
        Schema::table('drug_out_stocks', function (Blueprint $table) {
            // 添加批次关联
            if (!Schema::hasColumn('drug_out_stocks', 'batch_id')) {
                $table->foreignId('batch_id')->nullable()->after('drug_id')->comment('批次ID');
            }
            // 添加出库单号
            if (!Schema::hasColumn('drug_out_stocks', 'out_no')) {
                $table->string('out_no', 50)->nullable()->after('id')->comment('出库单号');
            }
            // 添加批次号
            if (!Schema::hasColumn('drug_out_stocks', 'batch_no')) {
                $table->string('batch_no', 50)->nullable()->after('batch_id')->comment('批次号');
            }
            // 添加备注
            if (!Schema::hasColumn('drug_out_stocks', 'remark')) {
                $table->text('remark')->nullable()->after('recipient_id')->comment('备注');
            }
            
            // $table->index('out_no');
            // $table->index(['clinic_id', 'out_time']);
            // $table->index('batch_id');
            
            // 添加表注释
            // $table->comment('药品出库记录表');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_out_stocks', function (Blueprint $table) {
            $table->dropIndex(['out_no']);
            $table->dropIndex(['clinic_id', 'out_time']);
            $table->dropIndex(['batch_id']);
            $table->dropColumn(['batch_id', 'out_no', 'batch_no', 'remark']);
        });
    }
};
