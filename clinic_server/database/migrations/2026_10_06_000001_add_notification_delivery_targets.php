<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('target_type', 20)->nullable();
            $table->text('target_label')->nullable();
            $table->unsignedInteger('recipient_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', fn (Blueprint $table) => $table->dropColumn(['target_type', 'target_label', 'recipient_count']));
    }
};
