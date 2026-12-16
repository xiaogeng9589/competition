<?php

namespace App\Services\Inventory;

use App\Exceptions\InventoryException;
use App\Models\Drug\DrugCategory;
use App\Models\Drug\DrugInfo;
use App\Models\Inventory\InventoryItem;
use App\Services\Drug\MarketDrugCatalogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PurchaseReceiptImportService
{
    public function __construct(
        private readonly InventoryLedgerService $ledger,
        private readonly MarketDrugCatalogService $marketCatalog
    ) {}

    public function visionStatus(): array
    {
        $config = config('services.vision_ai', []);

        return [
            'configured' => trim((string) ($config['api_key'] ?? '')) !== '',
            'base_url' => (string) ($config['base_url'] ?? 'https://dashscope.aliyuncs.com/compatible-mode/v1'),
            'model' => (string) ($config['model'] ?? 'qwen-vl-max-latest'),
        ];
    }

    /**
     * 在库存模块中直接新增本院药品档案（同时建立 DrugInfo + InventoryItem + 单位换算）
     */
    public function createClinicDrug(object $user, array $payload): InventoryItem
    {
        $clinicId = $this->ledger->clinicId($user);

        return DB::transaction(function () use ($clinicId, $payload) {
            $name = trim((string) $payload['name']);
            $genericName = trim((string) ($payload['generic_name'] ?? '')) ?: $name;
            $spec = trim((string) ($payload['specification'] ?? ''));
            $unit = trim((string) ($payload['minimum_unit'] ?? '盒')) ?: '盒';
            $type = trim((string) ($payload['type'] ?? '西药')) ?: '西药';
            $itemCode = trim((string) ($payload['item_code'] ?? ''));
            if ($itemCode === '') {
                $itemCode = $this->generateItemCode($clinicId, 'DRUG');
            }

            $duplicateCode = InventoryItem::query()
                ->where('clinic_id', $clinicId)
                ->where('item_code', $itemCode)
                ->exists();
            if ($duplicateCode) {
                throw new InventoryException('药品编码已存在，请更换编码', 409, 40960);
            }

            $category = DrugCategory::firstOrCreate(
                ['clinic_id' => $clinicId, 'name' => $type],
                ['sort' => 50, 'status' => 1]
            );

            $drug = DrugInfo::create([
                'clinic_id' => $clinicId,
                'category_id' => $category->id,
                'code' => $itemCode,
                'name' => $name,
                'generic_name' => $genericName,
                'spec' => $spec !== '' ? $spec : null,
                'unit' => $unit,
                'manufacturer' => trim((string) ($payload['manufacturer'] ?? '')) ?: null,
                'purchase_price' => (float) ($payload['reference_cost'] ?? 0),
                'sell_price' => (float) ($payload['retail_price'] ?? 0),
                'allow_split_sale' => 0,
                'min_pack_qty' => 1,
                'min_pack_unit' => $unit,
                'usage' => trim((string) ($payload['usage'] ?? '')) ?: null,
                'dosage' => trim((string) ($payload['dosage'] ?? '')) ?: null,
                'dosage_unit' => trim((string) ($payload['dosage_unit'] ?? '')) ?: null,
                'frequency' => trim((string) ($payload['frequency'] ?? '')) ?: null,
                'default_days' => (int) ($payload['default_days'] ?? 3),
                'stock' => 0,
                'type' => $type,
                'warning_stock' => (int) round((float) ($payload['warning_quantity'] ?? 10)),
                'min_stock' => max(1, (int) round((float) ($payload['warning_quantity'] ?? 10) / 2)),
                'max_stock' => 200,
                'status' => 1,
                'storage_condition' => trim((string) ($payload['storage_condition'] ?? '')) ?: '阴凉',
            ]);

            $item = InventoryItem::create([
                'clinic_id' => $clinicId,
                'item_type' => 'drug',
                'drug_id' => $drug->id,
                'item_code' => $itemCode,
                'name' => $name,
                'generic_name' => $genericName,
                'specification' => $spec !== '' ? $spec : null,
                'manufacturer' => trim((string) ($payload['manufacturer'] ?? '')) ?: null,
                'minimum_unit' => $unit,
                'warning_quantity' => (float) ($payload['warning_quantity'] ?? 10),
                'reference_cost' => (float) ($payload['reference_cost'] ?? 0),
                'is_special' => false,
                'trace_required' => false,
                'enabled' => true,
            ]);

            $units = collect($payload['units'] ?? [])
                ->filter(fn ($u) => ! empty($u['unit_name']) && (float) ($u['conversion_to_minimum'] ?? 0) > 0)
                ->push(['unit_name' => $unit, 'conversion_to_minimum' => 1])
                ->unique('unit_name')
                ->values();

            foreach ($units as $u) {
                DB::table('inventory_item_units')->insert([
                    'inventory_item_id' => $item->id,
                    'unit_name' => $u['unit_name'],
                    'conversion_to_minimum' => $u['conversion_to_minimum'],
                    'is_base' => $u['unit_name'] === $unit,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $item->fresh('units');
        }, 3);
    }

    /**
     * 拍单入库：调用通用 OpenAI 兼容多模态视觉接口识别采购单据图片并匹配本院/市场药品档案
     */
    public function recognizePhoto(object $user, ?UploadedFile $image, bool $demoSample = false): array
    {
        if ($demoSample) {
            return $this->matchImportedLines(
                $user,
                '桂康医药有限公司（示例随货同行单）',
                [
                    [
                        'name' => '阿莫西林胶囊',
                        'specification' => '0.25g*24粒',
                        'manufacturer' => '珠海联邦制药股份有限公司',
                        'approval_number' => '国药准字H44021351',
                        'batch_no' => now()->format('Ym').'01',
                        'expiry_date' => now()->addMonths(22)->format('Y-m-d'),
                        'quantity' => 20,
                        'unit' => '盒',
                        'unit_cost' => 11.50,
                    ],
                    [
                        'name' => '布洛芬缓释胶囊',
                        'specification' => '0.3g*20粒',
                        'manufacturer' => '中美天津史克制药有限公司',
                        'approval_number' => '国药准字H10900089',
                        'batch_no' => now()->format('Ym').'02',
                        'expiry_date' => now()->addMonths(24)->format('Y-m-d'),
                        'quantity' => 15,
                        'unit' => '盒',
                        'unit_cost' => 16.80,
                    ],
                    [
                        'name' => '蒙脱石散',
                        'specification' => '3g*10袋',
                        'manufacturer' => '博福-益普生(天津)制药有限公司',
                        'approval_number' => '国药准字H20000690',
                        'batch_no' => now()->format('Ym').'03',
                        'expiry_date' => now()->addMonths(18)->format('Y-m-d'),
                        'quantity' => 30,
                        'unit' => '盒',
                        'unit_cost' => 12.20,
                    ],
                ],
                'DEMO-'.now()->format('Ymd'),
                now()->format('Y-m-d'),
                'demo'
            );
        }

        if (! $image) {
            throw new InventoryException('请上传采购单据图片', 422, 42271);
        }

        $config = config('services.vision_ai', []);
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://dashscope.aliyuncs.com/compatible-mode/v1'), '/');
        $model = trim((string) ($config['model'] ?? 'qwen-vl-max-latest'));
        $timeout = max(15, (int) ($config['timeout'] ?? 90));
        $maxTokens = max(512, (int) ($config['max_tokens'] ?? 4096));
        $temperature = (float) ($config['temperature'] ?? 0.1);

        if ($apiKey === '') {
            throw new InventoryException(
                '尚未配置视觉识别 AI（请在后端 .env 中填写 VISION_AI_API_KEY、VISION_AI_BASE_URL 与 VISION_AI_MODEL，或点击「体验示例单据」预览拍单入库流程）',
                422,
                42272
            );
        }

        $mime = $image->getMimeType() ?: 'image/jpeg';
        $rawBytes = file_get_contents($image->getRealPath());
        if ($rawBytes === false || $rawBytes === '') {
            throw new InventoryException('无法读取上传的图片内容', 422, 42273);
        }
        $dataUri = "data:{$mime};base64,".base64_encode($rawBytes);

        $prompt = <<<'PROMPT'
你是诊所医药采购单据识别助手。请仔细识别图片中的药品/医疗耗材采购随货同行单、送货单或采购发票，仅返回一个合法 JSON 对象（不要输出任何多余解释或 Markdown 标记），字段结构如下：
{
  "supplier_name": "供应商/销货单位名称，未识别则为空字符串",
  "invoice_no": "单据号或发票号，未识别则为空字符串",
  "receipt_date": "单据日期，格式 YYYY-MM-DD，未识别则为空字符串",
  "items": [
    {
      "name": "药品通用名或耗材名称（必填）",
      "specification": "规格型号，如 0.25g*24粒",
      "manufacturer": "生产厂家/产地",
      "approval_number": "批准文号/国药准字",
      "batch_no": "生产批号",
      "expiry_date": "有效期至，统一转为 YYYY-MM-DD（若仅到月则补全该月最后一天，未识别则为空字符串）",
      "quantity": 10,
      "unit": "包装单位，如 盒/瓶/支/袋",
      "unit_cost": 12.50
    }
  ]
}
要求：
1. quantity 和 unit_cost 必须为数字类型；若只有总金额和数量，请计算 unit_cost = 总金额 / 数量并保留两位小数。
2. 过滤掉合计行、表头、备注行，仅保留商品明细行。
3. 严禁编造图片中不存在的商品。
PROMPT;

        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                            ],
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('Vision AI receipt recognition request failed', ['error' => $e->getMessage()]);
            throw new InventoryException('视觉 AI 服务连接失败：'.$e->getMessage(), 502, 50271);
        }

        if (! $response->successful()) {
            $detail = (string) ($response->json('error.message') ?? $response->json('message') ?? $response->body());
            Log::warning('Vision AI receipt recognition non-2xx', [
                'status' => $response->status(),
                'detail' => Str::limit($detail, 400),
            ]);
            throw new InventoryException(
                '视觉 AI 识别失败（HTTP '.$response->status().'）：'.Str::limit(trim($detail), 180),
                502,
                50272
            );
        }

        $content = $this->extractMessageContent($response->json('choices.0.message.content'));
        $parsed = $this->parseJsonObject($content);
        if (! is_array($parsed) || ! isset($parsed['items']) || ! is_array($parsed['items'])) {
            throw new InventoryException('AI 返回内容无法解析为采购单明细，请尝试更换更清晰的单据照片', 422, 42274);
        }

        return $this->matchImportedLines(
            $user,
            isset($parsed['supplier_name']) ? (string) $parsed['supplier_name'] : null,
            $parsed['items'],
            isset($parsed['invoice_no']) ? (string) $parsed['invoice_no'] : null,
            isset($parsed['receipt_date']) ? (string) $parsed['receipt_date'] : null,
            'vision_ai',
            $model
        );
    }

    /**
     * 将拍单识别或 Excel 解析得到的采购明细与本院库存档案 + 市场标准药品库进行智能匹配
     */
    public function matchImportedLines(
        object $user,
        ?string $supplierName,
        array $rawItems,
        ?string $invoiceNo = null,
        ?string $receiptDate = null,
        string $source = 'excel',
        ?string $model = null
    ): array {
        $clinicId = $this->ledger->clinicId($user);

        // 1. 匹配供应商
        $matchedSupplier = null;
        $trimmedSupplier = trim((string) $supplierName);
        if ($trimmedSupplier !== '') {
            $suppliers = DB::table('suppliers')
                ->where('clinic_id', $clinicId)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->get(['id', 'supplier_name']);
            $lowerSupplier = mb_strtolower($trimmedSupplier);
            foreach ($suppliers as $sup) {
                $supName = mb_strtolower(trim((string) $sup->supplier_name));
                if ($supName === $lowerSupplier || str_contains($supName, $lowerSupplier) || str_contains($lowerSupplier, $supName)) {
                    $matchedSupplier = [
                        'id' => (int) $sup->id,
                        'supplier_name' => (string) $sup->supplier_name,
                    ];
                    break;
                }
            }
        }

        // 2. 加载当前诊所所有启用中的库存档案，供快速匹配
        $clinicItems = InventoryItem::query()
            ->where('clinic_id', $clinicId)
            ->where('enabled', true)
            ->get();

        $defaultExpiry = now()->addYears(2)->format('Y-m-d');
        $matchedRows = [];
        $summary = ['total' => 0, 'clinic' => 0, 'market' => 0, 'unmatched' => 0];

        foreach ($rawItems as $index => $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $name = trim((string) ($raw['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $spec = trim((string) ($raw['specification'] ?? $raw['spec'] ?? ''));
            $manufacturer = trim((string) ($raw['manufacturer'] ?? ''));
            $approvalNo = trim((string) ($raw['approval_number'] ?? ''));
            $batchNo = trim((string) ($raw['batch_no'] ?? ''));
            $expiryDate = $this->normalizeDate((string) ($raw['expiry_date'] ?? '')) ?: $defaultExpiry;
            $quantity = max(1, (float) ($raw['quantity'] ?? 1));
            $unit = trim((string) ($raw['unit'] ?? '')) ?: '盒';
            $unitCost = max(0, round((float) ($raw['unit_cost'] ?? 0), 2));

            $clinicMatch = $this->findClinicItemMatch($clinicItems, $name, $spec);
            $marketMatch = null;
            $matchStatus = 'unmatched';

            if ($clinicMatch) {
                $matchStatus = 'clinic';
                if ($unitCost <= 0 && (float) $clinicMatch->reference_cost > 0) {
                    $unitCost = round((float) $clinicMatch->reference_cost, 2);
                }
            } else {
                $searchKeyword = $approvalNo !== '' ? $approvalNo : $name;
                $candidates = $this->marketCatalog->search($user, $searchKeyword, 3);
                if (empty($candidates) && $approvalNo !== '') {
                    $candidates = $this->marketCatalog->search($user, $name, 3);
                }
                if (! empty($candidates)) {
                    $best = $candidates[0];
                    if (! empty($best['existing_inventory_item_id'])) {
                        $clinicMatch = $clinicItems->firstWhere('id', (int) $best['existing_inventory_item_id']);
                        if ($clinicMatch) {
                            $matchStatus = 'clinic';
                        }
                    }
                    if (! $clinicMatch) {
                        $matchStatus = 'market';
                        $marketMatch = [
                            'catalog_key' => $best['catalog_key'] ?? null,
                            'medicine_id' => $best['medicine_id'] ?? null,
                            'display_name' => $best['display_name'] ?? $best['generic_name'] ?? $name,
                            'generic_name' => $best['generic_name'] ?? $name,
                            'spec' => $best['spec'] ?? $spec,
                            'manufacturer' => $best['manufacturer'] ?? $manufacturer,
                            'approval_number' => $best['approval_number'] ?? $approvalNo,
                            'reference_purchase_price' => (float) ($best['reference_purchase_price'] ?? 0),
                        ];
                        if ($unitCost <= 0 && $marketMatch['reference_purchase_price'] > 0) {
                            $unitCost = round($marketMatch['reference_purchase_price'], 2);
                        }
                    }
                }
            }

            if ($batchNo === '') {
                $batchNo = now()->format('Ym').str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            }

            $summary['total']++;
            $summary[$matchStatus]++;

            $matchedRows[] = [
                'row_index' => $index + 1,
                'name' => $name,
                'specification' => $spec,
                'manufacturer' => $manufacturer,
                'approval_number' => $approvalNo,
                'batch_no' => $batchNo,
                'expiry_date' => $expiryDate,
                'quantity' => $quantity,
                'unit' => $unit,
                'unit_cost' => $unitCost,
                'match_status' => $matchStatus,
                'inventory_item_id' => $clinicMatch?->id,
                'matched_item_name' => $clinicMatch?->name,
                'matched_item_unit' => $clinicMatch?->minimum_unit,
                'market_match' => $marketMatch,
            ];
        }

        return [
            'source' => $source,
            'model' => $model,
            'supplier_name' => $trimmedSupplier,
            'matched_supplier' => $matchedSupplier,
            'invoice_no' => trim((string) $invoiceNo),
            'receipt_date' => $this->normalizeDate((string) $receiptDate) ?: now()->format('Y-m-d'),
            'summary' => $summary,
            'items' => $matchedRows,
        ];
    }

    private function findClinicItemMatch($clinicItems, string $name, string $spec): ?InventoryItem
    {
        $needle = $this->normalizeText($name);
        $specNeedle = $this->normalizeText($spec);
        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach ($clinicItems as $item) {
            $itemName = $this->normalizeText((string) $item->name);
            $genericName = $this->normalizeText((string) $item->generic_name);
            $itemSpec = $this->normalizeText((string) $item->specification);

            $score = 0;
            if ($itemName === $needle || ($genericName !== '' && $genericName === $needle)) {
                $score = 100;
            } elseif (str_contains($itemName, $needle) || str_contains($needle, $itemName)
                || ($genericName !== '' && (str_contains($genericName, $needle) || str_contains($needle, $genericName)))) {
                $score = 70;
            }

            if ($score > 0 && $specNeedle !== '' && $itemSpec !== '') {
                if ($itemSpec === $specNeedle) {
                    $score += 20;
                } elseif (str_contains($itemSpec, $specNeedle) || str_contains($specNeedle, $itemSpec)) {
                    $score += 10;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $item;
            }
        }

        return $bestScore >= 70 ? $best : null;
    }

    private function normalizeText(string $value): string
    {
        return preg_replace('/[\s（）()\[\]【】·\-_,，。]/u', '', mb_strtolower(trim($value))) ?? '';
    }

    private function normalizeDate(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/^(\d{4})[-\/.年](\d{1,2})[-\/.月](\d{1,2})/', $trimmed, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }
        if (preg_match('/^(\d{4})[-\/.年](\d{1,2})/', $trimmed, $m)) {
            $year = (int) $m[1];
            $month = max(1, min(12, (int) $m[2]));
            $day = cal_days_in_month(CAL_GREGORIAN, $month, $year);

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        return null;
    }

    private function extractMessageContent(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }
        if (is_array($content)) {
            $parts = [];
            foreach ($content as $chunk) {
                if (is_array($chunk) && isset($chunk['text']) && is_string($chunk['text'])) {
                    $parts[] = $chunk['text'];
                }
            }

            return implode("\n", $parts);
        }

        return '';
    }

    private function parseJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $trimmed, $m)) {
            $trimmed = $m[1];
        } else {
            $start = strpos($trimmed, '{');
            $end = strrpos($trimmed, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $trimmed = substr($trimmed, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($trimmed, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function generateItemCode(int $clinicId, string $prefix): string
    {
        do {
            $code = $prefix.now()->format('ymd').strtoupper(Str::random(4));
        } while (InventoryItem::where('clinic_id', $clinicId)->where('item_code', $code)->exists());

        return $code;
    }
}
