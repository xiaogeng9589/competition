<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->string('booking_mode', 16)->default('period');
            $table->unsignedSmallInteger('booking_interval')->default(30);
            $table->boolean('booking_enabled')->default(true);
            $table->unsignedSmallInteger('release_days')->default(3);
            $table->string('release_time', 5)->default('23:00');
            $table->unsignedSmallInteger('expiry_minutes')->default(15);
            $table->boolean('onsite_checkin')->default(false);
            $table->json('intake_fields')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn([
                'booking_mode', 'booking_interval', 'booking_enabled', 'release_days',
                'release_time', 'expiry_minutes', 'onsite_checkin', 'intake_fields',
            ]);
        });
    }
};
