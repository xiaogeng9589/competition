<?php

namespace App\Imports;

use App\Models\Drug\Medicine;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\Log;

/**
 * 医保药品目录导入
 *
 * 支持的 Excel 列名（表头）：
 *   医保编码, 药品名称, 剂型, 规格, 生产厂家, 批准文号,
 *   医保类别(甲/乙/丙), 目录分类, 挂网价, 限价, 结算方式, 备注
 *
 * 导入逻辑：
 *   1. 按「批准文号」匹配已有档案 → 更新医保信息
 *   2. 按「药品名称 + 生产厂家」匹配 → 更新医保信息
 *   3. 无匹配 → 新建药品档案
 */
class MedicineInsuranceImport implements ToArray, WithHeadingRow, WithChunkReading
{
    protected int $created = 0;
    protected int $updated = 0;
    protected int $skipped = 0;
    protected array $errors = [];

    /**
     * Excel 列名映射（支持多种表头写法）
     */
    private function mapRow(array $row): array
    {
        return [
            'code'         => $row['医保编码'] ?? $row['yb_code'] ?? $row['medical_insurance_code'] ?? null,
            'name'         => $row['药品名称'] ?? $row['通用名'] ?? $row['generic_name'] ?? null,
            'dosage_form'  => $row['剂型'] ?? $row['dosage_form'] ?? null,
            'spec'         => $row['规格'] ?? $row['spec'] ?? null,
            'manufacturer' => $row['生产厂家'] ?? $row['生产企业'] ?? $row['manufacturer'] ?? null,
            'approval'     => $row['批准文号'] ?? $row['approval_number'] ?? null,
            'type'         => $row['医保类别'] ?? $row['甲乙类'] ?? $row['insurance_type'] ?? null,
            'category'     => $row['目录分类'] ?? $row['insurance_category'] ?? null,
            'price'        => $row['挂网价'] ?? $row['参考价'] ?? $row['medical_insurance_price'] ?? null,
            'limit_price'  => $row['限价'] ?? $row['最高限价'] ?? $row['medical_insurance_limit_price'] ?? null,
            'settlement'   => $row['结算方式'] ?? $row['medical_insurance_settlement'] ?? null,
            'remark'       => $row['备注'] ?? $row['限定支付范围'] ?? $row['insurance_remark'] ?? null,
        ];
    }

    public function array(array $rows): void
    {
        foreach ($rows as $index => $row) {
            try {
                $mapped = $this->mapRow($row);

                // 跳过空行
                if (empty($mapped['name'])) {
                    $this->skipped++;
                    continue;
                }

                // 准备医保更新数据
                $insuranceData = [
                    'medical_insurance_code'         => $mapped['code'],
                    'medical_insurance_name'         => $mapped['name'],
                    'medical_insurance_spec'         => $mapped['spec'],
                    'medical_insurance_manufacturer' => $mapped['manufacturer'],
                    'medical_insurance_approval'     => $mapped['approval'],
                    'medical_insurance_price'        => $mapped['price'],
                    'medical_insurance_limit_price'  => $mapped['limit_price'],
                    'insurance_type'                 => $this->normalizeInsuranceType($mapped['type']),
                    'insurance_category'             => $mapped['category'],
                    'insurance_remark'               => $mapped['remark'],
                ];

                if ($mapped['settlement']) {
                    $insuranceData['medical_insurance_settlement'] = $this->normalizeSettlement($mapped['settlement']);
                }

                // 匹配策略1：按批准文号
                $medicine = null;
                if (!empty($mapped['approval'])) {
                    $medicine = Medicine::where('approval_number', $mapped['approval'])->first();
                }

                // 匹配策略2：按名称 + 厂家
                if (!$medicine && !empty($mapped['name']) && !empty($mapped['manufacturer'])) {
                    $medicine = Medicine::where('generic_name', $mapped['name'])
                        ->where('manufacturer', 'like', '%' . $mapped['manufacturer'] . '%')
                        ->first();
                }

                // 匹配策略3：仅按名称
                if (!$medicine && !empty($mapped['name'])) {
                    $medicine = Medicine::where('generic_name', $mapped['name'])->first();
                }

                if ($medicine) {
                    // 更新已有档案的医保信息
                    $medicine->update(array_filter($insuranceData, fn($v) => $v !== null));
                    $this->updated++;
                } else {
                    // 新建档案
                    Medicine::create(array_merge([
                        'generic_name'      => $mapped['name'],
                        'trade_name'        => $mapped['name'],
                        'approval_number'   => $mapped['approval'] ?? ('YB-' . ($mapped['code'] ?? uniqid())),
                        'type'              => $this->guessType($mapped['category']),
                        'dosage_form'       => $mapped['dosage_form'] ?? '其他',
                        'manufacturer'      => $mapped['manufacturer'] ?? '未知',
                        'min_pack_qty'      => 1,
                        'min_pack_unit'     => '盒',
                        'pack_unit'         => '盒',
                        'prescription_type' => '处方药',
                        'retail_price'      => $mapped['price'] ?? 0,
                        'status'            => 1,
                    ], array_filter($insuranceData, fn($v) => $v !== null)));
                    $this->created++;
                }
            } catch (\Exception $e) {
                $this->errors[] = "第 " . ($index + 2) . " 行: " . $e->getMessage();
                Log::warning('医保药品导入失败', [
                    'row' => $index + 2,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }

    /**
     * 标准化医保类别
     */
    private function normalizeInsuranceType(?string $type): ?string
    {
        if (!$type) {
            return null;
        }
        $type = trim($type);
        if (str_contains($type, '甲')) {
            return '甲类';
        }
        if (str_contains($type, '乙')) {
            return '乙类';
        }
        if (str_contains($type, '丙')) {
            return '丙类';
        }
        return $type;
    }

    /**
     * 标准化结算方式
     */
    private function normalizeSettlement(?string $settlement): string
    {
        if (!$settlement) {
            return '优先统筹';
        }
        if (str_contains($settlement, '统筹')) {
            return '优先统筹';
        }
        if (str_contains($settlement, '个账')) {
            return '优先个账';
        }
        return '不过医保';
    }

    /**
     * 根据目录分类推断药品类型
     */
    private function guessType(?string $category): string
    {
        if (!$category) {
            return '化学药';
        }
        if (str_contains($category, '中成药')) {
            return '中成药';
        }
        if (str_contains($category, '中药饮片') || str_contains($category, '中药')) {
            return '中药饮片';
        }
        if (str_contains($category, '生物')) {
            return '生物制品';
        }
        return '化学药';
    }

    public function getResult(): array
    {
        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'errors'  => $this->errors,
            'total'   => $this->created + $this->updated + $this->skipped,
        ];
    }
}
