<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('idempotency_key', 160)->nullable()->after('status')->comment('创建幂等键');
            $table->unique(['clinic_id', 'idempotency_key'], 'uniq_supplier_idempotency');
        });
        Schema::table('supplier_settlement_applies', function (Blueprint $table) {
            $table->string('idempotency_key', 160)->nullable()->after('settlement_no')->comment('创建幂等键');
            $table->unique(['clinic_id', 'idempotency_key'], 'uniq_supplier_settlement_idempotency');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_settlement_applies', function (Blueprint $table) {
            $table->dropUnique('uniq_supplier_settlement_idempotency');
            $table->dropColumn('idempotency_key');
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique('uniq_supplier_idempotency');
            $table->dropColumn('idempotency_key');
        });
    }
};
