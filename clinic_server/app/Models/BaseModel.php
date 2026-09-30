<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Filterable;

abstract class BaseModel extends Model
{
    use SoftDeletes, Filterable;

    /**
     * 为数组/JSON序列化准备日期格式 - 统一为北京时间
     *
     * @param  \DateTimeInterface  $date
     * @return string
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        // 将 DateTimeInterface 转换为 Carbon 实例以确保有 setTimezone 方法
        $carbon = \Carbon\Carbon::instance($date);
        return $carbon->setTimezone('Asia/Shanghai')->format('Y-m-d H:i:s');
    }
}