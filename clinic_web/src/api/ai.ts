import request from '@/utils/http'
import { useWorkspaceStore } from '@/store/modules/workspace'

// AI 诊断建议请求参数
export interface AiDiagnosisRequest {
  interaction?: 'analysis'
  response_style?: 'conversation' | 'structured'
  patient_name?: string
  patient_id?: number
  patient_gender?: number
  patient_age?: number // 患者年龄（优先使用，避免从出生日期计算不准确）
  visit_record_id?: number
  provider?: 'baichuan_m3_plus'
  medical_record: {
    patient_name?: string
    patient_age?: number
    patient_gender?: number
    chief_complaint?: string
    onset_date?: string
    present_illness?: string
    past_history?: string
    allergy_history?: string
    physical_exam?: string
    tcm_diagnosis?: string
    syndrome?: string
    treatment?: string
    family_history?: string
    personal_history?: string
    surgical_history?: string
    menstrual_history?: string
    pregnancy_info?: string
    gestational_week?: string
    marital_history?: string
    vaccination_history?: string
    auxiliary_exam?: string
    treatment_plan?: string
    differential_diagnosis?: string
    epidemiological_history?: string
    diagnosis?: string
    formula?: string
    disposition?: string
    advice?: string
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
  configured: boolean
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
    url: '/api/ai/diagnosis/providers',
    timeout: 60000,
    showErrorMessage: false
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
export interface AiStreamChunk {
  analysis_id?: number
  reasoning?: string
  content?: string
  error?: string
  done?: boolean
  model?: string
  thinking?: {
    status?: string
    summary?: string
    steps?: Array<{ kind?: string; status?: string }>
  }
  evidence?: AiEvidence[]
}

export interface AiEvidence {
  ref_num: number
  id?: string
  url?: string
  title?: string
  title_zh?: string
  publish_date?: string
  journal_name?: string
}

export interface AiChatMessage {
  role: 'user' | 'assistant'
  content: string
}

export interface AiChatRequest {
  interaction: 'chat'
  analysis_id: number
  messages: AiChatMessage[]
}

export async function* streamAiDiagnosis(
  data: AiDiagnosisRequest | AiChatRequest,
  token: string,
  signal?: AbortSignal
): AsyncGenerator<AiStreamChunk> {
  const baseUrl = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '')
  const workspace = useWorkspaceStore()
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    Authorization: `Bearer ${token}`,
    Accept: 'text/event-stream'
  }
  if (workspace.type && workspace.id) {
    headers['X-Workspace-Type'] = workspace.type
    headers['X-Workspace-Id'] = String(workspace.id)
  }
  const response = await fetch(`${baseUrl}/api/ai/diagnosis/stream`, {
    method: 'POST',
    headers,
    body: JSON.stringify(data),
    signal
  })
  if (!response.ok) {
    const error = await response.json().catch(() => null)
    const validation = error?.errors ? Object.values(error.errors).flat()[0] : undefined
    throw new Error(
      String(validation || error?.msg || error?.message || `分析请求失败（${response.status}）`)
    )
  }
  if (!response.headers.get('content-type')?.includes('text/event-stream')) {
    throw new Error('服务未返回流式响应，请重新分析')
  }
  const reader = response.body?.getReader()
  if (!reader) throw new Error('无法获取响应流')
  const decoder = new TextDecoder('utf-8')
  let buffer = ''
  try {
    while (true) {
      const { done, value } = await reader.read()
      buffer += done ? decoder.decode() : decoder.decode(value, { stream: true })
      const lines = buffer.split('\n')
      buffer = lines.pop() || ''
      if (done && buffer.trim()) lines.push(buffer)
      for (const line of lines) {
        const result = parseSseLine(line)
        if (!result) continue
        yield result
        if (result.done || result.error) return
      }
      if (done) throw new Error('分析连接中断，结果不完整，请重新分析')
    }
  } finally {
    await reader.cancel().catch(() => undefined)
    reader.releaseLock()
  }
}

function parseSseLine(line: string): AiStreamChunk | null {
  const trimmed = line.trim()
  if (!trimmed.startsWith('data:')) return null
  const json = trimmed.slice(5).trim()
  if (json === '[DONE]') return { done: true }
  try {
    return JSON.parse(json) as AiStreamChunk
  } catch {
    throw new Error('流式数据格式异常，请重新分析')
  }
}

export interface ResolvedAiPrescription {
  items: Array<
    import('@/views/outpatient/utils/aiPrescriptionFields').AiPrescriptionItem & {
      spec: string
      price: number
      stock: number
      stock_issue: string
      category_name?: string
      herbal_form: string
    }
  >
  services: import('@/api/clinic-service-items').ClinicServiceLine[]
  herbal_regimen:
    | (Omit<
        import('@/views/outpatient/components/prescriptionTypes').HerbalRegimen,
        'volume' | 'dailyDoses'
      > & { volume: number | null; dailyDoses: number | null })
    | null
}
export function resolveAiPrescriptionFields(
  data: import('@/views/outpatient/utils/aiPrescriptionFields').AiPrescriptionDraft
) {
  return request.post<ResolvedAiPrescription>({
    url: '/api/ai/prescription/resolve',
    data,
    showErrorMessage: false
  })
}
