<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->string('drop_rate', 50)->nullable();
            $table->string('skin_test', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->dropColumn(['drop_rate', 'skin_test']);
        });
    }
};
