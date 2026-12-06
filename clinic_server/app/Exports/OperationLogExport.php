<?php

namespace App\Exports;

use App\Models\System\OperationLog;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OperationLogExport implements FromCollection, WithHeadings, WithMapping
{
    protected $clinicId;
    protected $startTime;
    protected $endTime;
    protected $organizationId;
    
    public function __construct($clinicId, $startTime, $endTime, $organizationId = null)
    {
        $this->clinicId = $clinicId;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->organizationId = $organizationId;
    }
    
    /**
     * 获取要导出的数据集合
     * @return \Illuminate\Support\Collection
     */
    public function collection(): Enumerable
    {
        $query = OperationLog::query()
            ->whereBetween('operation_time', [$this->startTime, $this->endTime]);
        
        // 如果不是超级管理员，只导出指定诊所的日志
        if ($this->organizationId) {
            $query->where('organization_id', $this->organizationId);
        } elseif ($this->clinicId) {
            $query->where('clinic_id', $this->clinicId);
        }
        
        return $query->with(['user', 'clinic'])->orderBy('operation_time', 'desc')->get();
    }
    
    /**
     * 设置Excel表头
     * @return array
     */
    public function headings(): array
    {
        return [
            '日志ID',
            '诊所ID',
            '诊所名称',
            '操作用户ID',
            '操作用户名',
            '操作类型',
            '操作描述',
            '操作IP',
            '操作时间'
        ];
    }
    
    /**
     * 映射数据行
     * @param mixed $row
     * @return array
     */
    public function map(mixed $row): array
    {
        return [
            $row->id,
            $row->clinic_id,
            $row->clinic->name ?? '',
            $row->user_id,
            $row->user->name ?? '',
            $row->type,
            $row->description,
            $row->ip,
            $row->operation_time->format('Y-m-d H:i:s')
        ];
    }
}
