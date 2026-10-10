<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->json('record_format')->nullable()->comment('病历格式选项与扩展项目');
        });
    }

    public function down(): void
    {
        Schema::table('patient_visit_records', function (Blueprint $table) {
            $table->dropColumn('record_format');
        });
    }
};
