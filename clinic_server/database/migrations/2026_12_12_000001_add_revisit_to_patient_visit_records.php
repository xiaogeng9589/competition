<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_visit_records', fn (Blueprint $table) => $table->json('revisit')->nullable());
    }

    public function down(): void
    {
        Schema::table('patient_visit_records', fn (Blueprint $table) => $table->dropColumn('revisit'));
    }
};
