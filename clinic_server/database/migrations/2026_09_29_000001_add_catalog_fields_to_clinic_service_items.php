<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clinic_service_items', function (Blueprint $table) {
            $table->string('category', 20)->default('诊查费')->after('type');
            $table->json('package_items')->nullable()->after('category');
            $table->index(['clinic_id', 'category']);
        });

        DB::table('clinic_service_items')->where('type', '检查费')->update(['category' => '检查']);
        DB::table('clinic_service_items')->where('type', '护理费')->update(['category' => '治疗理疗']);
    }

    public function down(): void
    {
        Schema::table('clinic_service_items', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'category']);
            $table->dropColumn(['category', 'package_items']);
        });
    }
};
