<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // Workspace type and CLINIC_EDIT are enforced by route middleware.
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            // 基本信息
            'name'           => 'sometimes|nullable|string|max:100',
            'short_name'     => 'nullable|string|max:50',
            'clinic_type'    => 'sometimes|integer|in:1,2,3,4,5,6,7',
            'clinic_level'   => 'nullable|integer|in:1,2,3',
            'nature'         => 'sometimes|integer|in:1,2,3',
            'founded_date'   => 'nullable|date',

            // 地址与联系
            'province'       => 'nullable|string|max:20',
            'city'           => 'nullable|string|max:20',
            'district'       => 'nullable|string|max:20',
            'address'        => 'nullable|string|max:500',
            'longitude'      => 'nullable|numeric|between:-180,180',
            'latitude'       => 'nullable|numeric|between:-90,90',
            'phone'          => 'nullable|string|max:20',
            'emergency_phone' => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'website'        => 'nullable|url|max:200',

            // 负责人信息
            'principal_id'      => 'nullable|integer|min:1|exists:users,id',
            'principal_name'    => 'nullable|string|max:50',
            'principal_phone'   => 'nullable|string|max:20',
            'principal_id_card' => 'nullable|string|max:18',

            // 营业信息
            'scope'          => 'nullable|string|max:500',
            'bed_count'      => 'nullable|integer|min:0',
            'area'           => 'nullable|numeric|min:0',
            'hours'          => 'nullable|string|max:100',
            'description'    => 'nullable|string|max:2000',
            'logo'           => 'nullable|string|max:500',

            // 资质证照
            'license'                     => 'nullable|string|max:50',
            'license_image'               => 'nullable|string|max:500',
            'license_expire_date'         => 'nullable|date',
            'medical_license_no'          => 'nullable|string|max:50',
            'medical_license_image'       => 'nullable|string|max:500',
            'medical_license_expire_date' => 'nullable|date',
            'medical_institution_code'    => 'nullable|string|max:50',
            'unified_social_credit_code'  => 'nullable|string|max:18',
            'tax_registration_no'         => 'nullable|string|max:30',
            'health_permit_no'            => 'nullable|string|max:50',
            'health_permit_image'         => 'nullable|string|max:500',
            'radiation_permit_no'         => 'nullable|string|max:50',
            'radiation_permit_image'      => 'nullable|string|max:500',

            // 状态
            'status'         => 'sometimes|integer|in:0,1,2,3,4,5,6',
        ];
    }

    /**
     * 准备验证数据：将空字符串转为 null
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('principal_id') && ($this->principal_id === 0 || $this->principal_id === '0')) {
            $this->merge(['principal_id' => null]);
        }

        // 将空字符串转为 null，避免 email/url 等验证规则报错
        $nullableFields = [
            'email',
            'website',
            'province',
            'city',
            'district',
            'address',
            'emergency_phone',
            'principal_name',
            'principal_phone',
            'principal_id_card',
            'scope',
            'description',
            'logo',
            'hours',
            'founded_date',
            'license',
            'license_image',
            'license_expire_date',
            'medical_license_no',
            'medical_license_image',
            'medical_license_expire_date',
            'medical_institution_code',
            'unified_social_credit_code',
            'tax_registration_no',
            'health_permit_no',
            'health_permit_image',
            'radiation_permit_no',
            'radiation_permit_image',
            'short_name',
        ];

        $data = [];
        foreach ($nullableFields as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $data[$field] = null;
            }
        }
        if (!empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'name.max'                => '诊所名称不能超过100个字符',
            'clinic_type.in'          => '诊所类型值无效',
            'nature.in'               => '机构性质值无效',
            'phone.max'               => '联系电话不能超过20个字符',
            'email.email'             => '邮箱格式不正确',
            'website.url'             => '网址格式不正确',
            'principal_id_card.size'  => '身份证号必须为18位',
            'principal_id.exists'     => '负责人不存在',
            'unified_social_credit_code.size' => '统一社会信用代码必须为18位',
            'status.in'               => '状态值无效',
        ];
    }
}
