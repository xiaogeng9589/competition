<?php

namespace App\Traits;

trait PartialUpdateTrait
{
    /**
     * 过滤更新数据，只保留非null的字段
     * 
     * @param array $validated 验证后的数据
     * @param array $nullableFields 允许设置为null的字段列表
     * @return array 过滤后的更新数据
     */
    protected function filterUpdateData(array $validated, array $nullableFields = []): array
    {
        $updateData = [];
        
        foreach ($validated as $key => $value) {
            // 如果字段在允许为null的列表中，直接添加
            if (in_array($key, $nullableFields)) {
                $updateData[$key] = $value;
            } 
            // 否则只添加非null的值
            elseif ($value !== null) {
                $updateData[$key] = $value;
            }
        }
        
        return $updateData;
    }
}
