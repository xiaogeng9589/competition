<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            $table->boolean('occupies_slot')->default(true)->after('visit_time');
        });
    }

    public function down(): void
    {
        Schema::table('register_records', fn (Blueprint $table) => $table->dropColumn('occupies_slot'));
    }
};
