import type { ClinicServiceItem } from '@/api/clinic-service-items'

export type PrescriptionKind = 'western' | 'infusion' | 'herbal' | 'external' | 'service'
export interface PrescriptionLine {
  drugId?: number
  name: string
  spec: string
  quantity: number
  unit?: string
  originalUnit?: string
  usage?: string
  dosage?: string
  frequency?: string
  days?: number
  price?: number
  categoryName?: string
  medicare_type?: string
  allowSplitSale?: boolean
  splitPrice?: number
  minPackQty?: number
  minPackUnit?: string
  isSplitSale?: boolean
  stock?: number
  prescriptionKind?: PrescriptionKind
  _origIndex?: number
}
export interface PrescriptionService extends ClinicServiceItem {
  quantity: number
  feeId?: number
}
export interface HerbalRegimen {
  doses: number
  form: string
  processing: boolean
  usage: string
  frequency: string
  volume: number
}
export const prescriptionKind = (item: PrescriptionLine): PrescriptionKind =>
  item.prescriptionKind ||
  (item.categoryName === '中草药' || (!item.categoryName && ['g', '剂'].includes(item.unit || ''))
    ? 'herbal'
    : 'western')
