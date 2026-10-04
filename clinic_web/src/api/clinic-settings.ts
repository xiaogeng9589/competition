import request from '@/utils/http'

export interface ClinicProfileSettings {
  name: string
  address: string
  phone: string
  hours: string | null
  short_name: string | null
  emergency_phone: string | null
  email: string | null
  website: string | null
  principal_name: string | null
  principal_phone: string | null
  scope: string | null
  description: string | null
  license: string | null
  medical_license_no: string | null
}

export type ClinicProfileUpdate = Omit<ClinicProfileSettings, 'license' | 'medical_license_no'>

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
}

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

export const updateClinicProfileSettings = (data: ClinicProfileUpdate) =>
  request.put<ClinicProfileSettings>({ url: '/api/clinic-settings/clinic', data })

export const updateRegistrationSettings = (data: RegistrationSettings | AppointmentOptions) =>
  request.put<AppointmentSettings>({ url: '/api/clinic-settings/registration', data })

export const updatePharmacySettings = (data: PharmacySettings) =>
  request.put<PharmacySettings>({ url: '/api/clinic-settings/pharmacy', data })

export const updateInventorySettings = (data: InventorySettings) =>
  request.put<InventorySettings>({ url: '/api/clinic-settings/inventory', data })

export const updatePrintingSettings = (data: PrintingSettings) =>
  request.put<PrintingSettings>({ url: '/api/clinic-settings/printing', data })

export const updateFeeSettings = (data: FeeSettings) =>
  request.put<FeeSettings>({ url: '/api/clinic-settings/fee', data })
