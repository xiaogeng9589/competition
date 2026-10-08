<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_infos', fn (Blueprint $table) => $table->json('family_members')->nullable());
    }

    public function down(): void
    {
        Schema::table('patient_infos', fn (Blueprint $table) => $table->dropColumn('family_members'));
    }
};
