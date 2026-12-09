export type MedicalTemplate = 'western' | 'chinese'

export const medicalModes: { value: MedicalTemplate; label: string }[] = [
  { value: 'western', label: '普通问诊' },
  { value: 'chinese', label: '中医问诊' }
]

export const medicalFormatOptions = [
  { key: 'chiefComplaint', label: '主诉', required: true },
  { key: 'presentIllness', label: '现病史' },
  { key: 'pastHistory', label: '既往史' },
  { key: 'allergyHistory', label: '过敏史' },
  { key: 'physicalExamination', label: '体格检查' },
  { key: 'auxiliaryExamination', label: '辅助检查' },
  { key: 'diagnosis', label: '诊断', required: true },
  { key: 'disposition', label: '处置' },
  { key: 'tcmInspection', label: '望闻问切' },
  { key: 'syndrome', label: '辨证' },
  { key: 'treatment', label: '治法' },
  { key: 'onsetDate', label: '发病日期' }
] as const

export const extraMedicalFieldKeys = [
  'onsetDate',
  'menstrualHistory',
  'epidemiologicalHistory',
  'oralExamination',
  'auxiliaryExamination',
  'disposition',
  'formula'
] as const

export const tcmInspectionKeys = [
  'lookDiagnosis',
  'listenDiagnosis',
  'askDiagnosis',
  'pulseDiagnosis'
]

export const getDefaultMedicalFields = (mode: MedicalTemplate): Record<string, boolean> => {
  const selected = [
    'chiefComplaint',
    'presentIllness',
    'pastHistory',
    'allergyHistory',
    'physicalExamination',
    'diagnosis',
    'advice'
  ]
  if (mode === 'chinese') selected.push('syndrome', 'treatment', ...tcmInspectionKeys)
  return Object.fromEntries(
    [
      ...medicalFormatOptions
        .filter((option) => option.key !== 'tcmInspection')
        .map((option) => option.key),
      ...tcmInspectionKeys,
      'personalHistory',
      'menstrualHistory',
      'epidemiologicalHistory',
      'familyHistory',
      'differentialDiagnosis',
      'formula',
      'advice'
    ].map((key) => [key, selected.includes(key)])
  )
}

export const isMedicalTemplate = (value: unknown): value is MedicalTemplate =>
  medicalModes.some((mode) => mode.value === value)
