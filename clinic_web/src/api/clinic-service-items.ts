import request from '@/utils/http'

export interface ClinicServiceItem {
  id: number
  name: string
  type: '诊疗费' | '检查费' | '护理费'
  category: ServiceItemCategory
  package_items: PackageItem[] | null
  price: string
  duration_minutes: number
  enabled: boolean
}

export type ServiceItemCategory = '诊查费' | '检验' | '检查' | '治疗理疗' | '其他' | '套餐'

export interface ClinicServiceLine extends ClinicServiceItem {
  quantity: number
  frequency?: string
  days?: number
  remark?: string
  feeId?: number
}

export interface PackageItem {
  service_item_id: number
  name?: string
  quantity: number
}

export type ClinicServiceItemInput = Omit<ClinicServiceItem, 'id' | 'price' | 'package_items'> & {
  price: number
  package_items: PackageItem[]
}

export const fetchClinicServiceItems = (enabledOnly = false) =>
  request.get<{ list: ClinicServiceItem[] }>({
    url: '/api/clinic-service-items',
    params: { enabled_only: enabledOnly ? 1 : 0 }
  })

export const createClinicServiceItem = (data: ClinicServiceItemInput) =>
  request.post<ClinicServiceItem>({ url: '/api/clinic-service-items', data })

export const updateClinicServiceItem = (id: number, data: ClinicServiceItemInput) =>
  request.put<ClinicServiceItem>({ url: `/api/clinic-service-items/${id}`, data })

export const deleteClinicServiceItem = (id: number) =>
  request.del({ url: `/api/clinic-service-items/${id}` })
