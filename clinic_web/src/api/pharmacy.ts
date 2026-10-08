import request from '@/utils/http'

export interface PharmacyStaff {
  id: number
  name: string
  username: string
  role_name?: string | null
}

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
  review_staff?: PharmacyStaff | null
  dispense_staff?: PharmacyStaff | null
  dispense_operator?: PharmacyStaff | null
  reviewer_id?: number | null
  reviewer_name?: string | null
  reviewer_username?: string | null
  reviewer_role_name?: string | null
  reviewed_at?: string | null
  dispenser_id?: number | null
  dispenser?: { id: number; real_name?: string; username?: string } | null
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

export const auditPharmacyPrescription = (
  id: number,
  approved: boolean,
  remark?: string,
  reviewStaffId?: number
) =>
  request.put<PharmacyPrescription>({
    url: `/api/prescriptions/${id}/audit`,
    data: {
      audit_status: approved ? 2 : 7,
      ...(remark ? { remark } : {}),
      ...(reviewStaffId ? { review_staff_id: reviewStaffId } : {})
    },
    headers: { 'Idempotency-Key': `prescription-audit:${id}` }
  })

export const dispensePharmacyPrescription = (
  id: number,
  idempotencyKey: string,
  dispenseStaffId?: number
) =>
  request.post<PharmacyPrescription>({
    url: '/api/inventory/pharmacy/dispense',
    data: {
      prescription_id: id,
      ...(dispenseStaffId ? { dispense_staff_id: dispenseStaffId } : {})
    },
    headers: { 'Idempotency-Key': idempotencyKey }
  })

export const fetchPharmacyStaff = () =>
  request.get<{ list: PharmacyStaff[] }>({ url: '/api/prescriptions/pharmacy-staff' })
