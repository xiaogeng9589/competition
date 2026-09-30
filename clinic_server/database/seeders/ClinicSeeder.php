<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SingleClinicSeeder::class);
    }
}
