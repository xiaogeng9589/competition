<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clinic_infos', function (Blueprint $table) {
            // ========== 基础信息 ==========
            $table->string('short_name', 50)->nullable()->after('name')
                ->comment('诊所简称');
            $table->string('clinic_code', 50)->nullable()->unique()->after('short_name')
                ->comment('诊所编码（系统自动生成）');
            $table->tinyInteger('clinic_type')->default(1)->after('clinic_code')
                ->comment('诊所类型：1-综合诊所 2-中医诊所 3-中西医结合 4-口腔诊所 5-美容诊所 6-社区卫生服务站 7-其他');
            $table->tinyInteger('clinic_level')->nullable()->after('clinic_type')
                ->comment('诊所等级：1-一级 2-二级 3-未定级');
            $table->tinyInteger('nature')->default(2)->after('clinic_level')
                ->comment('机构性质：1-公立 2-民营 3-中外合资');
            $table->date('founded_date')->nullable()->after('nature')
                ->comment('成立日期');

            // ========== 地址拆分 ==========
            $table->string('province', 20)->nullable()->after('founded_date')
                ->comment('省份');
            $table->string('city', 20)->nullable()->after('province')
                ->comment('城市');
            $table->string('district', 20)->nullable()->after('city')
                ->comment('区/县');
            $table->decimal('longitude', 10, 7)->nullable()->after('address')
                ->comment('经度');
            $table->decimal('latitude', 10, 7)->nullable()->after('longitude')
                ->comment('纬度');

            // ========== 联系信息 ==========
            $table->string('emergency_phone', 20)->nullable()->after('phone')
                ->comment('急诊电话');
            $table->string('email', 100)->nullable()->after('emergency_phone')
                ->comment('电子邮箱');
            $table->string('website', 200)->nullable()->after('email')
                ->comment('官方网站');

            // ========== 负责人信息 ==========
            $table->string('principal_name', 50)->nullable()->after('principal_id')
                ->comment('负责人姓名');
            $table->string('principal_phone', 20)->nullable()->after('principal_name')
                ->comment('负责人手机号');
            $table->string('principal_id_card', 18)->nullable()->after('principal_phone')
                ->comment('负责人身份证号');

            // ========== 营业信息 ==========
            $table->integer('bed_count')->nullable()->after('scope')
                ->comment('床位数');
            $table->decimal('area', 10, 2)->nullable()->after('bed_count')
                ->comment('经营面积（㎡）');
            $table->text('description')->nullable()->after('hours')
                ->comment('诊所简介');
            $table->string('logo', 500)->nullable()->after('description')
                ->comment('诊所Logo图片URL');

            // ========== 资质证照 ==========
            $table->string('license_image', 500)->nullable()->after('license')
                ->comment('营业执照照片URL');
            $table->date('license_expire_date')->nullable()->after('license_image')
                ->comment('营业执照到期日');

            $table->string('medical_license_no', 50)->nullable()->after('license_expire_date')
                ->comment('医疗机构执业许可证号');
            $table->string('medical_license_image', 500)->nullable()->after('medical_license_no')
                ->comment('医疗机构执业许可证照片URL');
            $table->date('medical_license_expire_date')->nullable()->after('medical_license_image')
                ->comment('医疗机构执业许可证有效期至');

            $table->string('medical_institution_code', 50)->nullable()->after('medical_license_expire_date')
                ->comment('医疗机构代码');
            $table->string('unified_social_credit_code', 18)->nullable()->after('medical_institution_code')
                ->comment('统一社会信用代码');
            $table->string('tax_registration_no', 30)->nullable()->after('unified_social_credit_code')
                ->comment('税务登记号');
            $table->string('health_permit_no', 50)->nullable()->after('tax_registration_no')
                ->comment('卫生许可证号');
            $table->string('health_permit_image', 500)->nullable()->after('health_permit_no')
                ->comment('卫生许可证照片URL');
            $table->string('radiation_permit_no', 50)->nullable()->after('health_permit_image')
                ->comment('放射诊疗许可证号');
            $table->string('radiation_permit_image', 500)->nullable()->after('radiation_permit_no')
                ->comment('放射诊疗许可证照片URL');

            // ========== 审核流程 ==========
            $table->tinyInteger('audit_status')->default(0)->after('status')
                ->comment('审核状态：0-未审核 1-初审通过 2-复审通过 3-审核驳回');
            $table->bigInteger('audit_user_id')->nullable()->after('audit_status')
                ->comment('审核人ID');
            $table->string('audit_user_name', 50)->nullable()->after('audit_user_id')
                ->comment('审核人姓名');
            $table->dateTime('audit_time')->nullable()->after('audit_user_name')
                ->comment('审核时间');
            $table->string('audit_remark', 500)->nullable()->after('audit_time')
                ->comment('审核备注/驳回原因');
            $table->dateTime('submitted_at')->nullable()->after('audit_remark')
                ->comment('提交审核时间');
        });

        // 更新 status 字段注释和默认值
        DB::statement("ALTER TABLE clinic_infos MODIFY COLUMN status TINYINT NOT NULL DEFAULT 0 COMMENT '状态：0-待提交 1-待审核 2-审核中 3-已通过 4-已驳回 5-已停用 6-已注销'");

        // 为已有数据设置 status=3（已通过），保证兼容
        DB::statement("UPDATE clinic_infos SET status = 3 WHERE status = 1");

        // 为已有数据生成 clinic_code
        $clinics = DB::table('clinic_infos')->get();
        foreach ($clinics as $clinic) {
            $code = 'CL' . date('Ym', strtotime($clinic->created_at)) . str_pad($clinic->id, 4, '0', STR_PAD_LEFT);
            DB::table('clinic_infos')->where('id', $clinic->id)->update(['clinic_code' => $code]);
        }
    }

    public function down(): void
    {
        // 恢复 status 字段
        DB::statement("UPDATE clinic_infos SET status = 1 WHERE status = 3");
        DB::statement("ALTER TABLE clinic_infos MODIFY COLUMN status TINYINT NOT NULL DEFAULT 1 COMMENT '诊所状态：1-启用 / 0-停用'");

        Schema::table('clinic_infos', function (Blueprint $table) {
            $table->dropColumn([
                'short_name',
                'clinic_code',
                'clinic_type',
                'clinic_level',
                'nature',
                'founded_date',
                'province',
                'city',
                'district',
                'longitude',
                'latitude',
                'emergency_phone',
                'email',
                'website',
                'principal_name',
                'principal_phone',
                'principal_id_card',
                'bed_count',
                'area',
                'description',
                'logo',
                'license_image',
                'license_expire_date',
                'medical_license_no',
                'medical_license_image',
                'medical_license_expire_date',
                'medical_institution_code',
                'unified_social_credit_code',
                'tax_registration_no',
                'health_permit_no',
                'health_permit_image',
                'radiation_permit_no',
                'radiation_permit_image',
                'audit_status',
                'audit_user_id',
                'audit_user_name',
                'audit_time',
                'audit_remark',
                'submitted_at',
            ]);
        });
    }
};
