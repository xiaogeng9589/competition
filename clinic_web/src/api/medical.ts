import request from '@/utils/http'

// ========== 诊断管理 ==========

// 开具诊断单
export function fetchAddDiagnosis(data: any) {
  return request.post({
    url: '/api/diagnoses',
    data
  })
}

// 修改诊断单
export function fetchUpdateDiagnosis(id: number, data: any) {
  return request.put({
    url: `/api/diagnoses/${id}`,
    data
  })
}

// 归档诊断单
export function fetchArchiveDiagnosis(id: number) {
  return request.put({
    url: `/api/diagnoses/${id}/archive`
  })
}

// 获取诊断单详情
export function fetchGetDiagnosisDetail(id: number) {
  return request.get({
    url: `/api/diagnoses/${id}`
  })
}

// 获取患者诊断列表
export function fetchGetPatientDiagnoses(patientId: number) {
  if (!patientId) return Promise.resolve({ list: [], total: 0 })
  return request.get({
    url: `/api/diagnoses/patient/${patientId}`
  })
}

// 获取诊断列表
export function fetchGetDiagnosisList(params?: any) {
  return request.get({
    url: '/api/diagnoses',
    params
  })
}

// ========== 处方管理 ==========

// 获取处方列表
export function fetchGetPrescriptionList(params?: any) {
  return request.get({
    url: '/api/prescriptions',
    params
  })
}

// 开具处方
export function fetchAddPrescription(data: any) {
  return request.post({
    url: '/api/prescriptions',
    data
  })
}

// 审核处方
export function fetchAuditPrescription(id: number, data: any) {
  return request.put({
    url: `/api/prescriptions/${id}/audit`,
    data
  })
}

// 获取处方详情
export function fetchGetPrescriptionDetail(id: number) {
  return request.get({
    url: `/api/prescriptions/${id}`
  })
}

// 作废处方
export function fetchInvalidatePrescription(id: number) {
  return request.put({
    url: `/api/prescriptions/${id}/invalidate`
  })
}

// 获取患者处方列表
export function fetchGetPatientPrescriptions(patientId: number) {
  if (!patientId) return Promise.resolve({ list: [], total: 0 })
  return request.get({
    url: `/api/prescriptions/patient/${patientId}`
  })
}
