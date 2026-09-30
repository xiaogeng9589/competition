<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->unique()->constrained('clinic_infos')->cascadeOnDelete();
            $table->decimal('registration_fee', 10, 2)->default(10);
            $table->unsignedSmallInteger('morning_slots')->default(8);
            $table->unsignedSmallInteger('afternoon_slots')->default(12);
            $table->unsignedSmallInteger('evening_slots')->default(6);
            $table->json('rejection_reasons')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_settings');
    }
};
