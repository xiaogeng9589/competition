<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('group_no')->nullable();
            $table->string('usage', 50)->nullable();
            $table->string('dosage_unit', 20)->nullable();
            $table->string('remark', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_drug_items', function (Blueprint $table) {
            $table->dropColumn(['group_no', 'usage', 'dosage_unit', 'remark']);
        });
    }
};
