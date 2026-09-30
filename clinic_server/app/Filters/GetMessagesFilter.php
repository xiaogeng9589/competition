<?php

namespace App\Filters;

class GetMessagesFilter extends QueryFilter
{
    /**
     * 按已读/未读筛选
     */
    public function isRead($value)
    {
        return $this->builder->where('is_read', $value);
    }

    /**
     * 按消息类型筛选
     */
    public function type($value)
    {
        return $this->builder->where('type', $value);
    }
}
