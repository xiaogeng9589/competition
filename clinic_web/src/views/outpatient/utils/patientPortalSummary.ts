import type { PortalItem } from '@/api/patient-portal'
import {
  prescriptionKind,
  type HerbalRegimen,
  type PrescriptionLine,
  type PrescriptionService
} from '../components/prescriptionTypes'

export interface OutpatientPortalDraftInput {
  diagnosis?: string
  syndrome?: string
  advice?: string
  doctorName?: string
  departmentName?: string
  prescriptions: PrescriptionLine[]
  services: PrescriptionService[]
  herbalRegimen?: HerbalRegimen
}

export interface PortalDraftResult {
  title: string
  content: string
}

export interface PortalCareTemplate {
  key: string
  label: string
  text: string
}

export const PORTAL_CARE_TEMPLATES: PortalCareTemplate[] = [
  {
    key: 'infusion',
    label: '输液后护理',
    text: '【输液后注意事项】拔针后请用无菌棉签按压穿刺点 3～5 分钟，不要揉搓；当天针眼处避免沾水。如出现局部红肿、皮疹、心慌气短等不适，请及时联系诊所或就近就医。'
  },
  {
    key: 'herbal',
    label: '中药煎服提示',
    text: '【中药服用说明】服药期间饮食宜清淡，少食生冷、油腻、辛辣及浓茶；中药建议饭后半小时温服，与西药间隔 30～60 分钟分开服用。'
  },
  {
    key: 'fever',
    label: '发热居家观察',
    text: '【发热居家观察】多饮温开水、注意休息，定时监测体温；体温超过 38.5℃ 时按医嘱规范使用退热药（避免重复叠加含同类退热成分的复方感冒药）。若持续高热超 3 天、精神萎靡或呼吸急促，请立即复诊。'
  },
  {
    key: 'followup',
    label: '复诊与随访提醒',
    text: '【复诊提醒】请按疗程规范用药，若用药 3 天后症状无明显缓解，或出现新发不适，请通过小程序预约复诊或直接发起诊后咨询。'
  }
]

