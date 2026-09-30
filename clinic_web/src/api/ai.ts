import request from '@/utils/http'

// AI 诊断建议请求参数
export interface AiDiagnosisRequest {
  patient_id: number
  patient_age?: number // 患者年龄（优先使用，避免从出生日期计算不准确）
  visit_record_id?: number
  provider?: 'baichuan' | 'baichuan_m3' // AI 模型提供商
  medical_record: {
    chief_complaint?: string
    present_illness?: string
    past_history?: string
    allergy_history?: string
    physical_exam?: string
    tcm_diagnosis?: string
  }
  history_records?: Array<{
    diagnosis?: string
    visitDate?: string
    complaint?: string
  }>
  // 新增中医模式字段
  mode?: 'western' | 'tcm'
  tcm_school?: string
  treatment_methods?: string[]
  herb_count_range?: string
}

// AI 模型提供商信息
export interface AiProvider {
  key: string
  name: string
  description: string
}

// 诊断建议
export interface DiagnosisSuggestion {
  name: string
  probability: '高' | '中' | '低'
  basis: string
  differential: string[]
}

// 检查建议
export interface ExaminationSuggestion {
  name: string
  purpose: string
  priority: '必要' | '建议' | '可选'
}

// 处方建议
export interface PrescriptionSuggestion {
  drug_name: string
  spec: string
  usage: string
  frequency: string
  days: number
  purpose: string
}

// 医嘱建议
export interface AdviceSuggestion {
  medication_guide: string
  lifestyle: string
  diet: string
  follow_up: string
  warning_signs: string[]
}

// AI 诊断响应
export interface AiDiagnosisResponse {
  diagnosis: {
    suggestions: DiagnosisSuggestion[]
  }
  examination: {
    suggestions: ExaminationSuggestion[]
  }
  prescription: {
    suggestions: PrescriptionSuggestion[]
    warnings: string[]
  }
  advice: AdviceSuggestion
  generated_at: string
  model_version: string
}

// 中医模式的结果数据结构
export interface TcmResultData {
  diagnosis: {
    tcmName: string
    westernName: string
    icdCode: string
    items?: string[]
  }
  syndromeAnalysis: {
    pathogenesis: string
    syndromeType: string
    treatmentPrinciple: string
    westernDiagnosis?: string
    items?: string[]
  }
  herbPrescription?: {
    formulaName: string
    herbs: Array<{
      name: string
      dosage: string
      effect: string
      role: '君' | '臣' | '佐' | '使'
    }>
    decoction: string
    course: string
    items?: string[]
  }
  contraindications?: {
    hasContraindication: boolean
    items: Array<{
      pair: string
      reason: string
    }>
    summary: string
  }
  acupuncturePlan?: {
    points: Array<{
      name: string
      location: string
      method: string
      reinforceReduce: string
      retentionTime: string
    }>
    frequency: string
  }
  moxibustionPlan?: {
    points: string
    method: string
    duration: string
    course: string
  }
  cuppingPlan?: {
    area: string
    method: string
    retentionTime: string
    precautions: string
  }
  scrapingPlan?: {
    area: string
    method: string
    direction: string
    precautions: string
  }
  plasterPlan?: {
    points: string
    composition: string
    duration: string
    course: string
  }
  advice: {
    diet: string
    lifestyle: string
    emotional: string
    followUp: string
    items?: string[]
  }
  rawContent?: string
}

/**
 * 获取支持的 AI 模型列表
 */
export function fetchAiProviders() {
  return request.get<AiProvider[]>({
    url: '/api/ai/diagnosis/providers'
  })
}

/**
 * 生成 AI 诊断建议（非流式）
 * 注意：AI 响应可能需要 15-30 秒，设置较长超时时间
 */
export function fetchGenerateAiDiagnosis(data: AiDiagnosisRequest) {
  return request.post<AiDiagnosisResponse>({
    url: '/api/ai/diagnosis/generate',
    data,
    timeout: 120000 // AI 请求需要更长超时时间（120秒）
  })
}

/**
 * 流式生成 AI 诊断建议（支持实时思考过程）
 * 封装 SSE 监听逻辑，接收后端推送的流式数据
 */
export async function* streamAiDiagnosis(
  data: AiDiagnosisRequest,
  token: string
): AsyncGenerator<{ reasoning?: string; content?: string; error?: string; done?: boolean }> {
  // 开发环境通过 Vite 代理（使用相对路径），生产环境使用完整 URL
  const { VITE_API_URL } = import.meta.env
  // 开发环境 VITE_API_URL='/' 时使用相对路径走代理，避免 CORS 问题
  const baseUrl = VITE_API_URL === '/' ? '' : VITE_API_URL

  const response = await fetch(`${baseUrl}/api/ai/diagnosis/stream`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Authorization: `Bearer ${token}`,
      Accept: 'text/event-stream'
    },
    body: JSON.stringify(data)
  })

  if (!response.ok) {
    const errorText = await response.text()
    throw new Error(`请求失败: ${response.status} - ${errorText}`)
  }

  const reader = response.body?.getReader()
  if (!reader) {
    throw new Error('无法获取响应流')
  }

  const decoder = new TextDecoder('utf-8')
  let buffer = ''

  try {
    while (true) {
      const { done, value } = await reader.read()

      if (done) {
        // 处理缓冲区中剩余的数据
        if (buffer.trim()) {
          const lines = buffer.split('\n')
          for (const line of lines) {
            const result = parseSseLine(line)
            if (result) yield result
          }
        }
        break
      }

      // 逐字拼接并渲染返回的答案
      buffer += decoder.decode(value, { stream: true })

      // 按行分割处理 SSE 数据
      const lines = buffer.split('\n')
      buffer = lines.pop() || '' // 保留最后一个不完整的行

      for (const line of lines) {
        const result = parseSseLine(line)
        if (result) {
          if (result.done) {
            return
          }
          yield result
        }
      }
    }
  } finally {
    reader.releaseLock()
  }
}

/**
 * 解析 SSE 数据行
 */
function parseSseLine(
  line: string
): { reasoning?: string; content?: string; error?: string; done?: boolean } | null {
  const trimmed = line.trim()
  if (!trimmed || !trimmed.startsWith('data: ')) {
    return null
  }

  const jsonStr = trimmed.slice(6)
  if (jsonStr === '[DONE]') {
    return { done: true }
  }

  try {
    return JSON.parse(jsonStr)
  } catch {
    return null
  }
}
