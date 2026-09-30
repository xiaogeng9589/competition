<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_infos', function (Blueprint $table) {
            if (!Schema::hasColumn('patient_infos', 'phone_prefix')) {
                $table->string('phone_prefix', 10)->nullable()->after('phone')->comment('手机号国际区号');
            }
            if (!Schema::hasColumn('patient_infos', 'cert_type')) {
                $table->string('cert_type', 30)->nullable()->after('phone_prefix')->comment('证件类型');
            }
            if (!Schema::hasColumn('patient_infos', 'archive_no')) {
                $table->string('archive_no', 50)->nullable()->after('id_card')->comment('患者档案号');
            }
            if (!Schema::hasColumn('patient_infos', 'source')) {
                $table->string('source', 50)->nullable()->after('archive_no')->comment('患者来源');
            }
            if (!Schema::hasColumn('patient_infos', 'ethnicity')) {
                $table->string('ethnicity', 30)->nullable()->after('source')->comment('民族');
            }
            if (!Schema::hasColumn('patient_infos', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('ethnicity')->comment('婚姻状况');
            }
            if (!Schema::hasColumn('patient_infos', 'height')) {
                $table->decimal('height', 5, 2)->nullable()->after('marital_status')->comment('身高 cm');
            }
            if (!Schema::hasColumn('patient_infos', 'weight')) {
                $table->decimal('weight', 5, 2)->nullable()->after('height')->comment('体重 kg');
            }
            if (!Schema::hasColumn('patient_infos', 'nationality')) {
                $table->string('nationality', 50)->nullable()->after('weight')->comment('国籍');
            }
            if (!Schema::hasColumn('patient_infos', 'category')) {
                $table->string('category', 50)->nullable()->after('nationality')->comment('人群分类');
            }
            if (!Schema::hasColumn('patient_infos', 'occupation')) {
                $table->string('occupation', 50)->nullable()->after('category')->comment('职业');
            }
            if (!Schema::hasColumn('patient_infos', 'email')) {
                $table->string('email', 100)->nullable()->after('occupation')->comment('邮箱');
            }
            if (!Schema::hasColumn('patient_infos', 'work_unit')) {
                $table->string('work_unit', 100)->nullable()->after('email')->comment('工作单位');
            }
            if (!Schema::hasColumn('patient_infos', 'wechat')) {
                $table->string('wechat', 100)->nullable()->after('work_unit')->comment('微信号');
            }
            if (!Schema::hasColumn('patient_infos', 'enterprise_wechat')) {
                $table->string('enterprise_wechat', 100)->nullable()->after('wechat')->comment('企业微信');
            }
            if (!Schema::hasColumn('patient_infos', 'guardian_name')) {
                $table->string('guardian_name', 50)->nullable()->after('enterprise_wechat')->comment('家长姓名');
            }
            if (!Schema::hasColumn('patient_infos', 'arrival')) {
                $table->string('arrival', 50)->nullable()->after('guardian_name')->comment('到店信息');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patient_infos', function (Blueprint $table) {
            $columns = [
                'phone_prefix',
                'cert_type',
                'archive_no',
                'source',
                'ethnicity',
                'marital_status',
                'height',
                'weight',
                'nationality',
                'category',
                'occupation',
                'email',
                'work_unit',
                'wechat',
                'enterprise_wechat',
                'guardian_name',
                'arrival',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('patient_infos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
