import request from '@/utils/http'

export interface PharmacyPrescriptionItem {
  id: number
  drug_id: number
  spec?: string | null
  dosage?: string | number | null
  unit?: string | null
  frequency?: string | null
  course?: number | null
  quantity: string | number
  amount?: string | number
  drug?: { name?: string; spec?: string; unit?: string }
}

export interface PharmacyPrescription {
  id: number
  no: string
  patient_id: number
  visit_id: number
  status: number
  status_text?: string
  inventory_status?: string | null
  inventory_message?: string | null
  invalid_reason?: string | null
  amount: string | number
  created_at?: string
  dispense_time?: string | null
  patient?: { name?: string; gender?: number; age?: number; allergy_history?: string | null }
  doctor?: { real_name?: string; username?: string }
  visit?: { diagnosis?: string; advice_precautions?: string; allergy_history?: string }
  drug_items: PharmacyPrescriptionItem[]
}

export interface PharmacyPrescriptionPage {
  list: PharmacyPrescription[]
  total: number
  page: number
  size: number
}

export const fetchPharmacyPrescriptions = (page: number, size = 100) =>
  request.get<PharmacyPrescriptionPage>({
    url: '/api/prescriptions',
    params: { page, size }
  })

export const auditPharmacyPrescription = (id: number, approved: boolean, remark?: string) =>
  request.put<PharmacyPrescription>({
    url: `/api/prescriptions/${id}/audit`,
    data: { audit_status: approved ? 2 : 7, ...(remark ? { remark } : {}) },
    headers: { 'Idempotency-Key': `prescription-audit:${id}` }
  })

export const dispensePharmacyPrescription = (id: number, idempotencyKey: string) =>
  request.post<PharmacyPrescription>({
    url: '/api/inventory/pharmacy/dispense',
    data: { prescription_id: id },
    headers: { 'Idempotency-Key': idempotencyKey }
  })
