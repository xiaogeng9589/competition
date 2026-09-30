<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->tinyInteger('status')->default(1)->after('discount_reason')
                ->comment('付款状态：1-待付款 2-已付款 3-欠费');
            $table->timestamp('paid_at')->nullable()->after('status')
                ->comment('付款时间');
        });
    }

    public function down(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropColumn(['status', 'paid_at']);
        });
    }
};
