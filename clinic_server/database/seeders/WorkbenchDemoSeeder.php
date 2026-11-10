<?php

namespace Database\Seeders;

use App\Models\Patient\PrescriptionOrder;
use App\Models\System\User;
use App\Services\ExecutionService;
use App\Services\Inventory\InventoryComplianceService;
use App\Services\Inventory\InventoryWorkflowService;
use App\Services\Inventory\PrescriptionInventoryService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Linked, fictional workbench examples. Existing records and user edits are preserved. */
class WorkbenchDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = (int) DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
        $doctor = User::where('clinic_id', $clinicId)->where('username', 'doctor')->firstOrFail();
        $pharmacist = User::where('clinic_id', $clinicId)->where('username', 'pharmacist')->firstOrFail();
        $cashier = User::where('clinic_id', $clinicId)->where('username', 'reception')->firstOrFail();
        $departmentId = (int) DB::table('clinic_departments')->where('clinic_id', $clinicId)->where('name', '全科')->value('id');
        $drugs = DB::table('drug_infos')->where('clinic_id', $clinicId)->whereNull('deleted_at')
            ->whereIn('name', ['布洛芬片', '氯雷他定片', '维生素C片', '奥美拉唑肠溶胶囊', '蒙脱石散', '医用棉签'])->orderBy('id')->get();
        $services = app(ExecutionService::class)->catalog($clinicId);
        if ($drugs->count() !== 6 || $services->isEmpty() || ! $departmentId) {
            throw new \RuntimeException('请先运行基础药品、诊疗项目和默认诊所 Seeder。');
        }

        $previousContext = app()->bound(WorkspaceContext::class) ? app(WorkspaceContext::class) : null;
        app()->instance(WorkspaceContext::class, new WorkspaceContext(
            WorkspaceContext::CLINIC, $clinicId, null, $clinicId, $pharmacist->role_id, 'PHARMACIST', '默认诊所'
        ));
        try {
            DB::transaction(function () use ($clinicId, $doctor, $pharmacist, $cashier, $departmentId, $drugs, $services) {
                $this->inventory($clinicId, $pharmacist, $doctor, $drugs);
                $names = ['晨曦', '星河', '清禾', '云帆', '竹安', '书宁', '向晴', '松月', '秋实', '春晓', '远山', '海棠',
                    '知夏', '映雪', '南风', '北辰', '雨桐', '听澜', '溪月', '青岚', '乐言', '若水', '嘉禾', '景明'];
                $actor = ['id' => $doctor->id, 'name' => $doctor->real_name, 'username' => $doctor->username, 'role_name' => '负责人兼医生'];
                foreach ($names as $index => $name) {
                    $key = 'WB-'.now()->format('ymd').'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    // One daily scenario per patient; reruns never overwrite a scenario already operated on.
                    if (DB::table('register_records')->where('clinic_id', $clinicId)->where('queue_no', $key)->exists()) {
                        continue;
                    }
                    $time = now()->startOfDay()->setTime(8 + intdiv($index, 6), ($index % 6) * 8);
                    $patientId = $this->insertOnce('patient_infos', ['clinic_id' => $clinicId, 'phone' => '13900008'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)], [
                        'name' => '模拟'.$name, 'gender' => $index % 2 + 1, 'age' => 22 + $index * 2,
                        'address' => '虚构演示地址',
                    ]);
                    $registerId = $this->insertOnce('register_records', ['clinic_id' => $clinicId, 'queue_no' => $key], [
                        'patient_id' => $patientId, 'doctor_id' => $doctor->id, 'dept_id' => $departmentId,
                        'type' => '普通门诊', 'fee' => 12, 'register_time' => $time, 'visit_date' => $time->toDateString(),
                        'status' => $index < 18 ? 2 : 1,
                    ]);
                    $this->followUp($clinicId, $patientId, $index);
                    if ($index >= 18) {
                        $this->insertOnce('appointment_records', ['clinic_id' => $clinicId, 'patient_id' => $patientId, 'appoint_time' => $time->copy()->addDays($index - 17)], [
                            'doctor_id' => $doctor->id, 'dept_id' => $departmentId, 'status' => 2, 'remind_status' => 0,
                        ]);
                        $this->fee($clinicId, $patientId, null, $registerId, '挂号费', 12, 1, false, null, null, $time);

                        continue;
                    }
                    $visitId = $this->insertOnce('patient_visit_records', ['clinic_id' => $clinicId, 'register_id' => $registerId], [
                        'patient_id' => $patientId, 'doctor_id' => $doctor->id, 'dept_id' => $departmentId,
                        'visit_time' => $time->copy()->addMinutes(15), 'status' => $index < 6 ? 1 : 2,
                        'complaint' => ['门诊咨询（模拟）', '复诊评估（模拟）', '颈肩不适（模拟）'][$index % 3],
                        'present_illness' => '虚构病例，用于列表、病历、处方和收费流程演示。',
                        'diagnosis' => '健康评估（模拟）', 'suggestion' => '按演示流程完成复诊及随访。',
                        'allergy_history' => '未记录（模拟资料）', 'pe_temperature' => 36.5,
                        'pe_systolic_bp' => 120, 'pe_diastolic_bp' => 78, 'pe_heart_rate' => 76,
                    ]);
                    $state = $index % 6;
                    $paid = in_array($state, [3, 4], true);
                    $feeStatus = $paid ? 2 : ($state === 2 ? 3 : 1);
                    $held = $state === 1;
                    $rxStatus = [1, 2, 5, 6, 2, 7][$state];
                    $rx = PrescriptionOrder::create([
                        'clinic_id' => $clinicId, 'patient_id' => $patientId, 'visit_id' => $visitId,
                        'doctor_id' => $doctor->id, 'no' => 'DEMO-'.$key, 'status' => $rxStatus,
                        'inventory_status' => 'unreserved', 'amount' => 0,
                        'invalid_reason' => $state === 5 ? '模拟审方退回：请补充用药说明' : null,
                    ]);
                    $drugAmount = 0;
                    foreach ([$drugs[$index % 5], $drugs[5]] as $lineIndex => $drug) {
                        $quantity = $lineIndex + 1;
                        $amount = round((float) $drug->sell_price * $quantity, 2);
                        $drugAmount += $amount;
                        $rx->drugItems()->create([
                            'clinic_id' => $clinicId, 'drug_id' => $drug->id, 'spec' => $drug->spec,
                            'dosage' => 1, 'unit' => $drug->min_pack_unit ?: ($drug->unit ?: '盒'),
                            'frequency' => '演示频次', 'course' => 3, 'quantity' => $quantity,
                            'unit_price' => $drug->sell_price, 'amount' => $amount,
                            'usage' => $lineIndex ? '外用' : '口服', 'remark' => '模拟处方，仅用于流程展示',
                        ]);
                    }
                    $rx->update(['amount' => $drugAmount]);
                    $service = $services[$index % $services->count()];
                    $total = round(12 + 25 + (float) $service->price + $drugAmount, 2);
                    $settlementId = $paid ? $this->insertOnce('settlement_records', ['no' => 'DEMO-PAY-'.$key], [
                        'clinic_id' => $clinicId, 'patient_id' => $patientId, 'total' => $total, 'discount' => 0,
                        'actual_pay' => $total, 'pay_type' => $state === 3 ? '现金' : '微信',
                        'insurance_pay' => 0, 'personal_pay' => $total, 'pay_time' => $time->copy()->addMinutes(30),
                        'status' => 1, 'operator_id' => $cashier->id,
                    ]) : null;
                    $this->fee($clinicId, $patientId, $visitId, $registerId, '挂号费', 12, $feeStatus, $held, $settlementId, null, $time);
                    $this->fee($clinicId, $patientId, $visitId, $visitId, '诊疗费', 25, $feeStatus, $held, $settlementId, null, $time);
                    $this->fee($clinicId, $patientId, $visitId, $rx->id, '药品费', $drugAmount, $feeStatus, $held, $settlementId, null, $time);
                    $this->fee($clinicId, $patientId, $visitId, $visitId, '治疗费', (float) $service->price, $feeStatus, $held, $settlementId, $service->id, $time);
                    if (in_array($rxStatus, [2, 5, 6], true)) {
                        $staff = app(\App\Services\PharmacyStaffService::class)->actor($pharmacist);
                        $rx->update(['reviewer_id' => $pharmacist->id, 'reviewer_name' => $pharmacist->real_name,
                            'reviewer_username' => $pharmacist->username, 'reviewer_role_name' => '药师',
                            'reviewed_at' => $time->copy()->addMinutes(35), 'review_staff' => $staff]);
                        $rx = app(PrescriptionInventoryService::class)->reserve($rx, $pharmacist, 'demo-reserve:'.$key);
                        if ($state === 4) {
                            app(PrescriptionInventoryService::class)->dispense($rx, $pharmacist, 'demo-dispense:'.$key, '模拟已发药记录');
                        }
                    }
                    if ($index < 12) {
                        $execution = app(ExecutionService::class);
                        $order = $execution->create($clinicId, ['patient_id' => $patientId, 'visit_id' => $visitId,
                            'diagnosis' => '模拟诊疗执行', 'items' => [
                                ['service_item_id' => $service->id, 'total_times' => 2, 'remark' => '模拟项目一'],
                                ['service_item_id' => $services[($index + 1) % $services->count()]->id, 'total_times' => 2, 'remark' => '模拟项目二'],
                            ]], $actor);
                        $order->update(['no' => 'DEMO-EXEC-'.$key]);
                        for ($step = 0; $step < $index % 3; $step++) {
                            $execution->perform($clinicId, $order->id, ['item_ids' => $order->items->modelKeys(),
                                'request_key' => 'demo-exec:'.$key.':'.$step, 'remark' => '模拟执行记录'], $actor);
                        }
                    }
                }
            }, 3);
        } finally {
            if ($previousContext) {
                app()->instance(WorkspaceContext::class, $previousContext);
            } else {
                app()->forgetInstance(WorkspaceContext::class);
            }
        }
        $this->command?->info('各工作台模拟数据已添加；重复运行保留已存在的记录和操作结果。');
    }

    private function inventory(int $clinicId, User $operator, User $auditor, $drugs): void
    {
        $workflow = app(InventoryWorkflowService::class);
        $compliance = app(InventoryComplianceService::class);
        $items = [];
        foreach ($drugs as $drug) {
            $itemId = $this->insertOnce('inventory_items', ['clinic_id' => $clinicId, 'drug_id' => $drug->id], [
                'item_type' => 'drug', 'item_code' => 'WB-DRUG-'.$drug->id, 'name' => $drug->name,
                'specification' => $drug->spec, 'manufacturer' => $drug->manufacturer,
                'minimum_unit' => $drug->min_pack_unit ?: ($drug->unit ?: '盒'),
                'warning_quantity' => 20, 'reference_cost' => $drug->purchase_price, 'enabled' => true,
            ]);
            $unit = DB::table('inventory_items')->where('id', $itemId)->value('minimum_unit');
            $this->insertOnce('inventory_item_units', ['inventory_item_id' => $itemId, 'unit_name' => $unit], ['conversion_to_minimum' => 1, 'is_base' => true]);
            $items[] = ['inventory_item_id' => $itemId, 'quantity' => 100, 'unit_cost' => $drug->purchase_price,
                'batch_no' => 'WB-OPEN-'.$drug->id, 'expiry_date' => now()->addYears(2)->toDateString()];
        }
        foreach ([0, 1, 2] as $index) {
            $supplierId = $this->insertOnce('suppliers', ['clinic_id' => $clinicId, 'supplier_code' => 'WB-SUP-'.$index], [
                'supplier_name' => ['模拟康宁医药供应商', '模拟安和药材供应商', '模拟清源器械供应商'][$index],
                'contact_name' => '模拟联系人', 'contact_phone' => '1390000900'.$index,
                'uscc' => 'DEMO-WB-SUP-'.$index, 'license_no' => 'DEMO-LICENSE-WB-'.$index,
                'license_valid_from' => now()->subYear()->toDateString(), 'license_valid_to' => now()->addYears(2)->toDateString(), 'status' => 1,
            ]);
            $this->insertOnce('supplier_qualifications', ['supplier_id' => $supplierId, 'qual_no' => 'DEMO-WB-QUAL-'.$index], [
                'qual_type' => '药品经营许可证（模拟）', 'valid_from' => now()->subYear()->toDateString(),
                'valid_to' => now()->addYears(2)->toDateString(), 'audit_status' => 2, 'audit_time' => now(), 'audit_remark' => '模拟资质',
            ]);
            $receiptKey = 'demo-wb-receipt:'.$clinicId.':'.$index;
            if (! DB::table('inventory_documents')->where('clinic_id', $clinicId)->where('idempotency_key', $receiptKey)->exists()) {
                $lines = array_map(fn ($line) => array_replace($line, ['batch_no' => $line['batch_no'].'-'.$index]), $items);
                $receipt = $workflow->create($operator, 'receipt', ['supplier_id' => $supplierId, 'items' => $lines, 'remark' => '模拟采购入库'], $receiptKey);
                $workflow->inspectReceipt($operator, $receipt->id, ['items' => $receipt->items->map(fn ($line) => ['id' => $line->id, 'qualified_qty' => $line->requested_qty])->all()]);
                $workflow->complete($operator, $receipt->id, 'receipt');
                $settlement = $compliance->createSettlement($operator, ['supplier_id' => $supplierId,
                    'receipt_document_ids' => [$receipt->id], 'invoice_no' => 'DEMO-INVOICE-'.$index], 'demo-wb-settlement:'.$clinicId.':'.$index);
                if ($index > 0) {
                    $compliance->settlementAction($operator, $settlement->id, 'submit');
                    $compliance->settlementAction($auditor, $settlement->id, 'approve', ['remark' => '模拟审核']);
                    if ($index === 2) {
                        $compliance->settlementAction($operator, $settlement->id, 'pay', ['pay_method' => 'bank_transfer', 'remark' => '模拟付款']);
                    }
                }
            }
        }
        // Low stock, near-expiry and quarantine examples use their own demo items and batches.
        foreach (['模拟无菌纱布', '模拟检查手套', '模拟医用敷贴'] as $index => $name) {
            $key = 'demo-wb-alert:'.$clinicId.':'.$index;
            if (DB::table('inventory_documents')->where('clinic_id', $clinicId)->where('idempotency_key', $key)->exists()) {
                continue;
            }
            $itemId = $this->insertOnce('inventory_items', ['clinic_id' => $clinicId, 'item_code' => 'WB-CONS-'.$index], [
                'item_type' => 'consumable', 'name' => $name, 'specification' => '演示规格',
                'minimum_unit' => '包', 'warning_quantity' => 20, 'reference_cost' => 2, 'enabled' => true,
            ]);
            $this->insertOnce('inventory_item_units', ['inventory_item_id' => $itemId, 'unit_name' => '包'], ['conversion_to_minimum' => 1, 'is_base' => true]);
            $receipt = $workflow->create($operator, 'receipt', ['items' => [[
                'inventory_item_id' => $itemId, 'quantity' => 5, 'unit_cost' => 2,
                'batch_no' => 'WB-ALERT-'.$index, 'expiry_date' => now()->addDays(10 + $index)->toDateString(),
            ]], 'remark' => '模拟预警批次'], $key);
            $workflow->inspectReceipt($operator, $receipt->id, ['items' => [[
                'id' => $receipt->items->first()->id, 'qualified_qty' => $index === 2 ? 0 : 5,
                'pending_qty' => $index === 2 ? 5 : 0,
            ]]]);
            $workflow->complete($operator, $receipt->id, 'receipt');
        }
        // Additional actionable receipt states, without posting fictitious stock movements.
        foreach ([0, 1] as $index) {
            $key = 'demo-wb-receipt-draft:'.$clinicId.':'.$index;
            if (! DB::table('inventory_documents')->where('clinic_id', $clinicId)->where('idempotency_key', $key)->exists()) {
                $receipt = $workflow->create($operator, 'receipt', ['items' => array_slice($items, 0, 2), 'remark' => '模拟待入库单'], $key);
                if ($index) {
                    $workflow->inspectReceipt($operator, $receipt->id, ['items' => $receipt->items->map(fn ($line) => ['id' => $line->id, 'qualified_qty' => $line->requested_qty])->all()]);
                }
            }
        }
        foreach (['issue', 'damage', 'count'] as $type) {
            foreach ([0, 1, 2] as $index) {
                $key = 'demo-wb-'.$type.':'.$clinicId.':'.$index;
                if (DB::table('inventory_documents')->where('clinic_id', $clinicId)->where('idempotency_key', $key)->exists()) {
                    continue;
                }
                $line = array_replace($items[$index], ['quantity' => 2]);
                if ($type === 'count') {
                    $balance = DB::table('inventory_balances')->where('clinic_id', $clinicId)->where('inventory_item_id', $line['inventory_item_id'])->orderBy('id')->first();
                    $line += ['batch_id' => $balance->batch_id, 'actual_qty' => (float) $balance->available_qty + 1];
                }
                $document = $workflow->create($operator, $type, ['items' => [$line], 'department_name' => '全科（模拟）', 'remark' => '模拟库存业务单'], $key);
                if ($index === 0) {
                    continue;
                }
                if ($type === 'issue') {
                    if ($index === 2) {
                        $workflow->complete($operator, $document->id, $type);
                    }
                } else {
                    // Force a genuine approval scenario for ordinary-item damage examples.
                    if ($type === 'damage' && ! $document->approval_required) {
                        $document->update(['approval_required' => true]);
                    }
                    $document = $workflow->submit($operator, $document->id, $type);
                    if ($index === 2 && $document->status === 'submitted') {
                        $workflow->approve($auditor, $document->id, $type, '模拟审核通过');
                    }
                }
            }
        }
    }

    private function fee(int $clinicId, int $patientId, ?int $visitId, int $relatedId, string $type, float $amount, int $status, bool $held, ?int $settlementId, ?int $serviceId, $time): void
    {
        $this->insertOnce('fee_items', ['clinic_id' => $clinicId, 'patient_id' => $patientId, 'visit_id' => $visitId,
            'relate_id' => $relatedId, 'type' => $type, 'service_item_id' => $serviceId], [
                'amount' => $amount, 'discount' => 0, 'actual_amount' => $amount, 'status' => $status,
                'is_held' => $held, 'settlement_id' => $settlementId, 'settled_amount' => $settlementId ? $amount : null,
                'paid_at' => $settlementId ? $time->copy()->addMinutes(30) : null, 'created_at' => $time,
            ]);
    }

    private function followUp(int $clinicId, int $patientId, int $index): void
    {
        $completed = $index % 2 === 0;
        $this->insertOnce('patient_follow_ups', ['clinic_id' => $clinicId, 'patient_id' => $patientId, 'title' => '工作台模拟随访'], [
            'scheduled_date' => now()->addDays($completed ? -1 : 2)->toDateString(), 'method' => '电话',
            'content' => '虚构随访内容，用于患者管理演示。', 'status' => $completed ? 'completed' : 'pending',
            'result' => $completed ? '模拟回访已完成' : null, 'completed_at' => $completed ? now()->subDay() : null,
        ]);
    }

    private function insertOnce(string $table, array $key, array $values): int
    {
        $existing = DB::table($table)->where($key)->value('id');

        return $existing ? (int) $existing : DB::table($table)->insertGetId($key + $values + ['created_at' => now(), 'updated_at' => now()]);
    }
}
