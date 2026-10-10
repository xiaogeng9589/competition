<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->boolean('is_held')->default(false)->comment('暂挂收费单，保留应收与库存预占');
        });
    }

    public function down(): void
    {
        Schema::table('fee_items', fn (Blueprint $table) => $table->dropColumn('is_held'));
    }
};
