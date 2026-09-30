<?php

namespace App\Services\Workspace;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrganizationDashboardService
{
    public function summary(int $organizationId): array
    {
        $clinicIds = DB::table('clinic_infos')
            ->where('organization_id', $organizationId)
            ->whereNull('deleted_at')
            ->pluck('id');

        return [
            'clinic_count' => $clinicIds->count(),
            'visit_count' => $this->countByClinics('patient_visit_records', $clinicIds->all()),
            'prescription_count' => $this->countByClinics('prescription_orders', $clinicIds->all()),
            'revenue_amount' => $this->sumByClinics('fee_items', 'actual_amount', $clinicIds->all()),
            'inventory_warning_count' => $this->inventoryWarningCount($clinicIds->all()),
            'data_scope' => 'deidentified_aggregate',
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    private function countByClinics(string $table, array $clinicIds): int
    {
        if ($clinicIds === [] || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'clinic_id')) {
            return 0;
        }

        return DB::table($table)->whereIn('clinic_id', $clinicIds)->count();
    }

    private function sumByClinics(string $table, string $column, array $clinicIds): string
    {
        if ($clinicIds === [] || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'clinic_id') || ! Schema::hasColumn($table, $column)) {
            return '0.00';
        }

        return number_format((float) DB::table($table)->whereIn('clinic_id', $clinicIds)->sum($column), 2, '.', '');
    }

    private function inventoryWarningCount(array $clinicIds): int
    {
        if ($clinicIds === [] || ! Schema::hasTable('drug_infos') || ! Schema::hasColumn('drug_infos', 'clinic_id')) {
            return 0;
        }

        $query = DB::table('drug_infos')->whereIn('clinic_id', $clinicIds);
        if (Schema::hasColumn('drug_infos', 'stock') && Schema::hasColumn('drug_infos', 'warning_stock')) {
            $query->whereColumn('stock', '<=', 'warning_stock');
        } elseif (Schema::hasColumn('drug_infos', 'stock')) {
            $query->where('stock', '<=', 0);
        } else {
            return 0;
        }

        return $query->count();
    }
}
