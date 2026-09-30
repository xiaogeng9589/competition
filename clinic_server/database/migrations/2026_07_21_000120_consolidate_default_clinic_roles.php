<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['DOCTOR', 'NURSE', 'RECEPTIONIST', 'PHARMACIST'] as $code) {
            $defaultRoleId = DB::table('roles')
                ->where('code', $code)
                ->whereNull('organization_id')
                ->whereNull('clinic_id')
                ->whereNull('deleted_at')
                ->value('id');

            if (! $defaultRoleId) {
                continue;
            }

            $duplicateIds = DB::table('roles')
                ->where('code', $code)
                ->where('id', '!=', $defaultRoleId)
                ->whereNull('deleted_at')
                ->pluck('id');

            DB::table('user_clinics')->whereIn('role_id', $duplicateIds)->update([
                'role_id' => $defaultRoleId,
                'updated_at' => now(),
            ]);
            DB::table('roles')->whereIn('id', $duplicateIds)->update([
                'status' => 0,
                'is_assignable' => 0,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Membership consolidation is intentionally irreversible.
    }
};
