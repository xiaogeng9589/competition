<?php

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // 修复旧岗位合并迁移造成的负责人医生降权，并回填负责人及单店所有者。
        app(SoleDoctorOwnershipService::class)->syncAll();
    }

    public function down(): void
    {
        // 负责人转移与历史岗位合并一样不可逆，回滚不撤销已确立的诊所所有权。
    }
};
