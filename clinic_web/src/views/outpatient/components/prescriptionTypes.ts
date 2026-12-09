import type { ClinicServiceItem, ClinicServiceLine } from '@/api/clinic-service-items'

export type PrescriptionKind = 'western' | 'infusion' | 'herbal' | 'external' | 'service'
export interface DrugResult {
  id: number
  name: string
  spec?: string
  unit?: string
  stock?: number
  sell_price?: string | number
  manufacturer?: string
  medicare_code?: string
  medicare_type?: string
  nearest_expiry_date?: string
  category?: { name: string }
  medicine?: {
    medical_insurance_code?: string
    default_usage?: string
    default_dosage?: string
    default_dosage_unit?: string
    default_frequency?: string
    default_days?: number
    default_remark?: string
  }
  allow_split_sale?: number
  split_price?: string | number
  min_pack_qty?: number
  min_pack_unit?: string
  usage?: string
  dosage?: string
  dosage_unit?: string
  frequency?: string
  default_days?: number
  remark?: string
  service?: ClinicServiceItem
}
export interface CatalogEntry extends DrugResult {
  catalogKey: string
  catalogKind: PrescriptionKind
}
export interface PrescriptionLine {
  drugId?: number
  name: string
  spec: string
  quantity: number
  unit?: string
  originalUnit?: string
  usage?: string
  dosage?: string
  dosageUnit?: string
  dropRate?: string
  skinTest?: string
  groupNo?: number
  remark?: string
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
  stockIssue?: string
  prescriptionKind?: PrescriptionKind
  _origIndex?: number
}
export type PrescriptionService = ClinicServiceLine
export type InfusionRegimen = Pick<PrescriptionLine, 'usage' | 'dropRate' | 'frequency' | 'days'>
export interface HerbalRegimen {
  doses: number
  dailyDoses?: number | null
  form: string
  processing: boolean
  processingMethod?: '自煎' | '代煎' | '打粉'
  usage: string
  frequency: string
  volume?: number | null
}
export const prescriptionKind = (item: PrescriptionLine): PrescriptionKind =>
  item.prescriptionKind ||
  (item.categoryName === '中草药' || (!item.categoryName && ['g', '剂'].includes(item.unit || ''))
    ? 'herbal'
    : 'western')

export function numberInfusionGroups<T extends PrescriptionLine>(items: T[]): T[] {
  const numbers = [...new Set(items.filter((item) => prescriptionKind(item) === 'infusion')
    .map((item) => item.groupNo || 1))].sort((a, b) => a - b)
  const ordinals = new Map(numbers.map((number, index) => [number, index + 1]))
  return items.map((item) => prescriptionKind(item) === 'infusion'
    ? { ...item, groupNo: ordinals.get(item.groupNo || 1) }
    : item)
}
