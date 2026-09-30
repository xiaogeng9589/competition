<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /**
     * 统一成功响应格式
     *
     * @param string $message 响应消息
     * @param array $data 响应数据
     * @param int $code 业务状态码
     * @param int $httpCode HTTP状态码
     * @return JsonResponse
     */
    protected function success(string $message = '操作成功', array $data = [], int $code = 200, int $httpCode = 200): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'msg' => $message,  // 🔧 改为 msg 以匹配前端期望
            'data' => $this->formatTimestamps($data)
        ], $httpCode);
    }

    /**
     * 统一错误响应格式
     *
     * @param string $message 错误消息
     * @param array $data 响应数据
     * @param int $code 业务状态码
     * @param int $httpCode HTTP状态码
     * @return JsonResponse
     */
    protected function error(string $message = '操作失败', array $data = [], int $code = 400, int $httpCode = 400): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'msg' => $message,  // 🔧 改为 msg 以匹配前端期望
            'data' => $this->formatTimestamps($data)
        ], $httpCode);
    }

    /**
     * 资源创建成功响应
     *
     * @param string $message 响应消息
     * @param array $data 响应数据
     * @param int $code 业务状态码
     * @return JsonResponse
     */
    protected function created(string $message = '创建成功', array $data = [], int $code = 201): JsonResponse
    {
        return $this->success($message, $data, $code, 201);
    }

    /**
     * 未授权响应
     *
     * @param string $message 错误消息
     * @param array $data 响应数据
     * @param int $code 业务状态码
     * @return JsonResponse
     */
    protected function unauthorized(string $message = '未授权', array $data = [], int $code = 401): JsonResponse
    {
        return $this->error($message, $data, $code, 401);
    }

    /**
     * 分页数据响应
     *
     * @param \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator 分页器对象
     * @param string $message 响应消息
     * @return JsonResponse
     */
    protected function paginateData($paginator, string $message = '获取列表成功'): JsonResponse
    {
        return $this->success($message, [
            'list' => $paginator->items(),      // 列表数据
            'page' => $paginator->currentPage(), // 当前页码
            'size' => $paginator->perPage(),       // 每页条数
            'total' => $paginator->total()         // 总条数
        ]);
    }

    /**
     * 递归格式化数组中的时间戳为北京时间格式
     *
     * @param mixed $data 要格式化的数据
     * @return mixed
     */
    protected function formatTimestamps($data)
    {
        if ($data instanceof \DateTimeInterface) {
            $carbon = \Carbon\Carbon::instance($data);
            return $carbon->setTimezone('Asia/Shanghai')->format('Y-m-d H:i:s');
        }

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->formatTimestamps($value);
            }
        } elseif (is_object($data)) {
            // 处理对象（如模型实例）
            if (method_exists($data, 'toArray')) {
                $data = $data->toArray();
                return $this->formatTimestamps($data);
            }
        } elseif (is_string($data)) {
            // 检查是否为时间戳格式
            if ($this->isTimestamp($data)) {
                try {
                    $carbon = \Carbon\Carbon::parse($data)->setTimezone('Asia/Shanghai');
                    return $carbon->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    return $data; // 如果解析失败，返回原值
                }
            }
        }

        return $data;
    }

    /**
     * 检查字符串是否为时间戳格式
     *
     * @param string $value
     * @return bool
     */
    protected function isTimestamp($value): bool
    {
        // 检查常见的时间戳格式
        $patterns = [
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', // ISO 8601 格式
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', // MySQL datetime 格式
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d+Z$/', // ISO 8601 with microseconds
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }
}
