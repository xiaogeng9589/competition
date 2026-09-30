<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('register_records', 'visit_kind')) {
            Schema::table('register_records', function (Blueprint $table) {
                $table->string('visit_kind', 20)->default('初诊')->comment('就诊类型：初诊 / 复诊')->after('type');
            });
        }

        if (! Schema::hasColumn('appointment_records', 'visit_kind')) {
            Schema::table('appointment_records', function (Blueprint $table) {
                // appointment_records.type was removed by an earlier migration.
                $table->string('visit_kind', 20)->default('初诊')->comment('就诊类型：初诊 / 复诊')->after('appoint_time');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('register_records', 'visit_kind')) {
            Schema::table('register_records', function (Blueprint $table) {
                $table->dropColumn('visit_kind');
            });
        }

        if (Schema::hasColumn('appointment_records', 'visit_kind')) {
            Schema::table('appointment_records', function (Blueprint $table) {
                $table->dropColumn('visit_kind');
            });
        }
    }
};
