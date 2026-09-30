<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->unsignedBigInteger('medicine_id')->nullable()->after('clinic_id')->comment('关联药品档案ID');
            $table->index(['clinic_id', 'medicine_id']);
        });
    }

    public function down(): void
    {
        Schema::table('drug_infos', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'medicine_id']);
            $table->dropColumn('medicine_id');
        });
    }
};
