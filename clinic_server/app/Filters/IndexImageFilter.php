<?php

namespace App\Filters;

class IndexImageFilter extends QueryFilter
{
    /**
     * 按创建者ID筛选
     */
    public function creatorId($value)
    {
        return $this->builder->where('creator_id', $value);
    }

    /**
     * 按是否默认筛选
     */
    public function isDefault($value)
    {
        return $this->builder->where('is_default', $value);
    }

    /**
     * 按文件类型筛选
     */
    public function mimeType($value)
    {
        return $this->builder->where('mime_type', 'like', "%{$value}%");
    }

    /**
     * 按文件名筛选
     */
    public function name($value)
    {
        return $this->builder->where('name', 'like', "%{$value}%");
    }
}
