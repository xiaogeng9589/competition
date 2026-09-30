<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('drug_apply_items', function (Blueprint $table) {
            $table->id()->comment('申请明细 ID');
            $table->foreignId('apply_id')->constrained('drug_applies')->onDelete('cascade')->comment('关联申请 ID');
            $table->foreignId('drug_id')->constrained('drug_infos')->onDelete('cascade')->comment('药品 ID');
            $table->decimal('apply_quantity', 10, 2)->comment('申请数量');
            $table->decimal('actual_quantity', 10, 2)->nullable()->comment('实际领用数量');
            $table->string('purpose', 200)->nullable()->comment('领用用途');
            $table->softDeletes()->comment('软删除时间');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('drug_apply_items');
    }
};
