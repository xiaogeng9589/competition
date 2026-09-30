<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->json('prescription_editor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->dropColumn('prescription_editor');
        });
    }
};
