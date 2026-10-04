<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->boolean('doctor_price_edit')->default(true);
            $table->boolean('cashier_item_price_edit')->default(true);
            $table->boolean('cashier_total_edit')->default(true);
            $table->string('fee_rounding', 20)->default('ceil_yuan');
            $table->boolean('unpaid_auto_close')->default(true);
            $table->unsignedSmallInteger('unpaid_close_hours')->default(24);
            $table->boolean('arrears_enabled')->default(false);
            $table->boolean('refund_return_drugs')->default(true);
        });
        Schema::table('fee_items', function (Blueprint $table) {
            $table->unsignedBigInteger('settlement_id')->nullable()->index();
            $table->decimal('settled_amount', 10, 2)->nullable();
        });
        Schema::table('settlement_records', function (Blueprint $table) {
            $table->json('payment_breakdown')->nullable();
            $table->decimal('rounding_adjustment', 10, 2)->default(0);
        });
    }
    public function down(): void
    {
        Schema::table('settlement_records', fn (Blueprint $table) => $table->dropColumn(['payment_breakdown', 'rounding_adjustment']));
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropIndex(['settlement_id']);
            $table->dropColumn(['settlement_id', 'settled_amount']);
        });
        Schema::table('clinic_settings', fn (Blueprint $table) => $table->dropColumn([
            'doctor_price_edit', 'cashier_item_price_edit', 'cashier_total_edit', 'fee_rounding',
            'unpaid_auto_close', 'unpaid_close_hours', 'arrears_enabled', 'refund_return_drugs',
        ]));
    }
};
