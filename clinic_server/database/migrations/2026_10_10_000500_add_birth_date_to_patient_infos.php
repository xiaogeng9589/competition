<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('patient_infos', 'birth_date')) {
            Schema::table('patient_infos', function (Blueprint $table) {
                $table->date('birth_date')->nullable()->after('age_months');
            });
        }
    }

    public function down(): void
    {
        Schema::table('patient_infos', function (Blueprint $table) {
            $table->dropColumn('birth_date');
        });
    }
};
