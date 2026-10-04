import request from '@/utils/http'

// 获取诊所列表
export function fetchGetClinicList(params?: any, config?: { showErrorMessage?: boolean }) {
  return request.get<Api.Clinic.ClinicList>({
    url: '/api/clinics',
    params,
    ...config
  })
}

// 获取诊所详情
export function fetchGetClinicDetail(id: number) {
  return request.get<Api.Clinic.ClinicItem>({
    url: `/api/clinics/${id}`
  })
}

// 新增诊所
export function fetchAddClinic(data: any) {
  return request.post({
    url: '/api/clinics',
    data
  })
}

// 更新诊所
export function fetchUpdateClinic(id: number, data: any) {
  return request.put({
    url: `/api/clinics/${id}`,
    data
  })
}

// 删除诊所
export function fetchDeleteClinic(id: number) {
  return request.del({
    url: `/api/clinics/${id}`
  })
}

// ========== 科室管理 ==========

// 获取科室列表
export function fetchGetDepartmentList(params?: any) {
  return request.get<Api.Clinic.DepartmentList>({
    url: '/api/departments',
    params
  })
}

// 新增科室
export function fetchAddDepartment(data: any) {
  return request.post({
    url: '/api/departments',
    data
  })
}

// 更新科室
export function fetchUpdateDepartment(id: number, data: any) {
  return request.put({
    url: `/api/departments/${id}`,
    data
  })
}

// 删除科室
export function fetchDeleteDepartment(id: number) {
  return request.del({
    url: `/api/departments/${id}`
  })
}

// 绑定医生到科室
export function fetchBindDoctors(id: number, data: { doctor_ids: number[] }) {
  return request.post({
    url: `/api/departments/${id}/bind-doctors`,
    data
  })
}

// 获取科室下的医生列表
export function fetchGetDepartmentDoctors(deptId: number) {
  return request.get<{ list: Array<{ id: number; real_name: string | null; username: string }> }>({
    url: `/api/departments/${deptId}/doctors`
  })
}
