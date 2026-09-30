<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id()->comment('权限唯一标识');
                $table->string('name', 50)->comment('权限名称');
                $table->string('code', 100)->unique()->comment('权限编码');
                $table->bigInteger('parent_id')->default(0)->comment('父级权限 ID，0 表示顶级');
                $table->tinyInteger('type')->comment('权限类型：1 菜单，2 按钮权限');
                $table->softDeletes()->comment('软删除时间');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->id()->comment('角色权限关联唯一标识');
                $table->integer('clinic_id')->comment('诊所 ID，0 表示系统级默认上下文');
                $table->unsignedBigInteger('role_id')->index()->comment('角色 ID');
                $table->unsignedBigInteger('perm_id')->index()->comment('权限 ID');
                $table->softDeletes()->comment('软删除时间');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};
