<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 单店测试环境的权限、账号、基础目录和少量演示数据。
        $this->call([
            PermissionsSeeder::class,
            RolesSeeder::class,
            RolePermissionsSeeder::class,
            WorkspacePermissionSeeder::class,
            NotificationPermissionSeeder::class,
            SystemUserSeeder::class,
            SingleClinicSeeder::class,
            InitialTestClinicSeeder::class,
            DefaultClinicSettingsSeeder::class,
            SingleClinicDemoSeeder::class,
            CompetitionDemoSeeder::class,
            PharmacyDemoSeeder::class,
            ServiceCatalogDemoSeeder::class,
            PrescriptionCatalogDemoSeeder::class,
            SoleDoctorOwnershipSeeder::class,
            ClinicMediaDemoSeeder::class,
            VisitHistoryDemoSeeder::class,
            PatientFollowUpDemoSeeder::class,
            PatientFamilyDemoSeeder::class,
            ExecutionPermissionSeeder::class,
            ExecutionDemoSeeder::class,
            WorkbenchDemoSeeder::class,
            PatientNameSearchSeeder::class,
            ReportDemoSeeder::class,
        ]);
    }
}
