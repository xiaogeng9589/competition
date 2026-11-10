<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateAiDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->clinic_id !== null;
    }

    public function rules(): array
    {
        if ($this->input('interaction') === 'chat') {
            return [
                'interaction' => 'required|in:chat',
                'analysis_id' => ['required', 'integer', Rule::exists('ai_diagnosis_logs', 'id')->where('clinic_id', $this->user()->clinic_id)->where('doctor_id', $this->user()->id)],
                'messages' => 'required|array|min:1|max:21',
                'messages.*' => 'required|array:role,content',
                'messages.*.role' => 'required|in:user,assistant',
                'messages.*.content' => 'required|string|max:6000',
                'medical_record' => 'prohibited',
                'patient_id' => 'prohibited',
                'visit_record_id' => 'prohibited',
                'history_records' => 'prohibited',
            ];
        }
        $clinicId = $this->user()->clinic_id;
        $rules = [
            'interaction' => 'nullable|in:analysis',
            'response_style' => 'nullable|in:conversation,structured',
            'patient_name' => 'nullable|string|max:50',
            'patient_id' => ['nullable', 'required_with:visit_record_id', 'integer', Rule::exists('patient_infos', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'patient_age' => 'nullable|integer|min:0|max:150',
            'patient_gender' => 'nullable|integer|in:0,1,2',
            'visit_record_id' => ['nullable', 'integer', Rule::exists('patient_visit_records', 'id')->where('clinic_id', $clinicId)->where('patient_id', $this->input('patient_id'))->whereNull('deleted_at')],
            'medical_record' => 'required|array',
            'medical_record.chief_complaint' => 'nullable|string|max:500',
            'medical_record.present_illness' => 'nullable|string|max:2000',
            'medical_record.onset_date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'history_records' => 'nullable|array|max:5',
            'history_records.*' => 'array',
            'history_records.*.diagnosis' => 'nullable|string|max:1000',
            'history_records.*.visitDate' => 'nullable|string|max:50',
            'history_records.*.complaint' => 'nullable|string|max:500',
            // Legacy client keys select the same medical model; no general model fallback.
            'provider' => 'nullable|string|in:baichuan,baichuan_m3,baichuan_m3_plus',
            'mode' => 'nullable|string|in:western,tcm',
            'tcm_school' => 'nullable|string|in:shanghan,wenbing,jingfang,shifang,huozhenpai,butuopai',
            'treatment_methods' => 'nullable|array',
            'treatment_methods.*' => 'string|in:herbs,acupuncture,moxibustion,cupping,scraping,plaster',
            'herb_count_range' => 'nullable|string|in:5-8,10-15,15-20',
        ];
        foreach (['past_history', 'allergy_history', 'physical_exam', 'tcm_diagnosis', 'syndrome', 'treatment', 'family_history', 'personal_history', 'surgical_history', 'menstrual_history', 'pregnancy_info', 'gestational_week', 'marital_history', 'vaccination_history', 'auxiliary_exam', 'treatment_plan', 'differential_diagnosis', 'epidemiological_history', 'diagnosis', 'formula', 'disposition', 'advice'] as $field) {
            $rules["medical_record.$field"] = 'nullable|string|max:2000';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'medical_record.chief_complaint.required_without' => '请至少填写主诉或现病史',
            'medical_record.present_illness.required_without' => '请至少填写主诉或现病史',
            'medical_record.onset_date.before_or_equal' => '发病日期不能晚于今天',
            'patient_id.exists' => '当前诊所无法访问该患者',
            'visit_record_id.exists' => '就诊记录与当前患者不匹配',
            'analysis_id.required' => '请先完成病历分析，再进行对话',
            'analysis_id.exists' => '当前账号无法使用这次病历分析，请重新分析',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) return;
            if ($this->input('interaction') === 'chat') {
                $analysis = \App\Models\Patient\AiDiagnosisLog::find($this->integer('analysis_id'));
                if (! $analysis || ($analysis->input_context['interaction'] ?? '') === 'chat' || trim($analysis->ai_response['raw_content'] ?? '') === '') {
                    $validator->errors()->add('analysis_id', '请先成功完成病历分析，再进行对话');
                    return;
                }
                $messages = $this->input('messages', []);
                foreach ($messages as $index => $message) {
                    if ($message['role'] !== ($index % 2 === 0 ? 'user' : 'assistant') || trim($message['content']) === '') {
                        $validator->errors()->add('messages', '请按用户提问、助手回复的顺序提交有效对话');
                        return;
                    }
                }
                if (count($messages) % 2 !== 1) $validator->errors()->add('messages', '请先输入本次问题');
                return;
            }
            $patient = $this->filled('patient_id') ? \App\Models\Patient\PatientInfo::find($this->integer('patient_id')) : null;
            $age = $this->input('patient_age', $patient?->age);
            $gender = $this->input('patient_gender', $patient?->gender);
            if ((! $patient && trim((string) $this->input('patient_name', '')) === '') || $age === null || ! in_array((int) $gender, [1, 2], true)) {
                $validator->errors()->add('patient_info', '请先填写患者姓名、年龄和性别，再进行病历分析');
            }
            $record = $this->input('medical_record', []);
            $clinicalFields = ['chief_complaint', 'present_illness'];
            foreach ($clinicalFields as $field) {
                if (is_array($record) && is_string($record[$field] ?? null) && trim($record[$field]) !== '') return;
            }
            $validator->errors()->add('medical_record', '请先填写主诉或现病史等本次病症信息，再进行病历分析');
        });
    }
}
