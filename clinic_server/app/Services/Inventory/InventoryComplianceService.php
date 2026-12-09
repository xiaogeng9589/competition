<?php

namespace App\Services\Inventory;

use App\Contracts\TracePlatformClient;
use App\Exceptions\InventoryException;
use App\Models\Inventory\InventoryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryComplianceService
{
    public function __construct(private readonly InventoryLedgerService $ledger, private readonly TracePlatformClient $traceClient) {}

    public function suppliers(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('suppliers as s')
            ->leftJoin('supplier_qualifications as q', function ($join) {
                $join->on('q.supplier_id', '=', 's.id')->whereNull('q.deleted_at');
            })
            ->where('s.clinic_id', $clinicId)
            ->whereNull('s.deleted_at')
            ->when($filters['keyword'] ?? null, fn ($q, $keyword) => $q->where(fn ($inner) => $inner->where('s.supplier_name', 'like', "%{$keyword}%")->orWhere('s.supplier_code', 'like', "%{$keyword}%")))
            ->groupBy('s.id', 's.supplier_code', 's.supplier_name', 's.uscc', 's.license_no', 's.license_valid_to', 's.contact_name', 's.contact_phone', 's.status', 's.created_at')
            ->selectRaw('s.id, s.supplier_code, s.supplier_name, s.uscc, s.license_no, s.license_valid_to, s.contact_name, s.contact_phone, s.status, s.created_at, MIN(q.valid_to) as qualification_valid_to, COUNT(q.id) as qualification_count')
            ->orderByDesc('s.id');

        return $this->paginate($query, $filters);
    }

    public function saveItem(object $user, array $payload, ?int $itemId = null): InventoryItem
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $payload, $itemId) {
            if (($payload['item_type'] ?? null) === 'drug') {
                $drugExists = DB::table('drug_infos')
                    ->where('clinic_id', $clinicId)
                    ->where('id', $payload['drug_id'])
                    ->whereNull('deleted_at')
                    ->exists();
                if (! $drugExists) {
                    throw new InventoryException('关联药品不存在或不属于当前诊所', 422, 42260);
                }
            } else {
                $payload['drug_id'] = null;
            }

            $duplicate = InventoryItem::query()
                ->where('clinic_id', $clinicId)
                ->where('item_code', $payload['item_code'])
                ->when($itemId, fn ($query) => $query->where('id', '!=', $itemId))
                ->exists();
            if ($duplicate) {
                throw new InventoryException('库存档案编码已存在', 409, 40960);
            }

            $values = collect($payload)->except('units')->all() + [
                'clinic_id' => $clinicId,
                'warning_quantity' => 0,
                'reference_cost' => 0,
                'is_special' => false,
                'trace_required' => false,
                'enabled' => true,
            ];
            $item = $itemId
                ? InventoryItem::query()->where('clinic_id', $clinicId)->findOrFail($itemId)
                : new InventoryItem;
            $item->fill($values)->save();

            $units = collect($payload['units'] ?? [])
                ->push(['unit_name' => $payload['minimum_unit'], 'conversion_to_minimum' => 1])
                ->unique('unit_name')
                ->values();
            DB::table('inventory_item_units')->where('inventory_item_id', $item->id)->delete();
            foreach ($units as $unit) {
                DB::table('inventory_item_units')->insert([
                    'inventory_item_id' => $item->id,
                    'unit_name' => $unit['unit_name'],
                    'conversion_to_minimum' => $unit['conversion_to_minimum'],
                    'is_base' => $unit['unit_name'] === $payload['minimum_unit'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $item->fresh('units');
        }, 3);
    }

    public function updateItemDetail(object $user, int $id, array $data): void
    {
        $clinicId = $this->ledger->clinicId($user);
        DB::transaction(function () use ($clinicId, $id, $data) {
            $item = InventoryItem::where('clinic_id', $clinicId)->lockForUpdate()->findOrFail($id);
            $item->fill(collect($data)->only(['name', 'generic_name', 'specification', 'manufacturer', 'enabled', 'warning_quantity'])->all())->save();
            if ($item->drug_id) {
                $drug = \App\Models\Drug\DrugInfo::where('clinic_id', $clinicId)->lockForUpdate()->findOrFail($item->drug_id);
                $values = collect($data)->only([
                    'name', 'generic_name', 'manufacturer', 'type', 'unit', 'min_pack_qty', 'min_pack_unit',
                    'sell_price', 'allow_split_sale', 'split_price', 'medicare_code', 'storage_condition',
                    'usage', 'dosage', 'dosage_unit', 'frequency', 'default_days', 'remark',
                ])->all();
                if (array_key_exists('specification', $data)) $values['spec'] = $data['specification'] ?? '';
                if (array_key_exists('enabled', $data)) $values['status'] = $data['enabled'] ? 1 : 0;
                if (array_key_exists('warning_quantity', $data)) $values['warning_stock'] = $data['warning_quantity'];
                if (array_key_exists('unit', $values)) $values['unit'] = trim((string) $values['unit']);
                if (array_key_exists('min_pack_unit', $values)) {
                    $trimmedMinUnit = trim((string) ($values['min_pack_unit'] ?? ''));
                    $values['min_pack_unit'] = $trimmedMinUnit !== '' ? $trimmedMinUnit : null;
                }
                $effectiveSplit = array_key_exists('allow_split_sale', $data) ? (bool) $data['allow_split_sale'] : (bool) $drug->allow_split_sale;
                $effectiveUnit = $values['unit'] ?? $drug->unit;
                $effectiveMinUnit = array_key_exists('min_pack_unit', $values) ? $values['min_pack_unit'] : $drug->min_pack_unit;
                $effectiveMinQty = max(1, (int) ($values['min_pack_qty'] ?? $drug->min_pack_qty ?? 1));
                if ($effectiveSplit && (array_key_exists('unit', $data) || array_key_exists('min_pack_unit', $data))) {
                    if (! $effectiveMinUnit || $effectiveMinUnit === $effectiveUnit) {
                        throw new InventoryException('开启拆零销售时，拆零单位不能为空且需与包装单位不同', 422, 42261);
                    }
                }
                if (isset($data['allow_split_sale']) && ! $data['allow_split_sale']) {
                    $values['split_price'] = null;
                }
                $drug->fill($values)->save();

                if (array_key_exists('unit', $data) || array_key_exists('min_pack_unit', $data) || array_key_exists('min_pack_qty', $data)) {
                    if ($effectiveUnit && $effectiveUnit !== $item->minimum_unit) {
                        $item->minimum_unit = $effectiveUnit;
                        $item->save();
                    }
                    $baseUnit = $item->minimum_unit ?: ($effectiveUnit ?: '盒');
                    $unitRows = collect([
                        ['unit_name' => $baseUnit, 'conversion_to_minimum' => 1, 'is_base' => true],
                    ]);
                    if ($effectiveMinUnit && $effectiveMinUnit !== $baseUnit) {
                        $unitRows->push([
                            'unit_name' => $effectiveMinUnit,
                            'conversion_to_minimum' => max(0.0001, round(1 / $effectiveMinQty, 4)),
                            'is_base' => false,
                        ]);
                    }
                    DB::table('inventory_item_units')->where('inventory_item_id', $item->id)->delete();
                    foreach ($unitRows->unique('unit_name') as $unitRow) {
                        DB::table('inventory_item_units')->insert([
                            'inventory_item_id' => $item->id,
                            'unit_name' => $unitRow['unit_name'],
                            'conversion_to_minimum' => $unitRow['conversion_to_minimum'],
                            'is_base' => $unitRow['is_base'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }

    public function saveSupplier(object $user, array $payload, ?int $supplierId = null, ?string $idempotencyKey = null): object
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $payload, $supplierId, $idempotencyKey) {
            if (! $supplierId && $idempotencyKey) {
                $existing = DB::table('suppliers')
                    ->where('clinic_id', $clinicId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }
            $values = [
                'supplier_code' => $payload['supplier_code'] ?? ('SUP-'.now()->format('ymdHis').strtoupper(Str::random(3))),
                'supplier_name' => $payload['supplier_name'],
                'uscc' => $payload['uscc'] ?? null,
                'license_no' => $payload['license_no'] ?? null,
                'license_valid_from' => $payload['license_valid_from'] ?? null,
                'license_valid_to' => $payload['license_valid_to'] ?? null,
                'contact_name' => $payload['contact_name'] ?? null,
                'contact_phone' => $payload['contact_phone'] ?? null,
                'status' => $payload['status'] ?? 1,
                'idempotency_key' => $supplierId
                    ? DB::table('suppliers')->where('clinic_id', $clinicId)->where('id', $supplierId)->value('idempotency_key')
                    : $idempotencyKey,
                'updated_at' => now(),
            ];
            if ($supplierId) {
                $updated = DB::table('suppliers')->where('clinic_id', $clinicId)->where('id', $supplierId)->whereNull('deleted_at')->update($values);
                if (! $updated && ! DB::table('suppliers')->where('clinic_id', $clinicId)->where('id', $supplierId)->exists()) {
                    throw new InventoryException('供应商不存在', 404, 40420);
                }
            } else {
                $supplierId = DB::table('suppliers')->insertGetId($values + ['clinic_id' => $clinicId, 'created_at' => now()]);
            }
            if (array_key_exists('qualifications', $payload)) {
                DB::table('supplier_qualifications')->where('supplier_id', $supplierId)->delete();
                foreach ($payload['qualifications'] as $qualification) {
                    DB::table('supplier_qualifications')->insert([
                        'supplier_id' => $supplierId,
                        'qual_type' => $qualification['qual_type'],
                        'qual_no' => $qualification['qual_no'] ?? null,
                        'valid_from' => $qualification['valid_from'] ?? null,
                        'valid_to' => $qualification['valid_to'] ?? null,
                        'file_url' => $qualification['file_url'] ?? null,
                        'audit_status' => 2,
                        'auditor_id' => null,
                        'audit_time' => now(),
                        'audit_remark' => '库存供应商维护确认',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return DB::table('suppliers')->where('id', $supplierId)->first();
        }, 3);
    }

    public function settlements(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('supplier_settlement_applies as a')
            ->join('suppliers as s', 's.id', '=', 'a.supplier_id')
            ->leftJoin('supplier_settlements as result', 'result.apply_id', '=', 'a.id')
            ->where('a.clinic_id', $clinicId)
            ->whereNull('a.deleted_at')
            ->when(isset($filters['status']), fn ($q) => $q->where('a.status', $filters['status']))
            ->orderByDesc('a.id')
            ->select(['a.*', 's.supplier_name', 'result.audit_result', 'result.pay_status', 'result.pay_time', 'result.pay_method']);

        return $this->paginate($query, $filters);
    }

    public function createSettlement(object $user, array $payload, string $idempotencyKey): object
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $payload, $idempotencyKey) {
            $existing = DB::table('supplier_settlement_applies')
                ->where('clinic_id', $clinicId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
            $supplierId = (int) $payload['supplier_id'];
            $receiptIds = array_values(array_unique(array_map('intval', $payload['receipt_document_ids'])));
            $receipts = DB::table('inventory_documents')
                ->where('clinic_id', $clinicId)
                ->where('supplier_id', $supplierId)
                ->where('document_type', 'receipt')
                ->where('status', 'completed')
                ->whereIn('id', $receiptIds)
                ->lockForUpdate()
                ->get();
            if ($receipts->count() !== count($receiptIds)) {
                throw new InventoryException('结算只能选择同一供应商的已完成入库单', 422, 42240);
            }
            if (DB::table('supplier_settlement_items')->whereIn('receipt_document_id', $receiptIds)->exists()) {
                throw new InventoryException('选择的入库单已进入其他结算', 409, 40940);
            }
            $purchaseAmount = round((float) $receipts->sum('total_amount'), 2);
            $invoiceAmount = round((float) ($payload['invoice_amount'] ?? $purchaseAmount), 2);
            $applyId = DB::table('supplier_settlement_applies')->insertGetId([
                'clinic_id' => $clinicId,
                'supplier_id' => $supplierId,
                'settlement_no' => 'JS'.now()->format('YmdHis').strtoupper(Str::random(4)),
                'idempotency_key' => $idempotencyKey,
                'purchase_amount' => $purchaseAmount,
                'tax_amount' => (float) ($payload['tax_amount'] ?? 0),
                'invoice_no' => $payload['invoice_no'] ?? null,
                'status' => 1,
                'submitter_id' => null,
                'submit_time' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($receipts as $receipt) {
                $allocatedInvoice = $purchaseAmount > 0 ? round($invoiceAmount * (float) $receipt->total_amount / $purchaseAmount, 2) : 0;
                DB::table('supplier_settlement_items')->insert([
                    'settlement_apply_id' => $applyId,
                    'receipt_document_id' => $receipt->id,
                    'receipt_amount' => $receipt->total_amount,
                    'invoice_amount' => $allocatedInvoice,
                    'difference_amount' => round($allocatedInvoice - (float) $receipt->total_amount, 2),
                    'difference_reason' => $payload['difference_reason'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('supplier_settlement_applies')->where('id', $applyId)->first();
        }, 3);
    }

    public function settlementAction(object $user, int $id, string $action, array $payload = []): object
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($user, $clinicId, $id, $action, $payload) {
            $apply = DB::table('supplier_settlement_applies')->where('clinic_id', $clinicId)->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $apply) {
                throw new InventoryException('结算单不存在', 404, 40440);
            }
            $transitions = ['submit' => [1, 2], 'approve' => [2, 3], 'reject' => [2, 4], 'pay' => [3, 5]];
            [$required, $next] = $transitions[$action] ?? throw new InventoryException('不支持的结算动作', 422, 42241);
            if ((int) $apply->status !== $required) {
                if ((int) $apply->status === $next) {
                    return $apply;
                }
                throw new InventoryException('当前结算状态不允许此操作', 409, 40941);
            }
            if (in_array($action, ['approve', 'reject'], true) && (int) $apply->submitter_id === (int) $user->id) {
                throw new InventoryException('提交人与审核人必须为不同人员', 409, 40942);
            }
            $updates = ['status' => $next, 'updated_at' => now()];
            if ($action === 'submit') {
                $updates += ['submitter_id' => $user->id, 'submit_time' => now()];
            }
            DB::table('supplier_settlement_applies')->where('id', $id)->update($updates);
            if (in_array($action, ['approve', 'reject'], true)) {
                DB::table('supplier_settlements')->updateOrInsert(['apply_id' => $id], [
                    'auditor_id' => $user->id,
                    'audit_time' => now(),
                    'audit_result' => $action === 'approve' ? 'approved' : 'rejected',
                    'pay_status' => 'unpaid',
                    'remark' => $payload['remark'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($action === 'pay') {
                DB::table('supplier_settlements')->where('apply_id', $id)->update([
                    'pay_status' => 'paid',
                    'pay_time' => now(),
                    'pay_method' => $payload['pay_method'] ?? 'bank_transfer',
                    'remark' => $payload['remark'] ?? null,
                    'updated_at' => now(),
                ]);
            }

            return DB::table('supplier_settlement_applies')->where('id', $id)->first();
        }, 3);
    }

    public function catalogs(object $user, array $filters): array
    {
        $this->ledger->clinicId($user);
        $query = DB::table('nhsa_drug_catalogs')
            ->when($filters['version'] ?? null, fn ($q, $version) => $q->where('version', $version))
            ->when($filters['keyword'] ?? null, fn ($q, $keyword) => $q->where(fn ($inner) => $inner->where('drug_name', 'like', "%{$keyword}%")->orWhere('med_list_codg', 'like', "%{$keyword}%")))
            ->orderByDesc('active')->orderBy('drug_name');

        return $this->paginate($query, $filters);
    }

    public function importCatalog(object $user, array $payload): array
    {
        $this->ledger->clinicId($user);
        $hash = hash('sha256', json_encode($payload['rows'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $count = 0;
        DB::transaction(function () use ($payload, $hash, &$count) {
            foreach ($payload['rows'] as $row) {
                DB::table('nhsa_drug_catalogs')->updateOrInsert([
                    'version' => $payload['version'],
                    'med_list_codg' => $row['med_list_codg'],
                ], [
                    'drug_name' => $row['drug_name'],
                    'generic_name' => $row['generic_name'] ?? null,
                    'dosage_form' => $row['dosage_form'] ?? null,
                    'specification' => $row['specification'] ?? null,
                    'manufacturer' => $row['manufacturer'] ?? null,
                    'effective_from' => $row['effective_from'] ?? null,
                    'effective_to' => $row['effective_to'] ?? null,
                    'active' => $row['active'] ?? true,
                    'source_file_hash' => $hash,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $count++;
            }
        }, 3);

        return ['version' => $payload['version'], 'imported' => $count, 'source_file_hash' => $hash];
    }

    public function mapCatalog(object $user, array $payload): object
    {
        $clinicId = $this->ledger->clinicId($user);
        $this->ledger->assertItem($clinicId, (int) $payload['inventory_item_id']);
        $catalog = DB::table('nhsa_drug_catalogs')->where('id', $payload['catalog_id'])->where('active', true)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', now()->toDateString()))->first();
        if (! $catalog) {
            throw new InventoryException('医保目录不存在或已失效', 422, 42250);
        }
        DB::table('inventory_item_catalog_mappings')->updateOrInsert([
            'clinic_id' => $clinicId,
            'inventory_item_id' => $payload['inventory_item_id'],
        ], [
            'catalog_id' => $payload['catalog_id'],
            'status' => 'confirmed',
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
            'deleted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('inventory_item_catalog_mappings')->where('clinic_id', $clinicId)->where('inventory_item_id', $payload['inventory_item_id'])->first();
    }

    public function traceJobs(object $user, array $filters): array
    {
        $clinicId = $this->ledger->clinicId($user);
        $query = DB::table('integration_jobs')->where('clinic_id', $clinicId)->where('platform_type', 'trace')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))->orderByDesc('id');

        return $this->paginate($query, $filters);
    }

    public function submitTrace(object $user, array $payload, string $idempotencyKey): object
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $payload, $idempotencyKey) {
            $existing = DB::table('integration_jobs')->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            $requestId = (string) Str::uuid();
            $jobId = DB::table('integration_jobs')->insertGetId([
                'clinic_id' => $clinicId,
                'platform_type' => 'trace',
                'transaction_code' => $payload['transaction_code'],
                'biz_no' => $payload['biz_no'] ?? null,
                'request_id' => $requestId,
                'idempotency_key' => $idempotencyKey,
                'status' => 'processing',
                'retry_count' => 0,
                'deadline_at' => now()->addDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->executeTrace($jobId, $payload['payload'], $requestId);

            return DB::table('integration_jobs')->where('id', $jobId)->first();
        }, 3);
    }

    public function retryTrace(object $user, int $jobId): object
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $jobId) {
            $job = DB::table('integration_jobs')->where('clinic_id', $clinicId)->where('id', $jobId)->whereIn('status', ['failed', 'timeout'])->lockForUpdate()->first();
            if (! $job) {
                throw new InventoryException('只有失败或超时的追溯任务可以重试', 409, 40950);
            }
            $lastLog = DB::table('integration_logs')->where('job_id', $jobId)->orderByDesc('id')->first();
            $payload = json_decode((string) $lastLog?->request_body_encrypted, true) ?: [];
            $requestId = (string) Str::uuid();
            DB::table('integration_jobs')->where('id', $jobId)->update(['status' => 'processing', 'request_id' => $requestId, 'retry_count' => $job->retry_count + 1, 'updated_at' => now()]);
            $this->executeTrace($jobId, $payload, $requestId);

            return DB::table('integration_jobs')->where('id', $jobId)->first();
        }, 3);
    }

    private function executeTrace(int $jobId, array $payload, string $requestId): void
    {
        $job = DB::table('integration_jobs')->where('id', $jobId)->first();
        $result = $this->traceClient->submit($job->transaction_code, $payload, $requestId);
        DB::table('integration_logs')->insert([
            'job_id' => $jobId,
            'request_id' => $requestId,
            'request_header' => json_encode(['X-Mock-Provider' => config('inventory.trace_provider')]),
            'request_body_encrypted' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'response_body_encrypted' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'http_status' => $result['status'] === 'timeout' ? 504 : 200,
            'platform_code' => $result['code'],
            'platform_msg' => $result['message'],
            'elapsed_ms' => $result['elapsed_ms'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('integration_jobs')->where('id', $jobId)->update([
            'status' => $result['status'],
            'next_retry_at' => $result['success'] ? null : now()->addMinutes(5),
            'updated_at' => now(),
        ]);
    }

    private function paginate($query, array $filters): array
    {
        $size = min(100, max(1, (int) ($filters['size'] ?? 20)));
        $page = $query->paginate($size, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1)));

        return ['list' => $page->items(), 'page' => $page->currentPage(), 'size' => $page->perPage(), 'total' => $page->total()];
    }
}
