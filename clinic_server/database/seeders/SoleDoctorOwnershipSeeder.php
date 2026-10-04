<?php

namespace Database\Seeders;

use App\Services\Workspace\SoleDoctorOwnershipService;
use Illuminate\Database\Seeder;

class SoleDoctorOwnershipSeeder extends Seeder
{
    public function run(): void
    {
        app(SoleDoctorOwnershipService::class)->syncAll();
    }
}
