<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('doctor_schedule_requests')) {
            Schema::create('doctor_schedule_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('clinic_id')->constrained('clinic_infos');
                $table->foreignId('doctor_id')->constrained('users');
                $table->date('schedule_date');
                $table->tinyInteger('status')->default(1)->comment('1出诊,3停诊');
                foreach (['am_start', 'am_end', 'pm_start', 'pm_end', 'night_start', 'night_end'] as $field) {
                    $table->time($field)->nullable();
                }
                $table->string('remark', 255)->nullable();
                $table->string('review_status', 20)->default('pending');
                $table->foreignId('reviewer_id')->nullable()->constrained('users');
                $table->string('review_note', 255)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasIndex('doctor_schedule_requests', 'dsr_clinic_review_date')) {
            Schema::table('doctor_schedule_requests', function (Blueprint $table) {
                $table->index(['clinic_id', 'review_status', 'schedule_date'], 'dsr_clinic_review_date');
            });
        }
        if (! Schema::hasIndex('doctor_schedule_requests', 'dsr_doctor_date')) {
            Schema::table('doctor_schedule_requests', function (Blueprint $table) {
                $table->index(['doctor_id', 'schedule_date'], 'dsr_doctor_date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedule_requests');
    }
};
