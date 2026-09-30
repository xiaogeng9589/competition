<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('appointment_records', 'fee')) {
            return;
        }

        Schema::table('appointment_records', function (Blueprint $table) {
            $table->decimal('fee', 10, 2)->default(10)->after('appoint_time')->comment('预约费用');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('appointment_records', 'fee')) {
            return;
        }

        Schema::table('appointment_records', function (Blueprint $table) {
            $table->dropColumn('fee');
        });
    }
};
