import type { PrescriptionLine } from '../components/prescriptionTypes'

export type HerbalProcessingMethod = '自煎' | '代煎' | '打粉'

export const HERBAL_PROCESSING_OPTIONS: HerbalProcessingMethod[] = ['自煎', '代煎', '打粉']

export const HERBAL_DECOCTION_FOOTNOTES = [
  '先煎',
  '后下',
  '包煎',
  '另煎',
  '烊化',
  '冲服',
  '捣碎',
  '去滓重煎'
] as const

export interface HerbalSafetyAlert {
  type: '十八反' | '十九畏'
  level: 'danger' | 'warning'
  herbs: [string, string]
  rule: string
  message: string
}

interface ConflictRule {
  type: '十八反' | '十九畏'
  groupA: string[]
  groupB: string[]
  labelA: string
  labelB: string
}

const CONFLICT_RULES: ConflictRule[] = [
  // 十八反
  {
    type: '十八反',
    groupA: ['甘草'],
    groupB: ['甘遂', '大戟', '京大戟', '红大戟', '海藻', '芫花'],
    labelA: '甘草',
    labelB: '甘遂/大戟/海藻/芫花'
  },
  {
    type: '十八反',
    groupA: ['乌头', '川乌', '草乌', '附子', '附片', '黑顺片', '白附片', '淡附片'],
    groupB: ['半夏', '瓜蒌', '全瓜蒌', '瓜蒌皮', '瓜蒌仁', '天花粉', '贝母', '川贝', '浙贝', '白蔹', '白及'],
    labelA: '乌头/附子',
    labelB: '半夏/瓜蒌/贝母/白蔹/白及'
  },
  {
    type: '十八反',
    groupA: ['藜芦'],
    groupB: ['人参', '党参', '西洋参', '沙参', '丹参', '玄参', '苦参', '细辛', '白芍', '赤芍', '芍药'],
    labelA: '藜芦',
    labelB: '诸参/细辛/芍药'
  },
  // 十九畏
  {
    type: '十九畏',
    groupA: ['硫黄', '硫磺'],
    groupB: ['朴硝', '芒硝', '玄明粉'],
    labelA: '硫黄',
    labelB: '朴硝/芒硝'
  },
  {
    type: '十九畏',
    groupA: ['狼毒'],
    groupB: ['密陀僧'],
    labelA: '狼毒',
    labelB: '密陀僧'
  },
  {
    type: '十九畏',
    groupA: ['巴豆'],
    groupB: ['牵牛', '牵牛子', '黑丑', '白丑'],
    labelA: '巴豆',
    labelB: '牵牛子'
  },
  {
    type: '十九畏',
    groupA: ['丁香', '公丁香', '母丁香'],
    groupB: ['郁金'],
    labelA: '丁香',
    labelB: '郁金'
  },
  {
    type: '十九畏',
    groupA: ['牙硝', '芒硝'],
    groupB: ['三棱'],
    labelA: '牙硝',
    labelB: '三棱'
  },
  {
    type: '十九畏',
    groupA: ['川乌', '草乌', '乌头'],
    groupB: ['犀角', '水牛角'],
    labelA: '川乌/草乌',
    labelB: '犀角'
  },
  {
    type: '十九畏',
    groupA: ['人参'],
    groupB: ['五灵脂'],
    labelA: '人参',
    labelB: '五灵脂'
  },
  {
    type: '十九畏',
    groupA: ['官桂', '肉桂'],
    groupB: ['赤石脂'],
    labelA: '官桂/肉桂',
    labelB: '赤石脂'
  }
]

/**
 * 归一化中药饮片名称，剥离括号规格与常见炮制前缀，便于准确匹配十八反/十九畏规则。
 */
export function normalizeHerbName(rawName: string): string {
  const withoutParens = rawName.replace(/[（(][^）)]*[）)]/g, '').trim()
  return withoutParens
    .replace(/^(生|熟|炒|焦|麸炒|清炒|土炒|米炒|炙|蜜炙|蜜|制|法|姜|清|醋|酒|盐|煅|煨|蒸|烫|漂)/, '')
    .replace(/(炭|片|丝|粒|段|饮片|配方颗粒|颗粒)$/, '')
    .trim()
}

function matchesAnyKeyword(normalizedName: string, keywords: string[]): boolean {
  if (!normalizedName) return false
  return keywords.some(
    (keyword) =>
      normalizedName === keyword ||
      normalizedName.includes(keyword) ||
      (normalizedName.length >= 2 && keyword.includes(normalizedName))
  )
}

export function detectHerbalConflicts(lines: PrescriptionLine[]): HerbalSafetyAlert[] {
  if (lines.length < 2) return []

  const normalized = lines.map((line) => ({
    raw: line.name,
    norm: normalizeHerbName(line.name)
  }))

  const alerts: HerbalSafetyAlert[] = []
  const seen = new Set<string>()

  for (const rule of CONFLICT_RULES) {
    const matchedA = normalized.filter((item) => matchesAnyKeyword(item.norm, rule.groupA))
    if (!matchedA.length) continue
    const matchedB = normalized.filter((item) => matchesAnyKeyword(item.norm, rule.groupB))
    if (!matchedB.length) continue

    for (const a of matchedA) {
      for (const b of matchedB) {
        if (a.raw === b.raw) continue
        const pairKey = [a.raw, b.raw].sort().join('::') + '::' + rule.type
        if (seen.has(pairKey)) continue
        seen.add(pairKey)

        alerts.push({
          type: rule.type,
          level: rule.type === '十八反' ? 'danger' : 'warning',
          herbs: [a.raw, b.raw],
          rule: `${rule.labelA} ${rule.type === '十八反' ? '反' : '畏'} ${rule.labelB}`,
          message: `「${a.raw}」与「${b.raw}」存在${rule.type}配伍禁忌，请医师核实确认`
        })
      }
    }
  }

  return alerts
}

export function formatHerbWeight(value: number): string {
  if (!Number.isFinite(value)) return '0'
  return String(Number(value.toFixed(2)))
}
