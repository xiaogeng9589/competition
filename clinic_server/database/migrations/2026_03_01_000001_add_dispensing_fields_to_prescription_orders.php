<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('dispenser_id')->nullable()->after('invalid_reason')->comment('调配人/发药人ID');
            $table->dateTime('dispense_time')->nullable()->after('dispenser_id')->comment('发药时间');
            $table->string('dispense_remark', 500)->nullable()->after('dispense_time')->comment('调配/发药备注');
        });
    }

    public function down(): void
    {
        Schema::table('prescription_orders', function (Blueprint $table) {
            $table->dropColumn(['dispenser_id', 'dispense_time', 'dispense_remark']);
        });
    }
};
