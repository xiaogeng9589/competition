export interface AiPrescriptionItem {
  drug_id: number
  drug_name: string
  prescription_kind: 'western' | 'herbal' | 'infusion' | 'external'
  usage: string | null
  dosage: number | null
  dosage_unit: string | null
  frequency: string | null
  course: number | null
  quantity: number | null
  unit: string | null
  group_no?: number | null
  remark?: string | null
  drop_rate?: string | null
  skin_test?: string | null
}
export interface AiPrescriptionService {
  service_item_id: number
  service_name: string
  quantity: number | null
  frequency: string | null
  days: number | null
  remark?: string | null
}
export interface AiHerbalRegimen {
  doses?: number | null
  dailyDoses?: number | null
  form?: string | null
  processing?: boolean | null
  usage?: string | null
  frequency?: string | null
  volume?: number | null
}
export interface AiPrescriptionDraft {
  items: AiPrescriptionItem[]
  services: AiPrescriptionService[]
  herbal_regimen?: AiHerbalRegimen | null
}
export function parseAiPrescriptionDraft(content: string): AiPrescriptionDraft | undefined {
  try {
    const data = JSON.parse(
      content
        .trim()
        .replace(/^`+(?:json)?\s*/i, '')
        .replace(/`+$/, '')
        .trim()
    )
    if (
      !data ||
      !Array.isArray(data.items) ||
      !Array.isArray(data.services) ||
      data.items.length > 30 ||
      data.services.length > 30
    )
      return
    if (
      data.items.some(
        (row: AiPrescriptionItem) =>
          !row || typeof row !== 'object' || typeof row.drug_name !== 'string'
      ) ||
      data.services.some(
        (row: AiPrescriptionService) =>
          !row || typeof row !== 'object' || typeof row.service_name !== 'string'
      )
    )
      return
    return data
  } catch {
    return
  }
}
