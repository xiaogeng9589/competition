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
  pharmacy: PharmacySettings
  inventory: InventorySettings
  printing: PrintingSettings
  can_edit: boolean
}

export const fetchClinicSettings = () =>
  request.get<ClinicSettings>({ url: '/api/clinic-settings' })

export const updateClinicProfileSettings = (data: ClinicProfileUpdate) =>
  request.put<ClinicProfileSettings>({ url: '/api/clinic-settings/clinic', data })

export const updateRegistrationSettings = (data: RegistrationSettings) =>
  request.put<AppointmentSettings>({ url: '/api/clinic-settings/registration', data })

export const updatePharmacySettings = (data: PharmacySettings) =>
  request.put<PharmacySettings>({ url: '/api/clinic-settings/pharmacy', data })

export const updateInventorySettings = (data: InventorySettings) =>
  request.put<InventorySettings>({ url: '/api/clinic-settings/inventory', data })

export const updatePrintingSettings = (data: PrintingSettings) =>
  request.put<PrintingSettings>({ url: '/api/clinic-settings/printing', data })
