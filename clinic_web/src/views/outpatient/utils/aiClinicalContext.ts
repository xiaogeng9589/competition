import type { AiDiagnosisRequest } from '@/api/ai'

export interface AiAssistContext {
  patientId?: number
  patientAge?: number
  visitRecordId?: number
  medicalTemplate?: 'western' | 'chinese'
  medicalRecord?: AiDiagnosisRequest['medical_record']
  historyRecords?: Array<{ diagnosis?: string; visitDate?: string; complaint?: string }>
}

export function analysisMissingInputs(context: AiAssistContext): string[] {
  const record = context.medicalRecord || {}
  const missing: string[] = []
  if (!context.patientId && !record.patient_name?.trim()) missing.push('患者姓名')
  const age = context.patientAge ?? record.patient_age
  if (age === undefined || age === null || !Number.isInteger(age) || age < 0 || age > 150) {
    missing.push('有效年龄')
  }
  if (![1, 2].includes(Number(record.patient_gender))) missing.push('性别')
  if (!record.chief_complaint?.trim() && !record.present_illness?.trim()) {
    missing.push('主诉或现病史')
  }
  return missing
}
