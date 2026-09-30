<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 修正批次唯一索引：加入 clinic_id 实现诊所隔离
     */
    public function up(): void
    {
        Schema::table('drug_batches', function (Blueprint $table) {
            // 获取所有索引
            $conn = Schema::getConnection();
            $dbName = $conn->getDatabaseName();
            
            $hasOldIndex = DB::table('information_schema.statistics')
                ->where('TABLE_SCHEMA', $dbName)
                ->where('TABLE_NAME', 'drug_batches')
                ->where('INDEX_NAME', 'unique_drug_batch')
                ->exists();
                
            if ($hasOldIndex) {
                $table->dropUnique('unique_drug_batch');
            }
            
            $hasNewIndex = DB::table('information_schema.statistics')
                ->where('TABLE_SCHEMA', $dbName)
                ->where('TABLE_NAME', 'drug_batches')
                ->where('INDEX_NAME', 'unique_clinic_drug_batch')
                ->exists();
                
            if (!$hasNewIndex) {
                $table->unique(['clinic_id', 'drug_id', 'batch_no', 'expiry_date'], 'unique_clinic_drug_batch');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_batches', function (Blueprint $table) {
            $table->dropUnique('unique_clinic_drug_batch');
            $table->unique(['drug_id', 'batch_no', 'expiry_date'], 'unique_drug_batch');
        });
    }
};
