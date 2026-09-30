<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Clinic\ClinicDepartment;

class DepartmentUpdateRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以更新科室
        return $user !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        $departmentId = $this->route('id');
        $department = ClinicDepartment::find($departmentId);
        $clinicId = $department ? $department->clinic_id : 0;
        
        return [
            'name' => 'sometimes|string|max:50|unique:clinic_departments,name,' . $departmentId . ',id,clinic_id,' . $clinicId,
            'leader_id' => 'nullable|integer|min:1|exists:users,id',
            'description' => 'nullable|string|max:255',
            'sort' => 'nullable|integer|min:0|max:999',
            'status' => 'nullable|integer|in:0,1',
        ];
    }
    
    /**
     * 准备验证数据
     */
    protected function prepareForValidation(): void
    {
        // 将 leader_id 为 0 的情况转换为 null
        if ($this->has('leader_id') && ($this->leader_id === 0 || $this->leader_id === '0')) {
            $this->merge(['leader_id' => null]);
        }
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'name.string' => '科室名称必须是字符串',
            'name.max' => '科室名称不能超过50个字符',
            'name.unique' => '该诊所下科室名称已存在',
            'leader_id.integer' => '科室负责人ID必须是整数',
            'leader_id.min' => '科室负责人ID必须大于0',
            'leader_id.exists' => '科室负责人不存在',
            'description.string' => '科室描述必须是字符串',
            'description.max' => '科室描述不能超过255个字符',
            'sort.integer' => '排序必须是整数',
            'sort.min' => '排序不能小于0',
            'sort.max' => '排序不能大于999',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态值无效（0-停用，1-启用）',
        ];
    }
}
