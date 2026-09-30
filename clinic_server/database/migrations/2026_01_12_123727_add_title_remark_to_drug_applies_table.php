<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('drug_applies', function (Blueprint $table) {
            $table->string('title', 100)->nullable()->after('applicant_id')->comment('申请标题');
            $table->text('remark')->nullable()->after('title')->comment('申请备注');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_applies', function (Blueprint $table) {
            $table->dropColumn(['title', 'remark']);
        });
    }
};
