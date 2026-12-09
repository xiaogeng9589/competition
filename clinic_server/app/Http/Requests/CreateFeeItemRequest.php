<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Patient\PatientVisitRecord;

class CreateFeeItemRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 前台/导诊、收银/财务、医生、护士/治疗师、诊所管理员、超级管理员可以录入费用
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('RECEPTIONIST') ||
            $user->hasRole('FINANCE') ||
            $user->hasRole('NURSE') ||
            $user->hasRole('DOCTOR')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patient_infos,id,deleted_at,NULL',
            'visit_id' => 'nullable|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'type' => 'required|string|in:挂号费,诊疗费,检查费,药品费,护理费,治疗费,其他',
            'relate_id' => 'nullable|integer',
            'service_item_id' => 'nullable|integer|exists:clinic_service_items,id,deleted_at,NULL',
            'amount' => 'required|numeric|min:0',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => '患者ID不能为空',
            'patient_id.integer' => '患者ID必须是整数',
            'patient_id.exists' => '患者不存在',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在',
            'type.required' => '费用类型不能为空',
            'type.in' => '费用类型必须是：挂号费、诊疗费、检查费、药品费、护理费、其他之一',
            'relate_id.integer' => '关联ID必须是整数',
            'amount.required' => '费用金额不能为空',
            'amount.numeric' => '费用金额必须是数字',
            'amount.min' => '费用金额不能小于0',
        ];
    }

    /**
     * 在验证通过后处理数据
     */
    protected function passedValidation(): void
    {
        $user = $this->user('sanctum');

        // 如果前端没有传 visit_id，尝试自动获取
        if (!$this->visit_id) {
            $visitId = $this->getVisitIdFromUser($user);
            if ($visitId) {
                $this->merge(['visit_id' => $visitId]);
            }
        }
    }

    /**
     * 根据用户信息获取就诊记录ID
     * 优先获取当前用户科室的最新就诊记录
     */
    private function getVisitIdFromUser($user): ?int
    {
        // 获取用户的主科室
        $primaryDept = $user->deptRelations()->where('is_primary', 1)->first();

        if ($primaryDept) {
            // 查找该患者在该科室的最新就诊记录
            $visit = PatientVisitRecord::where('patient_id', $this->patient_id)
                ->where('dept_id', $primaryDept->dept_id)
                ->where('clinic_id', $user->clinic_id)
                ->latest('visit_time')
                ->first();

            if ($visit) {
                return $visit->id;
            }
        }

        // 如果没有主科室或没有找到记录，返回该患者的最新就诊记录
        $visit = PatientVisitRecord::where('patient_id', $this->patient_id)
            ->where('clinic_id', $user->clinic_id)
            ->latest('visit_time')
            ->first();

        return $visit?->id;
    }
}
