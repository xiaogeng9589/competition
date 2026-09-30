<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointment_records', function (Blueprint $table) {
            if (Schema::hasColumn('appointment_records', 'type')) {
                $table->dropColumn('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('appointment_records', 'type')) {
                $table->string('type', 20)->nullable()->after('register_id')->comment('预约方式');
            }
        });
    }
};
