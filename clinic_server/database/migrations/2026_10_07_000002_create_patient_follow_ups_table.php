<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->string('title', 100);
            $table->date('scheduled_date');
            $table->string('method', 20);
            $table->text('content');
            $table->string('status', 20)->default('pending');
            $table->text('result')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['clinic_id', 'patient_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_follow_ups');
    }
};
