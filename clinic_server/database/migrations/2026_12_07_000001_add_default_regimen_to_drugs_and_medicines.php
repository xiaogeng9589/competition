<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (! Schema::hasColumn('medicines', 'default_usage')) {
                $table->string('default_usage', 50)->nullable()->after('dosage_unit')->comment('说明书默认用法');
            }
            if (! Schema::hasColumn('medicines', 'default_dosage')) {
                $table->string('default_dosage', 30)->nullable()->after('default_usage')->comment('说明书默认单次剂量');
            }
            if (! Schema::hasColumn('medicines', 'default_dosage_unit')) {
                $table->string('default_dosage_unit', 20)->nullable()->after('default_dosage')->comment('说明书默认剂量单位');
            }
            if (! Schema::hasColumn('medicines', 'default_frequency')) {
                $table->string('default_frequency', 50)->nullable()->after('default_dosage_unit')->comment('说明书默认频次');
            }
            if (! Schema::hasColumn('medicines', 'default_days')) {
                $table->unsignedSmallInteger('default_days')->nullable()->after('default_frequency')->comment('说明书默认疗程天数');
            }
            if (! Schema::hasColumn('medicines', 'default_remark')) {
                $table->string('default_remark', 200)->nullable()->after('default_days')->comment('说明书默认用药提示');
            }
        });

        Schema::table('drug_infos', function (Blueprint $table) {
            if (! Schema::hasColumn('drug_infos', 'usage')) {
                $table->string('usage', 50)->nullable()->after('min_pack_unit')->comment('说明书默认用法');
            }
            if (! Schema::hasColumn('drug_infos', 'dosage')) {
                $table->string('dosage', 30)->nullable()->after('usage')->comment('说明书默认单次剂量');
            }
            if (! Schema::hasColumn('drug_infos', 'dosage_unit')) {
                $table->string('dosage_unit', 20)->nullable()->after('dosage')->comment('说明书默认剂量单位');
            }
            if (! Schema::hasColumn('drug_infos', 'frequency')) {
                $table->string('frequency', 50)->nullable()->after('dosage_unit')->comment('说明书默认频次');
            }
            if (! Schema::hasColumn('drug_infos', 'default_days')) {
                $table->unsignedSmallInteger('default_days')->nullable()->after('frequency')->comment('说明书默认疗程天数');
            }
            if (! Schema::hasColumn('drug_infos', 'remark')) {
                $table->string('remark', 200)->nullable()->after('default_days')->comment('说明书默认用药提示');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['default_usage', 'default_dosage', 'default_dosage_unit', 'default_frequency', 'default_days', 'default_remark'],
                fn (string $col) => Schema::hasColumn('medicines', $col)
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('drug_infos', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['usage', 'dosage', 'dosage_unit', 'frequency', 'default_days', 'remark'],
                fn (string $col) => Schema::hasColumn('drug_infos', $col)
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
