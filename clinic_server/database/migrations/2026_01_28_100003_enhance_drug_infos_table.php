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
        Schema::table('drug_infos', function (Blueprint $table) {
            // 添加分类关联
            if (!Schema::hasColumn('drug_infos', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('clinic_id')->comment('药品分类ID');
            }
            // 添加药品编码
            if (!Schema::hasColumn('drug_infos', 'code')) {
                $table->string('code', 50)->nullable()->after('category_id')->comment('药品编码');
            }
            // 添加通用名
            if (!Schema::hasColumn('drug_infos', 'generic_name')) {
                $table->string('generic_name', 100)->nullable()->after('name')->comment('通用名');
            }
            // 添加单位
            if (!Schema::hasColumn('drug_infos', 'unit')) {
                $table->string('unit', 20)->default('盒')->after('spec')->comment('单位');
            }
            // 添加最小库存预警
            if (!Schema::hasColumn('drug_infos', 'min_stock')) {
                $table->decimal('min_stock', 10, 2)->default(0)->after('warning_stock')->comment('最小库存');
            }
            // 添加最大库存预警
            if (!Schema::hasColumn('drug_infos', 'max_stock')) {
                $table->decimal('max_stock', 10, 2)->default(0)->after('min_stock')->comment('最大库存');
            }
            
            // 索引检查比较复杂，这里简单处理，如果已经存在则忽略错误（Laravel 可能会抛出异常）
            // $table->index(['clinic_id', 'category_id', 'status']);
            // $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'category_id', 'status']);
            $table->dropIndex(['code']);
            $table->dropColumn(['category_id', 'code', 'generic_name', 'unit', 'min_stock', 'max_stock']);
        });
    }
};
