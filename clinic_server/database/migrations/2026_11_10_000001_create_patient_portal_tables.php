<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_portal_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id')->unique();
            $table->string('username')->unique();
            $table->string('password');
            $table->timestamps();
        });
        Schema::create('patient_portal_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id')->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
        });
        Schema::create('patient_portal_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->string('kind', 30);
            $table->string('title', 120);
            $table->text('content');
            $table->string('status', 30)->default('pending');
            $table->date('visit_date')->nullable();
            $table->string('period', 20)->nullable();
            $table->text('reply')->nullable();
            $table->unsignedBigInteger('replied_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['clinic_id', 'patient_id', 'kind']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('patient_portal_items');
        Schema::dropIfExists('patient_portal_sessions');
        Schema::dropIfExists('patient_portal_accounts');
    }
};
