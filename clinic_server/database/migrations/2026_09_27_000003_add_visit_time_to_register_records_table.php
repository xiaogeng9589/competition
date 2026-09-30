<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('register_records', 'visit_time')) {
            return;
        }

        Schema::table('register_records', function (Blueprint $table) {
            $table->time('visit_time')->nullable()->after('time_period')->comment('预约就诊时间');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('register_records', 'visit_time')) {
            return;
        }

        Schema::table('register_records', function (Blueprint $table) {
            $table->dropColumn('visit_time');
        });
    }
};
