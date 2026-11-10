<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Drug\DrugCategory;

class GetDrugListFilter extends QueryFilter
{
    /**
     * 按药品名称搜索
     * @param string $value
     * @return Builder
     */
    public function name(string $value): Builder
    {
        return $this->builder->where('name', 'like', "%{$value}%");
    }

    /**
     * 按规格搜索
     * @param string $value
     * @return Builder
     */
    public function spec(string $value): Builder
    {
        return $this->builder->where('spec', 'like', "%{$value}%");
    }

    /**
     * 按生产厂家搜索
     * @param string $value
     * @return Builder
     */
    public function manufacturer(string $value): Builder
    {
        return $this->builder->where('manufacturer', 'like', "%{$value}%");
    }

    /**
     * 按批次号搜索
     * @param string $value
     * @return Builder
     */
    public function batchNo(string $value): Builder
    {
        return $this->builder->where('batch_no', 'like', "%{$value}%");
    }

    /**
     * 按药品类型筛选
     * @param string $value
     * @return Builder
     */
    public function type(string $value): Builder
    {
        return $this->builder->where('type', $value);
    }

    /** Flat directory groups, separate from the prescription editor's broad kinds. */
    public function catalogGroup(string $value): Builder
    {
        if (in_array($value, ['herbal', 'infusion', 'external'], true)) {
            return $this->prescriptionKind($value);
        }
        $this->prescriptionKind('western');
        $proprietary = fn ($query) => $query->whereRaw("TRIM(COALESCE(type, '')) = ?", ['中成药'])
            ->orWhereHas('medicine', fn ($medicine) => $medicine->where('type', '中成药'))
            ->orWhereHas('category', fn ($category) => $category->where('name', '中成药'));
        if ($value === 'proprietary') {
            $this->builder->where($proprietary);
        } else {
            $this->builder->whereNot($proprietary);
        }

        return $this->builder;
    }

    /**
     * 按状态筛选
     * @param int $value
     * @return Builder
     */
    public function status(int $value): Builder
    {
        return $this->builder->where('status', $value);
    }

    /**
     * 按诊所ID筛选
     * @param int $value
     * @return Builder
     */
    public function clinicId(int $value): Builder
    {
        return $this->builder->where('clinic_id', $value);
    }

    /**
     * 库存低于预警值
     * @param bool $value
     * @return Builder
     */
    public function lowStock(bool $value): Builder
    {
        if ($value) {
            return $this->builder->whereColumn('stock', '<', 'warning_stock');
        }
        return $this->builder;
    }

    /**
     * 即将过期（30天内）
     * @param bool $value
     * @return Builder
     */
    public function expiringSoon(bool $value): Builder
    {
        if ($value) {
            return $this->builder->whereNotNull('expiry_date')
                ->where('expiry_date', '<=', now()->addDays(30));
        }
        return $this->builder;
    }

    /**
     * 按药品分类筛选（包含子分类）
     * @param int $value
     * @return Builder
     */
    public function categoryId($value)
    {
        // 确保 value 是整数
        $value = (int)$value;
        $ids = [$value];
        $this->getAllChildrenIds($value, $ids);
        return $this->builder->whereIn('category_id', $ids);
    }

    /**
     * 递归获取子分类ID
     */
    private function getAllChildrenIds($parentId, &$ids)
    {
        $children = DrugCategory::where('parent_id', $parentId)->pluck('id');
        foreach ($children as $childId) {
            $ids[] = $childId;
            $this->getAllChildrenIds($childId, $ids);
        }
    }

    /**
     * 按关键词搜索（名称、规格、厂家）
     * @param string $value
     * @return Builder
     */
    public function keyword(string $value): Builder
    {
        return $this->builder->where(function ($q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
                ->orWhere('generic_name', 'like', "%{$value}%")
                ->orWhere('code', 'like', "%{$value}%")
                ->orWhere('medicare_code', 'like', "%{$value}%")
                ->orWhere('spec', 'like', "%{$value}%")
                ->orWhere('manufacturer', 'like', "%{$value}%");
        });
    }

    /** 处方选药只筛选对应类别，仍由控制器限定诊所范围。 */
    public function prescriptionKind(string $value): Builder
    {
        $herbal = fn ($query) => $query->whereIn('name', ['中草药', '中药饮片', '中药颗粒']);
        if ($value === 'herbal') {
            return $this->builder->whereHas('category', $herbal);
        }
        $this->builder->whereDoesntHave('category', $herbal);
        // 药品目录展示全部成药，包含注射剂和外用药，不包含中药饮片。
        if ($value === 'catalog') {
            return $this->builder;
        }
        $infusion = function ($query) {
            $query->where('name', 'like', '%注射%')
                ->orWhere('name', 'like', '%输液%')
                ->orWhereHas('medicine', fn ($medicine) => $medicine->where('dosage_form', 'like', '%注射%'));
        };
        $external = function ($query) {
            $query->where('name', 'like', '%膏%')->orWhere('name', 'like', '%贴%')
                ->orWhere('name', 'like', '%外用%')
                ->orWhereHas('medicine', fn ($medicine) => $medicine->whereIn('dosage_form', ['乳膏剂', '软膏剂', '贴剂', '搽剂']));
        };
        if ($value === 'infusion') {
            $this->builder->where($infusion);
        } elseif ($value === 'external') {
            $this->builder->where($external);
        } elseif ($value === 'western') {
            $this->builder->whereNot($infusion)->whereNot($external);
        }
        return $this->builder;
    }
}
