<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->json('review_staff')->nullable();
            $table->json('dispense_staff')->nullable();
            $table->json('dispense_operator')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_orders', fn (Blueprint $table) => $table->dropColumn(['review_staff', 'dispense_staff', 'dispense_operator']));
    }
};
