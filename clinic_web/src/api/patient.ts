import request from '@/utils/http'

// ========== 患者档案 ==========

// 获取患者列表
export function fetchGetPatientList(params?: any) {
  return request.get<Api.Patient.PatientList>({
    url: '/api/patients',
    params
  })
}

// 获取患者详情
export function fetchGetPatientDetail(id: number) {
  return request.get({
    url: `/api/patients/${id}`
  })
}

// 新增患者
export function fetchAddPatient(data: any) {
  return request.post({
    url: '/api/patients',
    data
  })
}

// 更新患者
export function fetchUpdatePatient(id: number, data: any) {
  return request.put({
    url: `/api/patients/${id}`,
    data
  })
}

// 删除患者
export function fetchDeletePatient(id: number) {
  return request.del({
    url: `/api/patients/${id}`
  })
}

// 导出患者
export function fetchExportPatients(params?: any) {
  return request.get({
    url: '/api/patients/export',
    params,
    responseType: 'blob'
  })
}

// ========== 就诊记录 ==========

// 获取就诊记录列表
export function fetchGetVisitRecordList(params?: any) {
  return request.get({
    url: '/api/visit-records',
    params
  })
}

// 创建就诊记录
export function fetchAddVisitRecord(data: any) {
  return request.post({
    url: '/api/visit-records',
    data
  })
}

// 获取就诊记录详情
export function fetchGetVisitRecordDetail(id: number) {
  return request.get({
    url: `/api/visit-records/${id}`
  })
}

// 补充就诊记录
export function fetchUpdateVisitRecord(id: number, data: any) {
  return request.put({
    url: `/api/visit-records/${id}`,
    data
  })
}

// 补充护理记录
export function fetchUpdateNursingRecord(id: number, data: any) {
  return request.put({
    url: `/api/visit-records/${id}/nursing`,
    data
  })
}

// 获取患者本诊所就诊记录
export function fetchGetPatientVisitRecords(patientId: number, params?: { scope?: 'current'; status?: number; page?: number; size?: number; register_id?: number }) {
  if (!patientId) return Promise.resolve({ list: [], total: 0 })
  return request.get({
    url: `/api/visit-records/patient/${patientId}`,
    params
  })
}

// 完成就诊
export function fetchCompleteVisit(id: number) {
  return request.put({
    url: `/api/visit-records/${id}/complete`
  })
}
