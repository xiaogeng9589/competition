<?php

namespace App\Services\Inventory;

use App\Models\Clinic\ClinicSetting;

class InventorySettingsService
{
    public static function defaults(): array
    {
        return [
            'stock_warning_enabled' => true,
            'stock_warning_mode' => 'quantity',
            'stock_warning_include_disabled' => false,
            'expiry_warning_enabled' => true,
            'expiry_warning_include_disabled' => false,
            'split_sale_enabled' => true,
            'thresholds' => ['western' => 3, 'herbal' => 200, 'granule' => 100, 'product' => 5, 'consumable' => 5],
        ];
    }

    public function settings(int $clinicId): array
    {
        $values = ClinicSetting::valuesForClinic($clinicId);

        return array_replace_recursive(self::defaults(), $values['inventory_options'] ?? [], ['expiry_warning_days' => $values['expiry_warning_days']]);
    }

    /** 查询中的 i / d 分别为库存档案和药品档案。未设置全局阈值时保留各档案原有预警线。 */
    public function thresholdExpression(int $clinicId): string
    {
        $saved = ClinicSetting::valuesForClinic($clinicId)['inventory_options'];
        if (! isset($saved['thresholds'])) {
            return 'i.warning_quantity';
        }
        $t = array_map('floatval', $this->settings($clinicId)['thresholds']);

        return "CASE WHEN i.item_type = 'consumable' THEN {$t['consumable']}
            WHEN d.id IS NULL THEN {$t['product']}
            WHEN EXISTS (SELECT 1 FROM drug_categories c WHERE c.id = d.category_id AND c.name = '中药颗粒') THEN {$t['granule']}
            WHEN EXISTS (SELECT 1 FROM drug_categories c WHERE c.id = d.category_id AND c.name IN ('中药饮片', '中草药')) THEN {$t['herbal']}
            ELSE {$t['western']} END";
    }
}
