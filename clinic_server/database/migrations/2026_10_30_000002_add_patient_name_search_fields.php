<?php

use App\Services\PatientNameSearchService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_infos', function (Blueprint $table) {
            $table->string('name_pinyin', 500)->default('');
            $table->string('name_initials', 100)->default('');
        });

        // 包含软删除档案，恢复后仍能使用拼音检索。
        DB::table('patient_infos')->select(['id', 'name'])->orderBy('id')
            ->chunkById(500, function ($patients) {
                foreach ($patients as $patient) {
                    DB::table('patient_infos')->where('id', $patient->id)
                        ->update(PatientNameSearchService::keys($patient->name));
                }
            });
    }

    public function down(): void
    {
        Schema::table('patient_infos', function (Blueprint $table) {
            $table->dropColumn(['name_pinyin', 'name_initials']);
        });
    }
};
