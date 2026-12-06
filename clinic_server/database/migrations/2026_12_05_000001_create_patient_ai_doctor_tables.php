<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('patient_portal_ai_sessions')) {
            Schema::create('patient_portal_ai_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->string('status', 30)->default('ai'); // ai, handoff_pending, human_active, resolved
                $table->boolean('red_card_flag')->default(false);
                $table->string('red_card_reason', 255)->nullable();
                $table->unsignedBigInteger('assigned_staff_id')->nullable();
                $table->string('assigned_staff_name', 60)->nullable();
                $table->unsignedInteger('unread_by_staff')->default(0);
                $table->string('last_message', 255)->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
                $table->unique(['clinic_id', 'patient_id'], 'pp_ai_sessions_clinic_patient_uq');
            });
        }

        if (!Schema::hasTable('patient_portal_ai_messages')) {
            Schema::create('patient_portal_ai_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->string('sender_type', 20); // patient, ai, staff, system
                $table->string('sender_name', 60)->nullable();
                $table->text('content');
                $table->boolean('is_red_card')->default(false);
                $table->string('source_tag', 120)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_portal_ai_messages');
        Schema::dropIfExists('patient_portal_ai_sessions');
    }
};
