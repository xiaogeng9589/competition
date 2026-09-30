<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('id');
        $clinicId = (int) $this->input('clinic_id');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('roles', 'name')
                    ->ignore($id)
                    ->where(fn ($query) => $clinicId
                        ? $query->where('clinic_id', $clinicId)
                        : $query->whereNull('clinic_id'))
                    ->whereNull('deleted_at'),
            ],
            'clinic_id' => 'required|integer|min:1|exists:clinic_infos,id,deleted_at,NULL',
            'description' => 'nullable|string|max:200',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '角色名称',
            'clinic_id' => '诊所ID',
            'description' => '角色描述',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '角色名称不能为空',
            'name.unique' => '角色名称已存在',
        ];
    }
}
