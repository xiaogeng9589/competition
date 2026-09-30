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
        Schema::create('examination_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->comment('诊所ID，null表示全局项目');
            $table->string('name', 100)->comment('项目名称');
            $table->string('code', 50)->nullable()->comment('项目编码');
            $table->enum('type', ['检验', '检查', '影像'])->default('检验')->comment('项目类型');
            $table->string('category', 50)->nullable()->comment('项目分类，如：血液、尿液、生化等');
            $table->decimal('price', 10, 2)->default(0)->comment('项目价格');
            $table->string('unit', 20)->nullable()->comment('单位');
            $table->text('description')->nullable()->comment('项目说明');
            $table->text('reference_range')->nullable()->comment('参考范围');
            $table->tinyInteger('status')->default(1)->comment('状态：1启用 0禁用');
            $table->integer('sort')->default(0)->comment('排序');
            $table->timestamps();
            $table->softDeletes();

            $table->index('clinic_id');
            $table->index('type');
            $table->index('category');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examination_items');
    }
};
