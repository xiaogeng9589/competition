<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->boolean('is_split_sale')->default(false)->after('amount')->comment('是否拆零销售');
        });
    }

    public function down(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->dropColumn('is_split_sale');
        });
    }
};
