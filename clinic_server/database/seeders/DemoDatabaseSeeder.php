<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Keep the old entry point compatible with the single-clinic seed.
     */
    public function run(): void
    {
        // 旧演示数据依赖两家门店及固定 ID；单店版本统一使用默认填充。
        $this->call(DatabaseSeeder::class);
    }
}
