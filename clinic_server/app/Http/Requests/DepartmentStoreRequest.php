<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentStoreRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以创建科室
        return $user !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'clinic_id' => 'required|integer|exists:clinic_infos,id',
            'name' => 'required|string|max:50|unique:clinic_departments,name,NULL,id,clinic_id,' . $this->input('clinic_id'),
            'leader_id' => 'nullable|integer|exists:users,id',
            'description' => 'nullable|string|max:255',
            'sort' => 'nullable|integer|min:0|max:999',
            'status' => 'nullable|boolean',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'clinic_id.required' => '诊所ID不能为空',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在',
            'name.required' => '科室名称不能为空',
            'name.string' => '科室名称必须是字符串',
            'name.max' => '科室名称不能超过50个字符',
            'name.unique' => '该诊所下科室名称已存在',
            'leader_id.integer' => '科室负责人ID必须是整数',
            'leader_id.exists' => '科室负责人不存在',
            'description.string' => '科室描述必须是字符串',
            'description.max' => '科室描述不能超过255个字符',
            'sort.integer' => '排序必须是整数',
            'sort.min' => '排序不能小于0',
            'sort.max' => '排序不能大于999',
            'status.boolean' => '状态必须是布尔值',
        ];
    }
}
