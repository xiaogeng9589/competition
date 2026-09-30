<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointment_records', function (Blueprint $table) {
            $table->unsignedBigInteger('register_id')->nullable()->after('doctor_id')->comment('关联挂号记录 ID');
            $table->foreign('register_id')->references('id')->on('register_records')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_records', function (Blueprint $table) {
            $table->dropForeign(['register_id']);
            $table->dropColumn('register_id');
        });
    }
};
