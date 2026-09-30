<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('clinic_service_items')) {
            Schema::create('clinic_service_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('clinic_id')->constrained('clinic_infos');
                $table->string('name', 80);
                $table->string('type', 20);
                $table->decimal('price', 10, 2);
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->boolean('enabled')->default(true);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['clinic_id', 'enabled']);
            });
        }
        Schema::table('clinic_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('clinic_settings', 'receipt_title')) {
                $table->string('receipt_title', 80)->nullable();
            }
            if (! Schema::hasColumn('clinic_settings', 'receipt_footer')) {
                $table->string('receipt_footer', 200)->nullable();
            }
            if (! Schema::hasColumn('clinic_settings', 'receipt_paper')) {
                $table->string('receipt_paper', 10)->default('80mm');
            }
        });
        if (! Schema::hasColumn('fee_items', 'service_item_id')) {
            Schema::table('fee_items', function (Blueprint $table) {
                $table->foreignId('service_item_id')->nullable()->constrained('clinic_service_items')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_service_items');
        // Older installations may already have receipt columns.
    }
};
