import request from '@/utils/http'

export interface ClinicPhoto {
  url: string
  type: 'front' | 'interior' | 'other'
}

export interface ClinicProfileSettings {
  id: number
  clinic_code: string | null
  medical_institution_code: string | null
  license_image: string | null
  clinic_photos: ClinicPhoto[] | null
  audit_status: number
  audit_user_name: string | null
  audit_time: string | null
  audit_remark: string | null
  name: string
  address: string
  phone: string
  hours: string | null
  scope: string | null
}

export const updateClinicDisplaySettings = (
  data: Pick<ClinicProfileSettings, 'medical_institution_code' | 'scope' | 'clinic_photos'>
) => request.put<ClinicProfileSettings>({ url: '/api/clinic-settings/clinic-display', data })

export const uploadClinicPhoto = (data: FormData) =>
  request.post<{ url: string }>({ url: '/api/clinic-settings/photo', data })

export interface RegistrationSettings {
  registration_fee: number
  morning_slots: number
  afternoon_slots: number
  evening_slots: number
}

export interface AppointmentSettings extends RegistrationSettings {
  booking_mode: 'period' | 'interval'
  booking_interval: 15 | 30 | 60
  booking_enabled: boolean
  release_days: number
  release_time: string
  expiry_minutes: number
  onsite_checkin: boolean
  intake_fields: Array<'name' | 'gender' | 'age' | 'address' | 'id_card'>
}

export type AppointmentOptions = Omit<AppointmentSettings, keyof RegistrationSettings>

export type FeeRounding =
  | 'none'
  | 'ceil_tenth'
  | 'ceil_yuan'
  | 'floor_tenth'
  | 'floor_yuan'
  | 'round_tenth'
  | 'round_yuan'
export interface FeeSettings {
  doctor_price_edit: boolean
  cashier_item_price_edit: boolean
  cashier_total_edit: boolean
  fee_rounding: FeeRounding
  unpaid_auto_close: boolean
  unpaid_close_hours: number
  arrears_enabled: boolean
  refund_return_drugs: boolean
}

export interface PharmacySettings {
  rejection_reasons: string[]
}

export interface InventorySettings {
  expiry_warning_days: number
  stock_warning_enabled: boolean
  stock_warning_mode: 'quantity' | 'turnover'
  stock_warning_include_disabled: boolean
  expiry_warning_enabled: boolean
  expiry_warning_include_disabled: boolean
  split_sale_enabled: boolean
  thresholds: {
    western: number
    herbal: number
    granule: number
    product: number
    consumable: number
  }
}

export const defaultInventorySettings = (): InventorySettings => ({
  expiry_warning_days: 30,
  stock_warning_enabled: true,
  stock_warning_mode: 'quantity',
  stock_warning_include_disabled: false,
  expiry_warning_enabled: true,
  expiry_warning_include_disabled: false,
  split_sale_enabled: true,
  thresholds: { western: 3, herbal: 200, granule: 100, product: 5, consumable: 5 }
})

export interface PrintingSettings {
  receipt_title: string | null
  receipt_footer: string | null
  receipt_paper: '58mm' | '80mm'
}

export interface ClinicSettings {
  clinic: ClinicProfileSettings
  registration: AppointmentSettings
  fee: FeeSettings
  pharmacy: PharmacySettings
  inventory: InventorySettings
  printing: PrintingSettings
  can_edit: boolean
}

export const fetchClinicSettings = () =>
  request.get<ClinicSettings>({ url: '/api/clinic-settings' })

export const updateRegistrationSettings = (data: RegistrationSettings | AppointmentOptions) =>
  request.put<AppointmentSettings>({ url: '/api/clinic-settings/registration', data })

export const updatePharmacySettings = (data: PharmacySettings) =>
  request.put<PharmacySettings>({ url: '/api/clinic-settings/pharmacy', data })

export const updateInventorySettings = (data: InventorySettings) =>
  request.put<InventorySettings>({ url: '/api/clinic-settings/inventory', data })

export const updatePrintingSettings = (data: PrintingSettings) =>
  request.put<PrintingSettings>({ url: '/api/clinic-settings/printing', data })

export interface PortalPreviewDoctor {
  doctor_id: number
  name: string
  avatar?: string
  gender?: number
  title?: string
  dept_id: number
  dept_name: string
  fee: string
  on_duty_today?: boolean
}

export const fetchClinicPortalDoctors = (clinicId?: number) =>
  request.get<{ doctors: PortalPreviewDoctor[] }>({
    url: '/api/patient-portal/doctors',
    headers: clinicId ? { 'X-Clinic-Id': String(clinicId) } : undefined,
    showErrorMessage: false
  })

export const updateFeeSettings = (data: FeeSettings) =>
  request.put<FeeSettings>({ url: '/api/clinic-settings/fee', data })
