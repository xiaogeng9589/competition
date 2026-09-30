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
        if (Schema::hasTable('drug_categories')) {
            return;
        }
        Schema::create('drug_categories', function (Blueprint $table) {
            $table->id()->comment('分类ID');
            $table->foreignId('clinic_id')->constrained('clinic_infos')->onDelete('cascade')->comment('诊所ID');
            $table->foreignId('parent_id')->nullable()->comment('父分类ID');
            $table->string('name', 50)->comment('分类名称');
            $table->string('code', 30)->unique()->comment('分类编码');
            $table->text('description')->nullable()->comment('分类描述');
            $table->integer('sort')->default(0)->comment('排序');
            $table->tinyInteger('status')->default(1)->comment('状态：1启用 0禁用');
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['clinic_id', 'status']);
            $table->index('parent_id');
            
            $table->comment('药品分类表');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drug_categories');
    }
};
