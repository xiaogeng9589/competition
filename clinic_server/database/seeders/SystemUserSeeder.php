<?php

namespace Database\Seeders;

use App\Models\System\Role;
use App\Models\System\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SystemUserSeeder extends Seeder
{
    /**
     * Seed the required super administrator account.
     */
    public function run(): void
    {
        $superRole = Role::query()
            ->where('code', 'SUPER')
            ->whereNull('clinic_id')
            ->firstOrFail();

        $username = env('SUPER_ADMIN_USERNAME', 'super');
        $password = env('SUPER_ADMIN_PASSWORD', '123456');

        $user = User::query()->firstOrNew(['username' => $username]);
        $user->fill([
            'clinic_id' => null,
            'role_id' => $superRole->id,
            'real_name' => env('SUPER_ADMIN_NAME', '系统超级管理员'),
            'phone' => env('SUPER_ADMIN_PHONE', '13800138000'),
            'gender' => 1,
            'creator_id' => null,
            'avatar' => null,
            'status' => 1,
        ]);

        if (!$user->exists) {
            $user->password = Hash::make($password);
        }

        $user->save();
    }
}
