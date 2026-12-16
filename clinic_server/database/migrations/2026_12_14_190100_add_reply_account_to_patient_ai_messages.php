<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_portal_ai_messages', function (Blueprint $table) {
            // 展示归属账号；实际回复来源始终由 sender_type 区分。
            $table->unsignedBigInteger('reply_account_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('patient_portal_ai_messages', function (Blueprint $table) {
            $table->dropColumn('reply_account_id');
        });
    }
};
