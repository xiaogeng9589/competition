import request from '@/utils/http'

// ========== 营收报表 ==========

// 获取营收报表
export function fetchGetRevenueReport(params?: any) {
  return request.get({
    url: '/api/reports/revenue',
    params
  })
}

// 获取诊所对比报表
export function fetchGetClinicComparison(params?: any) {
  return request.get({
    url: '/api/reports/clinic-comparison',
    params
  })
}

// ========== 业务报表 ==========

// 获取药品销售报表
export function fetchGetDrugSalesReport(params?: any) {
  return request.get({
    url: '/api/reports/drug-sales',
    params
  })
}

// 获取医生接诊量报表
export function fetchGetDoctorVisitReport(params?: any) {
  return request.get({
    url: '/api/reports/doctor-visit',
    params
  })
}

// 获取患者增长报表
export function fetchGetPatientGrowthReport(params?: any) {
  return request.get({
    url: '/api/reports/patient-growth',
    params
  })
}

// 获取近期疾病排名
export function fetchGetDiseaseRanking(params?: any) {
  return request.get<Api.Report.DiseaseRankingResponse>({
    url: '/api/reports/disease-ranking',
    params
  })
}
