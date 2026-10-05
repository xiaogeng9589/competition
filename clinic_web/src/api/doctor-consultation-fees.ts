import request from '@/utils/http'

export interface DoctorConsultationFee {
  id: number
  name: string
  avatar: string | null
  department: string
  price: number | string
  use_default: boolean
  cost: number | string
  insurance_code: string | null
}

export const fetchDoctorConsultationFees = () =>
  request.get<{ default_fee: number | string; can_edit: boolean; list: DoctorConsultationFee[] }>({
    url: '/api/clinic-settings/consultation/doctors'
  })

export const updateDefaultConsultationFee = (consultation_fee: number) =>
  request.put({ url: '/api/clinic-settings/consultation', data: { consultation_fee } })

export const updateDoctorConsultationFee = (
  doctorId: number,
  data: { price: number | null; cost: number; insurance_code: string | null }
) => request.put({ url: `/api/clinic-settings/consultation/doctors/${doctorId}`, data })
