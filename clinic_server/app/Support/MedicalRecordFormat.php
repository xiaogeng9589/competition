<?php

namespace App\Support;

class MedicalRecordFormat
{
    public static function rules(): array
    {
        $fieldKeys = 'chiefComplaint,onsetDate,presentIllness,pastHistory,personalHistory,allergyHistory,menstrualHistory,epidemiologicalHistory,physicalExamination,lookDiagnosis,listenDiagnosis,askDiagnosis,pulseDiagnosis,oralExamination,auxiliaryExamination,diagnosis,syndrome,disposition,advice,treatment,formula,familyHistory,differentialDiagnosis';

        return [
            'record_format' => 'nullable|array:enabled_fields,fields',
            'record_format.enabled_fields' => 'required_with:record_format|array:'.$fieldKeys.'|required_array_keys:chiefComplaint,diagnosis',
            'record_format.enabled_fields.*' => 'boolean',
            'record_format.enabled_fields.chiefComplaint' => 'sometimes|accepted',
            'record_format.enabled_fields.diagnosis' => 'sometimes|accepted',
            'record_format.fields' => 'required_with:record_format|array:onsetDate,menstrualHistory,epidemiologicalHistory,oralExamination,auxiliaryExamination,disposition,formula',
            'record_format.fields.onsetDate' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'record_format.fields.menstrualHistory' => 'nullable|string|max:10000',
            'record_format.fields.epidemiologicalHistory' => 'nullable|string|max:10000',
            'record_format.fields.oralExamination' => 'nullable|string|max:10000',
            'record_format.fields.auxiliaryExamination' => 'nullable|string|max:10000',
            'record_format.fields.disposition' => 'nullable|string|max:10000',
            'record_format.fields.formula' => 'nullable|string|max:10000',
        ];
    }
}
