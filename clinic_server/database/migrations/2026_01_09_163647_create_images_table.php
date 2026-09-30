<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id()->comment('图片唯一标识');
            $table->string('name', 100)->comment('图片名称');
            $table->string('path', 500)->comment('图片存储路径');
            $table->string('url', 500)->comment('图片访问URL');
            $table->integer('size')->comment('图片大小（字节）');
            $table->string('mime_type', 50)->comment('MIME类型');
            $table->integer('creator_id')->nullable()->comment('上传者用户ID');
            $table->boolean('is_default')->default(false)->comment('是否为默认头像');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
