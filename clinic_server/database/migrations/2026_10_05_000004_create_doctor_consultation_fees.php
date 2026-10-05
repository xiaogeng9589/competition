<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->decimal('consultation_fee', 10, 2)->default(0);
        });
        Schema::create('doctor_consultation_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinic_infos')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->string('insurance_code', 64)->nullable();
            $table->timestamps();
            $table->unique(['clinic_id', 'doctor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_consultation_fees');
        Schema::table('clinic_settings', fn (Blueprint $table) => $table->dropColumn('consultation_fee'));
    }
};
