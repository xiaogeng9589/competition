<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->tinyInteger('allow_split_sale')->default(0)->after('sell_price')->comment('允许拆零销售 0否 1是');
            $table->decimal('split_price', 10, 4)->nullable()->after('allow_split_sale')->comment('拆零单价');
            $table->integer('min_pack_qty')->unsigned()->nullable()->after('split_price')->comment('最小包装数量');
            $table->string('min_pack_unit', 20)->nullable()->after('min_pack_qty')->comment('最小包装单位(片/粒/支)');
        });
    }

    public function down(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->dropColumn(['allow_split_sale', 'split_price', 'min_pack_qty', 'min_pack_unit']);
        });
    }
};
