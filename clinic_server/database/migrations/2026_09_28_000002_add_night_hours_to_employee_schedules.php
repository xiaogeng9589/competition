<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['employee_week_schedules', 'employee_temp_schedules'] as $tableName) {
            foreach (['night_start', 'night_end'] as $column) {
                if (! Schema::hasColumn($tableName, $column)) {
                    Schema::table($tableName, function (Blueprint $table) use ($column) {
                        $table->time($column)->nullable();
                    });
                }
            }
        }
    }

    public function down(): void
    {
        // Existing installations may have had these columns before this migration.
    }
};
