<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class QueryFilter
{
    /**
     * @var array
     */
    protected $filters;

    /**
     * @var Builder
     */
    protected $builder;

    /**
     * QueryFilter constructor.
     *
     * @param Builder $builder
     * @param Request|array $filters
     */
    public function __construct(Builder $builder, $filters = [])
    {
        $this->builder = $builder;
        
        // 支持传入 Request 对象或数组
        if ($filters instanceof Request) {
            $this->filters = $filters->all();
        } elseif (is_array($filters)) {
            $this->filters = $filters;
        } else {
            $this->filters = [];
        }
    }

    /**
     * 应用过滤器
     *
     * @return Builder
     */
    public function apply(): Builder
    {
        foreach ($this->filters() as $name => $value) {
            // 跳过空值、null值和空字符串
            if ($this->shouldSkipFilter($value)) {
                continue;
            }

            $methodName = $this->getMethodName($name);
            
            if (method_exists($this, $methodName)) {
                $this->$methodName($value);
            }
        }

        return $this->builder;
    }

    /**
     * 判断是否应该跳过该过滤条件
     *
     * @param mixed $value
     * @return bool
     */
    protected function shouldSkipFilter($value): bool
    {
        // 跳过 null 值
        if ($value === null) {
            return true;
        }

        // 跳过空字符串（但保留 '0' 和 0）
        if ($value === '') {
            return true;
        }

        // 跳过空数组
        if (is_array($value) && empty($value)) {
            return true;
        }

        return false;
    }

    /**
     * 获取所有请求参数
     *
     * @return array
     */
    protected function filters(): array
    {
        return $this->filters;
    }

    /**
     * 将参数名转换为驼峰命名的方法名
     *
     * @param string $name
     * @return string
     */
    protected function getMethodName(string $name): string
    {
        // 将下划线命名转换为驼峰命名
        // 例如：clinic_id -> clinicId
        return lcfirst(str_replace('_', '', ucwords($name, '_')));
    }
}
