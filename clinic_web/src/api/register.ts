import request from '@/utils/http'

// ========== 挂号管理 ==========

// 查询挂号记录（支持多条件筛选）
export function fetchSearchRegisters(params?: any) {
  return request.get({
    url: '/api/registers',
    params
  })
}

// 查询医生某天号源情况
export function fetchGetAvailableSlots(params: { doctor_id: number; visit_date: string }) {
  return request.get({
    url: '/api/registers/slots',
    params
  })
}

// 创建挂号
export function fetchAddRegister(data: any) {
  return request.post({
    url: '/api/registers',
    data
  })
}

// 获取挂号详情
export function fetchGetRegisterDetail(id: number) {
  return request.get({
    url: `/api/registers/${id}`
  })
}

// 取消挂号
export function fetchCancelRegister(id: number, data?: any) {
  return request.put({
    url: `/api/registers/${id}/cancel`,
    data
  })
}

// 叫号
export function fetchCallRegister(id: number) {
  return request.post({
    url: `/api/registers/${id}/call`
  })
}

// 获取当前队列
export function fetchGetCurrentQueue(params?: any) {
  return request.get({
    url: '/api/registers/current-queue',
    params
  })
}

// 调整顺序
export function fetchAdjustRegisterOrder(id: number, data: any) {
  return request.put({
    url: `/api/registers/${id}/adjust`,
    data
  })
}

// 轮询获取挂号记录更新（临时方案，等待 WebSocket 实施）
export function fetchPollRegisters(params?: any) {
  return request.get({
    url: '/api/registers/poll',
    params
  })
}

// 暂停就诊（患者去做检查）
export function fetchPauseForExamination(id: number) {
  return request.put({
    url: `/api/registers/${id}/pause`
  })
}

export interface RegisterCalendarDaySummary {
  total: number
  appointment_count: number
  waiting_count: number
}

export interface RegisterUpcomingAppointment {
  date: string
  count: number
}

export interface RegisterCalendarSummary {
  days: Record<string, RegisterCalendarDaySummary>
  upcoming_appointments: RegisterUpcomingAppointment[]
  upcoming_appointment_total: number
}

// 查询挂号月历每日预约/挂号汇总
export function fetchRegisterCalendarSummary(params: {
  start_date: string
  end_date: string
  doctor_id?: number
}) {
  return request.get<RegisterCalendarSummary>({
    url: '/api/registers/calendar-summary',
    params,
    showErrorMessage: false
  })
}

// 恢复就诊（检查完成后继续看诊）
export function fetchResumeFromExamination(id: number) {
  return request.put({
    url: `/api/registers/${id}/resume`
  })
}


