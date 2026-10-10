export type MedicalTemplate = 'western' | 'chinese'

export const medicalModes: { value: MedicalTemplate; label: string }[] = [
  { value: 'western', label: '普通问诊' },
  { value: 'chinese', label: '中医问诊' }
]

export const medicalFormatOptions = [
  { key: 'chiefComplaint', label: '主诉', required: true },
  { key: 'onsetDate', label: '发病日期' },
  { key: 'presentIllness', label: '现病史' },
  { key: 'pastHistory', label: '既往史' },
  { key: 'personalHistory', label: '个人史' },
  { key: 'allergyHistory', label: '过敏史' },
  { key: 'menstrualHistory', label: '月经婚育史' },
  { key: 'epidemiologicalHistory', label: '流行病史' },
  { key: 'physicalExamination', label: '体格检查' },
  { key: 'tcmInspection', label: '望闻问切' },
  { key: 'auxiliaryExamination', label: '辅助检查' },
  { key: 'diagnosis', label: '诊断', required: true },
  { key: 'syndrome', label: '辨证' },
  { key: 'disposition', label: '处置' },
  { key: 'treatment', label: '治法' },
  { key: 'formula', label: '方药' }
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
    'onsetDate',
    'presentIllness',
    'pastHistory',
    'personalHistory',
    'allergyHistory',
    'epidemiologicalHistory',
    'physicalExamination',
    'diagnosis',
    'disposition',
    'advice',
    'formula'
  ]
  if (mode === 'chinese') selected.push('syndrome', ...tcmInspectionKeys)
  return Object.fromEntries(
    [
      ...medicalFormatOptions
        .filter((option) => option.key !== 'tcmInspection')
        .map((option) => option.key),
      ...tcmInspectionKeys,
      'familyHistory',
      'differentialDiagnosis'
    ].map((key) => [key, selected.includes(key)])
  )
}

export const isMedicalTemplate = (value: unknown): value is MedicalTemplate =>
  medicalModes.some((mode) => mode.value === value)
