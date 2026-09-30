import request from '@/utils/http'

// ========== 药品档案管理 ==========

// 获取药品档案列表
export function fetchGetMedicineList(params?: any) {
  return request.get({
    url: '/api/medicines',
    params
  })
}

// 获取药品档案详情
export function fetchGetMedicineDetail(id: number) {
  return request.get({
    url: `/api/medicines/${id}`
  })
}

// 新增药品档案
export function fetchAddMedicine(data: any) {
  return request.post({
    url: '/api/medicines',
    data
  })
}

// 更新药品档案
export function fetchUpdateMedicine(id: number, data: any) {
  return request.put({
    url: `/api/medicines/${id}`,
    data
  })
}

// 删除药品档案
export function fetchDeleteMedicine(id: number) {
  return request.del({
    url: `/api/medicines/${id}`
  })
}

// 切换启用/禁用状态
export function fetchToggleMedicineStatus(id: number) {
  return request.put({
    url: `/api/medicines/${id}/toggle-status`
  })
}

// 搜索药品档案（供药品选择器使用）
export function fetchSearchMedicine(keyword: string) {
  return request.get<any[]>({
    url: '/api/medicines/search',
    params: { keyword }
  })
}

// 导入医保药品目录（Excel上传）
export function fetchImportInsurance(file: File) {
  const formData = new FormData()
  formData.append('file', file)
  return request.post({
    url: '/api/medicines/import-insurance',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data' }
  })
}

// 下载医保药品导入模板
export function fetchDownloadInsuranceTemplate() {
  return request.get({
    url: '/api/medicines/insurance-template',
    responseType: 'blob'
  })
}
