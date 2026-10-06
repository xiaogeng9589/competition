<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_clinics', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->constrained('clinic_departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_clinics', fn (Blueprint $table) => $table->dropConstrainedForeignId('department_id'));
    }
};
