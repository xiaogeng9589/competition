<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class BackupInventoryData extends Command
{
    protected $signature = 'inventory:backup {--label=pre-rebuild : Backup label}';

    protected $description = 'Back up inventory-related tables to a checksummed JSON file';

    public function handle(): int
    {
        $tables = [
            'drug_batches', 'drug_in_stocks', 'drug_out_stocks', 'drug_stock_checks',
            'drug_stock_check_items', 'drug_applies', 'drug_apply_items', 'drug_trace_records',
            'suppliers', 'supplier_qualifications', 'supplier_settlement_applies', 'supplier_settlements',
            'drug_trace_codes', 'drug_trace_events', 'integration_jobs', 'integration_logs',
            'warehouses', 'warehouse_locations', 'inventory_items', 'inventory_item_units',
            'inventory_batches', 'inventory_balances', 'inventory_documents',
            'inventory_document_items', 'inventory_movements', 'inventory_reservations',
            'supplier_settlement_items', 'nhsa_drug_catalogs', 'inventory_item_catalog_mappings',
        ];

        $payload = [
            'format' => 'guiyun-inventory-backup-v1',
            'created_at' => now()->toIso8601String(),
            'connection' => DB::connection()->getDatabaseName(),
            'label' => (string) $this->option('label'),
            'tables' => [],
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $payload['tables'][$table] = ['count' => count($rows), 'rows' => $rows];
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $payload['sha256'] = hash('sha256', $json);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        $directory = storage_path('app/private/inventory-backups');
        File::ensureDirectoryExists($directory);
        $path = $directory.DIRECTORY_SEPARATOR.now()->format('Ymd_His').'_'.preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $this->option('label')).'.json';
        File::put($path, $json);

        $this->info("Inventory backup created: {$path}");
        $this->line('SHA256: '.$payload['sha256']);
        foreach ($payload['tables'] as $table => $data) {
            $this->line("{$table}: {$data['count']}");
        }

        return self::SUCCESS;
    }
}
