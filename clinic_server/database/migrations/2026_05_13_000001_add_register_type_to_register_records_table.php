<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            if (!Schema::hasColumn('register_records', 'register_type')) {
                $table->string('register_type', 20)->default('register')->after('type')->comment('挂号类型：register=挂号, appointment=预约');
            }
        });
    }

    public function down(): void
    {
        Schema::table('register_records', function (Blueprint $table) {
            if (Schema::hasColumn('register_records', 'register_type')) {
                $table->dropColumn('register_type');
            }
        });
    }
};
