<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicare_configs', function (Blueprint $table) {
            $table->id()->comment('配置ID');
            $table->unsignedBigInteger('clinic_id')->comment('所属诊所');
            $table->tinyInteger('is_enabled')->default(0)->comment('是否启用医保：0否 1是');

            // 服务商信息
            $table->string('sp_appid', 32)->nullable()->comment('服务商APPID');
            $table->string('sp_mchid', 32)->nullable()->comment('服务商商户号');

            // 子商户信息（诊所）
            $table->string('sub_appid', 32)->nullable()->comment('子商户APPID（可选）');
            $table->string('sub_mchid', 32)->nullable()->comment('子商户号');

            // 安全配置
            $table->string('api_key_v3', 64)->nullable()->comment('APIv3密钥');
            $table->string('serial_no', 64)->nullable()->comment('商户证书序列号');
            $table->text('private_key')->nullable()->comment('商户私钥(PEM)');

            // 医保机构信息
            $table->string('fixmedins_code', 50)->nullable()->comment('定点医疗机构编码');
            $table->string('insuplc_admdvs', 10)->nullable()->comment('医保区划代码');
            $table->string('medicare_org_id', 50)->nullable()->comment('医保机构号');

            // 其他设置
            $table->string('notify_url', 255)->nullable()->comment('支付回调通知URL');
            $table->string('env', 10)->default('sandbox')->comment('环境：sandbox/production');

            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();

            $table->foreign('clinic_id')->references('id')->on('clinic_infos')->onDelete('cascade');
            $table->unique('clinic_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicare_configs');
    }
};
