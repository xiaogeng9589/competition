<?php

namespace App\Exports;

use App\Models\Patient\PatientInfo;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PatientsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $clinicId;
    
    public function __construct($clinicId)
    {
        $this->clinicId = $clinicId;
    }
    
    /**
     * 获取要导出的数据集合
     * @return IlluminateSupportCollection
     */
    public function collection(): Enumerable
    {
        return PatientInfo::where('clinic_id', $this->clinicId)->get();
    }
    
    /**
     * 设置Excel表头
     * @return array
     */
    public function headings(): array
    {
        return [
            '患者ID',
            '诊所ID',
            '姓名',
            '性别',
            '年龄',
            '身份证号',
            '联系电话',
            '居住地址',
            '既往病史',
            '过敏史',
            '医保卡号',
            '创建时间',
            '更新时间'
        ];
    }
    
    /**
     * 映射数据行
     * @param mixed $row
     * @return array
     */
    public function map(mixed $row): array
    {
        // 性别映射
        $genderMap = [
            0 => '未知',
            1 => '男',
            2 => '女'
        ];
        
        return [
            $row->id,
            $row->clinic_id,
            $row->name,
            $genderMap[$row->gender] ?? $genderMap[0],
            $row->age,
            $row->id_card,
            $row->phone,
            $row->address,
            $row->past_history,
            $row->allergy_history,
            $row->insurance_no,
            $row->created_at->format('Y-m-d H:i:s'),
            $row->updated_at->format('Y-m-d H:i:s')
        ];
    }
}