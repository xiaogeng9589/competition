<?php

namespace App\Services;

use App\Filters\GetDrugListFilter;
use App\Models\Clinic\ClinicServiceItem;
use App\Models\Drug\DrugInfo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class AiPrescriptionFieldService
{
    public const FIELDS = ['drug_id', 'usage', 'dosage', 'dosage_unit', 'frequency', 'course', 'quantity', 'unit', 'group_no', 'remark', 'drop_rate', 'skin_test'];

    public function context(int $clinicId): array
    {
        $query = DrugInfo::where('clinic_id', $clinicId)->where('status', 1);
        $total = (clone $query)->count();
        $drugs = $query->with(['medicine', 'category'])->orderBy('id')->limit(300)->get();
        $kinds = $this->kinds($clinicId, $drugs->pluck('id')->all());

        return [
            'database_table' => 'prescription_drug_items',
            'database_fields' => array_values(array_intersect(self::FIELDS, Schema::getColumnListing('prescription_drug_items'))),
            'catalog_total' => $total, 'catalog_truncated' => $total > 300,
            'service_storage' => 'patient_visit_records.prescription_editor.services',
            'service_line_fields' => ['id', 'quantity', 'frequency', 'days', 'remark'],
            'herbal_regimen_storage' => 'patient_visit_records.prescription_editor.regimen',
            'herbal_regimen_fields' => ['doses', 'dailyDoses', 'form', 'processing', 'usage', 'frequency', 'volume'],
            'herbal_regimen_options' => ['dailyDoses' => [1, 2], 'form' => ['饮片', '颗粒'], 'max_doses' => 99, 'usage' => ['煎服', '冲服', '外用']],
            'service_catalog_total' => ClinicServiceItem::where('clinic_id', $clinicId)->where('enabled', true)->count(),
            'service_catalog_limit' => 200,
            'services' => ClinicServiceItem::where('clinic_id', $clinicId)->where('enabled', true)->orderBy('id')->limit(200)->get(['id', 'name', 'category', 'type', 'price'])->toArray(),
            'catalog' => $drugs->map(fn ($drug) => [
                'drug_id' => $drug->id, 'drug_name' => $drug->name, 'spec' => $drug->spec,
                'unit' => $drug->unit, 'stock' => $drug->stock,
                'prescription_kind' => $kinds[$drug->id] ?? null, 'category_name' => $drug->category?->name,
                'dosage_form' => $drug->medicine?->dosage_form,
                'archive_dosage' => $drug->medicine?->dosage,
                'archive_dosage_unit' => $drug->medicine?->dosage_unit,
                'default_usage' => $drug->usage ?: $drug->medicine?->default_usage,
                'default_dosage' => $drug->dosage ?: $drug->medicine?->default_dosage,
                'default_dosage_unit' => $drug->dosage_unit ?: $drug->medicine?->default_dosage_unit,
                'default_frequency' => $drug->frequency ?: $drug->medicine?->default_frequency,
                'default_days' => $drug->default_days ?: $drug->medicine?->default_days,
                'default_remark' => $drug->remark ?: $drug->medicine?->default_remark,
                'min_pack_unit' => $drug->min_pack_unit, 'min_pack_qty' => $drug->min_pack_qty,
                'allowed_dosage_units' => $this->dosageUnits($drug),
                'supports_automatic_split_conversion' => false,
            ])->all(),
            'skin_test_options_for_ai' => ['需皮试', null],
            'usage_options' => ['口服', '含服', '舌下含服', '嚼服', '外用', '贴敷', '外敷', '局部外用', '滴眼', '滴鼻', '雾化吸入', '静脉滴注', '静脉注射', '肌内注射', '皮下注射', '泵入', '煎服', '冲服'],
            'field_meanings' => [
                'dosage' => '单次剂量；中药饮片为每剂克数', 'dosage_unit' => '单次剂量单位，不能把包装单位当作剂量单位',
                'quantity' => '按库存单位计的总数量；饮片为全部剂数的总克数',
                'unit' => '必须与该药品库存单位一致，不自动拆零换算', 'course' => '成药/输注/外治为用药天数；饮片为总剂数',
            ],
        ];
    }

    public function resolve(array $input, int $clinicId): array
    {
        $data = Validator::make($input, [
            'items' => 'present|array|max:30', 'services' => 'present|array|max:30',
            'herbal_regimen' => 'nullable|array:doses,dailyDoses,form,processing,usage,frequency,volume',
            'herbal_regimen.doses' => 'nullable|integer|min:1|max:99',
            'herbal_regimen.dailyDoses' => 'nullable|integer|in:1,2',
            'herbal_regimen.volume' => 'nullable|numeric|gt:0|max:5000',
            'herbal_regimen.form' => 'nullable|in:饮片,颗粒',
            'herbal_regimen.processing' => 'nullable|boolean',
            'herbal_regimen.usage' => 'nullable|string|max:50',
            'herbal_regimen.frequency' => 'nullable|string|max:50',
            'services.*' => 'required|array:service_item_id,service_name,quantity,frequency,days,remark',
            'services.*.service_item_id' => 'required|integer|min:1|distinct', 'services.*.service_name' => 'required|string|max:100',
            'services.*.quantity' => 'required|numeric|gt:0|max:999', 'services.*.frequency' => 'required|string|max:50',
            'services.*.days' => 'required|integer|min:1|max:365', 'services.*.remark' => 'nullable|string|max:200',
        ], ['required' => ':attribute待核实，请先补全'], ['services.*.frequency' => '项目频次', 'services.*.days' => '项目天数', 'services.*.quantity' => '项目次数'])->validate();
        if (! count($data['items']) && ! count($data['services'])) {
            throw ValidationException::withMessages(['items' => '没有可填入的处方或项目明细']);
        }
        $projects = [];
        foreach ($data['services'] as $index => $line) {
            $project = ClinicServiceItem::where('clinic_id', $clinicId)->where('enabled', true)->find($line['service_item_id']);
            if (! $project || $project->name !== $line['service_name']) {
                throw ValidationException::withMessages(["services.$index" => '项目编号或名称与当前诊所项目库不一致']);
            }
            $projects[] = [...$project->toArray(), 'quantity' => $line['quantity'], 'frequency' => $line['frequency'], 'days' => $line['days'], 'remark' => $line['remark'] ?? ''];
        }

        $items = $data['items'] ? $this->resolveDrugs($data['items'], $clinicId) : [];
        $herbs = array_values(array_filter($items, fn ($item) => $item['prescription_kind'] === 'herbal'));
        $regimen = null;
        if ($herbs) {
            $given = $data['herbal_regimen'] ?? [];
            $first = $herbs[0];
            foreach (['doses' => $first['course'], 'form' => $first['herbal_form'], 'usage' => $first['usage'], 'frequency' => $first['frequency']] as $key => $value) {
                if (isset($given[$key]) && $given[$key] != $value) {
                    throw ValidationException::withMessages(['herbal_regimen' => '中药用法设置与药品明细不一致，请核对']);
                }
            }
            $regimen = ['doses' => (int) $first['course'], 'form' => $first['herbal_form'], 'usage' => $first['usage'], 'frequency' => $first['frequency'],
                'processing' => $given['processing'] ?? false, 'dailyDoses' => $given['dailyDoses'] ?? null, 'volume' => $given['volume'] ?? null];
        }

        return ['items' => $items, 'services' => $projects, 'herbal_regimen' => $regimen];
    }

    private function resolveDrugs(array $input, int $clinicId): array
    {
        $data = Validator::make(['items' => $input], [
            'items' => 'required|array|min:1|max:30',
            'items.*' => 'required|array:drug_id,drug_name,prescription_kind,usage,dosage,dosage_unit,frequency,course,quantity,unit,group_no,remark,drop_rate,skin_test',
            'items.*.drug_id' => 'required|integer|min:1|distinct',
            'items.*.drug_name' => 'required|string|max:100',
            'items.*.prescription_kind' => 'required|in:western,herbal,infusion,external',
            'items.*.usage' => 'required|string|max:50', 'items.*.dosage' => 'required|numeric|decimal:0,2|gt:0|max:99999',
            'items.*.dosage_unit' => 'required|string|max:20', 'items.*.frequency' => 'required|string|max:50',
            'items.*.course' => 'required|integer|min:1|max:365', 'items.*.quantity' => 'required|numeric|decimal:0,2|gt:0|max:9999',
            'items.*.unit' => 'required|string|max:20', 'items.*.group_no' => 'nullable|integer|min:0|max:99',
            'items.*.remark' => 'nullable|string|max:200', 'items.*.drop_rate' => 'nullable|string|max:50',
            'items.*.skin_test' => 'nullable|in:需皮试',
        ], ['required' => ':attribute待核实，请先补全处方字段'], ['items.*.usage' => '用法', 'items.*.dosage' => '单次剂量', 'items.*.dosage_unit' => '剂量单位', 'items.*.frequency' => '频次', 'items.*.course' => '疗程', 'items.*.quantity' => '总数量', 'items.*.unit' => '库存单位'])->validate();
        $ids = array_column($data['items'], 'drug_id');
        $drugs = DrugInfo::where('clinic_id', $clinicId)->where('status', 1)->whereIn('id', $ids)->with(['medicine', 'category'])->get()->keyBy('id');
        $kinds = $this->kinds($clinicId, $ids);
        $lines = [];
        foreach ($data['items'] as $index => $item) {
            $drug = $drugs->get($item['drug_id']);
            $fail = fn ($message) => throw ValidationException::withMessages(["items.$index" => $message]);
            if (! $drug || $drug->name !== $item['drug_name']) {
                $fail('药品编号或名称与当前诊所库存不一致，请重新生成');
            }
            if (($kinds[$drug->id] ?? null) !== $item['prescription_kind']) {
                $fail("{$drug->name}的处方类别不匹配");
            }
            if ($item['unit'] !== $drug->unit) {
                $fail("{$drug->name}的总数量单位须为库存单位{$drug->unit}，请核对换算");
            }
            if (in_array($item['unit'], ['盒', '袋', '瓶', '支'], true) && floor((float) $item['quantity']) != (float) $item['quantity']) {
                $fail("{$drug->name}的包装数量须为整数，当前不自动拆零换算");
            }
            if ($item['prescription_kind'] === 'infusion' && empty($item['group_no'])) {
                $fail("{$drug->name}的输注分组待核实");
            }
            if ($item['prescription_kind'] === 'external' && ! in_array($item['usage'], ['外用', '贴敷', '外敷', '涂擦', '涂抹', '局部外用'], true)) {
                $fail("{$drug->name}为外治药品，不能填入口服或注射用法");
            }
            if ($item['prescription_kind'] !== 'infusion' && preg_match('/注射|滴注/', $item['usage'])) {
                $fail("{$drug->name}的用法与非输注类别不符");
            }
            if ($item['prescription_kind'] === 'infusion' && ! in_array($item['usage'], ['静脉滴注', '静脉注射', '肌内注射', '皮下注射', '皮内注射', '泵入'], true)) {
                $fail("{$drug->name}需核对输注途径");
            }
            if (! in_array($this->canonicalUnit($item['dosage_unit']), array_map(fn ($unit) => $this->canonicalUnit($unit), $this->dosageUnits($drug)), true)) {
                $fail("{$drug->name}的单次剂量单位与药品档案不一致，请核对");
            }
            if ($item['dosage_unit'] === '盒' && $drug->unit === '盒' && $drug->min_pack_unit !== '盒') {
                $fail("{$drug->name}不能直接用包装盒作为单次剂量，请核对剂量单位");
            }
            if ($item['prescription_kind'] !== 'herbal' && $item['quantity'] < 0.1) {
                $fail("{$drug->name}的总数量低于编辑器可填写范围");
            }
            if ($item['prescription_kind'] === 'herbal' && ($item['course'] > 99 || ! in_array($item['usage'], ['煎服', '冲服', '外用'], true))) {
                $fail("{$drug->name}的剂数或用法超出中药编辑器范围");
            }
            if ($item['prescription_kind'] === 'herbal' && (! in_array($item['unit'], ['g', '克'], true) || ! in_array($item['dosage_unit'], ['g', '克'], true) || abs($item['quantity'] - $item['dosage'] * $item['course']) > 0.001)) {
                $fail("{$drug->name}的饮片总克数须等于每剂克数乘以总剂数");
            }
            $lines[] = [...$item, 'spec' => $drug->spec, 'price' => (float) $drug->sell_price,
                'stock' => (float) $drug->stock, 'category_name' => $drug->category?->name,
                'herbal_form' => $drug->category?->name === '中药颗粒' ? '颗粒' : '饮片',
                'stock_issue' => (float) $drug->stock <= 0 ? '无库存' : ((float) $drug->stock < $item['quantity'] ? '库存不足' : ''),
            ];
        }
        $herbs = array_values(array_filter($lines, fn ($line) => $line['prescription_kind'] === 'herbal'));
        if (count(array_unique(array_column($herbs, 'course'))) > 1 || count(array_unique(array_column($herbs, 'frequency'))) > 1 || count(array_unique(array_column($herbs, 'herbal_form'))) > 1) {
            throw ValidationException::withMessages(['items' => '同一中药处方的剂型、总剂数和服药频次须一致']);
        }

        return $lines;
    }

    private function dosageUnits(DrugInfo $drug): array
    {
        $declared = [];
        // Extract only units explicitly written in the database specification; do not calculate a dose.
        if (preg_match('/(?:[×xX*]|^)\s*\d+(?:\.\d+)?\s*(片|粒|袋|支|瓶|贴|丸|包)(?=\s*(?:\/|$))/u', (string) $drug->spec, $match)) {
            $declared[] = $match[1];
        }
        if (preg_match('/\d+(?:\.\d+)?\s*(mg|ml|g|毫克|毫升|克)(?=\s*(?:[×xX*\/]|$))/iu', (string) $drug->spec, $match)) {
            $declared[] = $match[1];
        }
        $units = [$drug->dosage_unit, $drug->medicine?->default_dosage_unit, $drug->medicine?->dosage_unit, $drug->min_pack_unit, ...$declared, $drug->unit];

        return array_values(array_unique(array_filter($units, fn ($unit) => is_string($unit) && trim($unit) !== '' && ($unit !== '盒' || $drug->min_pack_unit === '盒'))));
    }

    private function canonicalUnit(string $unit): string
    {
        return strtr(strtolower(trim($unit)), ['毫克' => 'mg', '毫升' => 'ml', '微克' => 'μg', '克' => 'g']);
    }

    private function kinds(int $clinicId, array $ids): array
    {
        $result = [];
        foreach (['western', 'proprietary', 'external', 'infusion', 'herbal'] as $kind) {
            $query = DrugInfo::where('clinic_id', $clinicId)->where('status', 1)->whereIn('id', $ids);
            foreach ((new GetDrugListFilter($query, ['catalog_group' => $kind]))->apply()->pluck('id') as $id) {
                $result[$id] = $kind === 'proprietary' ? 'western' : $kind;
            }
        }

        return $result;
    }
}
