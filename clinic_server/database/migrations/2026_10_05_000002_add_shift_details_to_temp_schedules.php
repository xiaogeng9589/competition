<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_temp_schedules', fn (Blueprint $table) => $table->json('shift_details')->nullable());
    }

    public function down(): void
    {
        Schema::table('employee_temp_schedules', fn (Blueprint $table) => $table->dropColumn('shift_details'));
    }
};
