<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->string('reviewer_name')->nullable();
            $table->string('reviewer_username')->nullable();
            $table->string('reviewer_role_name')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->dropColumn(['reviewer_id', 'reviewer_name', 'reviewer_username', 'reviewer_role_name', 'reviewed_at']);
        });
    }
};
