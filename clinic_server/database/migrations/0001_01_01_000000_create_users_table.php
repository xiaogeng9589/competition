<?php
// database/migrations/[timestamp]_create_users_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id()->comment('用户唯一标识');
            $table->unsignedBigInteger('clinic_id')->nullable()->index()->comment('所属诊所 ID（超级管理员为 NULL）');
            $table->unsignedBigInteger('role_id')->index()->comment('关联角色表');
            $table->string('username', 50)->unique()->comment('登录账号（唯一）');
            $table->string('real_name', 50)->comment('真实姓名（如 "张三"）');
            $table->string('password', 100)->comment('登录密码（MD5/SHA256 加密）');
            $table->string('phone', 20)->nullable()->comment('联系电话');
            $table->tinyInteger('gender')->default(0)->comment('性别：0-未知，1-男，2-女');
            $table->integer('creator_id')->nullable()->comment('创建者用户 ID');
            $table->string('avatar')->nullable()->comment('头像 URL');
            $table->tinyInteger('status')->default(1)->comment('账号状态：1-启用 / 0-禁用');
            $table->dateTime('last_login_time')->nullable()->comment('最后登录时间');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
