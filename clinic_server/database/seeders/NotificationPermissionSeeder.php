<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('permissions')->updateOrInsert(['code' => 'PLATFORM_NOTIFICATION_MANAGE'], [
            'name' => '系统通知管理', 'type' => 1, 'parent_id' => 0, 'workspace_type' => 'platform',
            'feature_id' => DB::table('clinic_features')->where('code', 'PLATFORM')->value('id'),
            'is_system' => 1, 'status' => 1, 'deleted_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