const todayDateString = (): string => {
  const now = new Date()
  const y = now.getFullYear()
  const m = String(now.getMonth() + 1).padStart(2, '0')
  const d = String(now.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const formatDrugUsageLine = (item: PrescriptionLine): string => {
  const dose = [item.dosage, item.dosageUnit].filter(Boolean).join('')
  const parts = [
    item.usage,
    dose ? `每次 ${dose}` : '',
    item.frequency,
    item.days ? `共 ${item.days} 天` : '',
    item.remark ? `备注：${item.remark}` : ''
  ].filter(Boolean)
  const spec = item.spec ? `（${item.spec}）` : ''
  return `- ${item.name}${spec}${parts.length ? `：${parts.join('，')}` : ''}`
}

const groupInfusionLines = (lines: PrescriptionLine[]): string[] => {
  const groups = new Map<number, PrescriptionLine[]>()
  for (const line of lines) {
    const num = line.groupNo || 1
    if (!groups.has(num)) groups.set(num, [])
    groups.get(num)!.push(line)
  }
  return [...groups.entries()]
    .sort(([a], [b]) => a - b)
    .map(([, list], index) => {
      const first = list[0]
      const names = list.map((l) => l.name).join(' + ')
      const regimen = [
        first?.usage || '静脉滴注',
        first?.dropRate,
        first?.frequency,
        first?.days ? `共 ${first.days} 天` : ''
      ]
        .filter(Boolean)
        .join('，')
      const skinTest = list.some((l) => l.skinTest === '需皮试') ? '（含需皮试药品）' : ''
      return `- 第 ${index + 1} 组：${names}（${regimen}）${skinTest}`
    })
}

const formatHerbalSummary = (lines: PrescriptionLine[], regimen?: HerbalRegimen): string => {
  const doses = regimen?.doses || 1
  const form = regimen?.form || '饮片'
  const method =
    form === '颗粒'
      ? '配方颗粒冲服'
      : regimen?.processingMethod || (regimen?.processing ? '代煎' : '自煎')
  const freq = regimen?.frequency || '1日2次'
  const volume = regimen?.volume ? `每次约 ${regimen.volume}ml` : ''
  const detail = [`共 ${doses} 剂`, form, method, regimen?.usage || '煎服', freq, volume]
    .filter(Boolean)
    .join('，')
  return `- 中药处方（含 ${lines.length} 味药材）：${detail}`
}

/**
 * 基于当前门诊诊断、处方与医嘱，生成面向患者本人、经医生核实后可发布的「就诊摘要」草稿。
 */
export function buildVisitSummaryDraft(input: OutpatientPortalDraftInput): PortalDraftResult {
  const dateLabel = todayDateString()
  const title = `${dateLabel} 门诊就诊摘要`
  const sections: string[] = []

  const clinician = [input.departmentName, input.doctorName].filter(Boolean).join(' · ')
  if (clinician) {
    sections.push(`就诊科室/医师：${clinician}`)
  }

  const diagParts = [input.diagnosis?.trim(), input.syndrome?.trim()].filter(Boolean)
  if (diagParts.length) {
    sections.push(`本次诊断参考：${diagParts.join('；')}`)
  }

  const westernLines = input.prescriptions.filter(
    (item) => prescriptionKind(item) === 'western' || prescriptionKind(item) === 'external'
  )
  const infusionLines = input.prescriptions.filter((item) => prescriptionKind(item) === 'infusion')
  const herbalLines = input.prescriptions.filter((item) => prescriptionKind(item) === 'herbal')

  const medLines: string[] = []
  westernLines.forEach((item) => medLines.push(formatDrugUsageLine(item)))
  if (infusionLines.length) {
    medLines.push(...groupInfusionLines(infusionLines))
  }
  if (herbalLines.length) {
    medLines.push(formatHerbalSummary(herbalLines, input.herbalRegimen))
  }
  if (medLines.length) {
    sections.push(`本次用药安排：\n${medLines.join('\n')}`)
  }

  if (input.services.length) {
    const serviceText = input.services
      .map((s) => `- ${s.name}${s.quantity > 1 ? ` × ${s.quantity}` : ''}`)
      .join('\n')
    sections.push(`诊疗/检查项目：\n${serviceText}`)
  }

  if (input.advice?.trim()) {
    sections.push(`医生医嘱：\n${input.advice.trim()}`)
  }

  if (!sections.length) {
    sections.push(
      '本次门诊已完成接诊，请按医嘱规律作息与用药；如后续症状变化，可在小程序内随时联系诊所。'
    )
  } else {
    sections.push(
      '温馨提示：以上为本次就诊要点整理，请遵医嘱用药；如有疑问可在小程序内点击咨询或预约复诊。'
    )
  }

  return {
    title,
    content: sections.join('\n\n').slice(0, 2000)
  }
}

/**
 * 基于当前处方类型与医嘱，生成面向患者的「诊后事项」草稿（支持小程序“已理解 / 需要解释”回执）。
 */
export function buildPostCareDraft(input: OutpatientPortalDraftInput): PortalDraftResult {
  const diagShort = input.diagnosis
    ?.trim()
    .split(/[；;，,\n]/)[0]
    ?.trim()
  const title = diagShort ? `${diagShort} · 诊后注意事项` : '诊后用药与居家注意事项'
  const blocks: string[] = []

  if (input.advice?.trim()) {
    blocks.push(`1. 医生重点医嘱：\n${input.advice.trim()}`)
  }

  const westernLines = input.prescriptions.filter(
    (item) => prescriptionKind(item) === 'western' || prescriptionKind(item) === 'external'
  )
  const infusionLines = input.prescriptions.filter((item) => prescriptionKind(item) === 'infusion')
  const herbalLines = input.prescriptions.filter((item) => prescriptionKind(item) === 'herbal')

  if (westernLines.length) {
    blocks.push(
      `${blocks.length + 1}. 居家用药方法：\n${westernLines.map(formatDrugUsageLine).join('\n')}`
    )
  }

  if (infusionLines.length) {
    blocks.push(
      `${blocks.length + 1}. 输液治疗提示：\n输液过程中如有针口肿痛、发冷或心慌，请立即告知护士；拔针后按压针眼 3～5 分钟，当天避免沾水。`
    )
  }

  if (herbalLines.length) {
    const isSelfDecoct =
      input.herbalRegimen?.form !== '颗粒' &&
      (input.herbalRegimen?.processingMethod === '自煎' || !input.herbalRegimen?.processing)
    const herbalTip = isSelfDecoct
      ? '中药自煎请先清水浸泡 30 分钟，武火煮沸后转文火煎煮 20～30 分钟，每剂煎 2 次混合后分次温服；服药期间忌生冷辛辣与浓茶。'
      : '代煎/颗粒中药请按医嘱温服，若需与西药同服建议间隔 30～60 分钟；服药期间饮食宜清淡，忌生冷油腻与浓茶。'
    blocks.push(`${blocks.length + 1}. 中药服用注意：\n${herbalTip}`)
  }

  blocks.push(
    `${blocks.length + 1}. 复诊与观察：\n如用药后症状持续不缓解、体温反复升高或出现药物过敏（皮疹、瘙痒、呼吸不适），请立即停药并联系诊所复诊。若对上述任何一项有疑问，请点击下方「需要解释」，医生会尽快回复您。`
  )

  return {
    title: title.slice(0, 120),
    content: blocks.join('\n\n').slice(0, 2000)
  }
}

export interface PortalInboxOverview {
  prechecks: PortalItem[]
  pendingReplies: PortalItem[]
  needsHelpCount: number
  publishedCount: number
}

export function summarizePortalItems(items: PortalItem[]): PortalInboxOverview {
  const prechecks = items.filter((item) => item.kind === 'precheck')
  const pendingReplies = items.filter((item) => ['pending', 'needs_help'].includes(item.status))
  const needsHelpCount = items.filter((item) => item.status === 'needs_help').length
  const publishedCount = items.filter((item) =>
    ['visit', 'care', 'message'].includes(item.kind)
  ).length
  return {
    prechecks,
    pendingReplies,
    needsHelpCount,
    publishedCount
  }
}
