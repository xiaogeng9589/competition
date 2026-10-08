<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('execution_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('clinic_id');
            $t->unsignedBigInteger('patient_id');
            $t->unsignedBigInteger('visit_id')->nullable();
            $t->string('no')->unique();
            $t->string('diagnosis', 500)->nullable();
            $t->string('source', 30)->default('门诊');
            $t->unsignedBigInteger('creator_id');
            $t->string('creator_name');
            $t->string('creator_username');
            $t->string('creator_role_name')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['clinic_id', 'created_at']);
        });
        Schema::create('execution_order_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedBigInteger('service_item_id');
            $t->string('name');
            $t->unsignedSmallInteger('total_times');
            $t->unsignedSmallInteger('executed_times')->default(0);
            $t->string('remark', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('execution_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('clinic_id');
            $t->unsignedBigInteger('order_id')->index();
            $t->uuid('request_key');
            $t->json('items');
            $t->unsignedBigInteger('operator_id');
            $t->string('operator_name');
            $t->string('operator_username');
            $t->string('operator_role_name')->nullable();
            $t->string('remark', 500)->nullable();
            $t->timestamps();
            $t->unique(['clinic_id', 'request_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('execution_records');
        Schema::dropIfExists('execution_order_items');
        Schema::dropIfExists('execution_orders');
    }
};
