import { adviceLines } from './aiResultText'

export interface AdoptionContent {
  values: string[]
  needsChoice: boolean
}
const explanation =
  /^(?:分析|解释|原因|理由|依据|诊断依据|辨证依据|辨证要点|病因病机|病机|方义|功效|鉴别诊断|鉴别证候|鉴别要点|治疗目标|参考资料|出处)$/
const unknown =
  /^(?:待辨证|待明确|待核实|待确诊|待补充|尚不能|不能确定|无法确定|暂不能|资料不足|未提供|暂无|不明确|未知)/

function coreValue(value: string): string {
  // Only explicit explanation boundaries may be removed. Keep conditions and warnings intact.
  return value
    .split(/[；;。]\s*(?=(?:依据|理由|解释|分析|病因病机|方义)[：:])/)[0]
    .trim()
    .replace(/[。；;]+$/, '')
}

/** Extract declared values, never infer a diagnosis from symptoms or choose among alternatives. */
export function extractAiAdoption(field: string, content: string): AdoptionContent {
  const lines = adviceLines(content)
  const unique = (values: string[]) => [...new Set(values.filter(Boolean))]
  const labels: Record<string, string[]> = {
    diagnosis: ['病名', '中医病名', '中医诊断', '西医诊断', '诊断', '初步诊断', '可能诊断'],
    syndrome: ['证型', '证候', '中医证型', '辨证结论', '首要证型'],
    treatment: ['治法', '治则', '治则治法', '治疗原则']
  }
  if (field in labels) {
    const declared = lines
      .filter((line) => line.label && labels[field].includes(line.label))
      .flatMap((line) => {
        const value = coreValue(line.text)
        if (
          !value ||
          unknown.test(value) ||
          value.length > 80 ||
          /[：:]|临床表现|病因|病机|表现为|是指|可见|常见分型/.test(value)
        )
          return []
        return value.split(/\s*(?:或者|或)\s*/).map((part) => {
          if (line.label === '可能诊断' && !/疑似|待核实/.test(part)) return `${part}（疑似）`
          if (line.label === '初步诊断' && !/初步|疑似|待核实/.test(part)) return `${part}（初步）`
          return part
        })
      })
    if (declared.length) {
      const values = unique(declared)
      return { values, needsChoice: values.length > 1 }
    }
    if (field === 'syndrome') {
      const candidates = unique(
        lines
          .filter((line) => line.label && /证$/.test(line.label))
          .map((line) => `${line.label}（待辨证）`)
      )
      if (candidates.length) return { values: candidates, needsChoice: true }
    }
    // Old results sometimes contain an isolated name/value without a label.
    const isolated = lines
      .filter((line) => !line.label)
      .map((line) => coreValue(line.text))
      .filter(
        (value) =>
          value.length <= 40 &&
          !unknown.test(value) &&
          !/[。！？：:]/.test(value) &&
          !/根据|结合|表现|提示|常见|分型|依据|病机|分为/.test(value)
      )
    const values = isolated.length === 1 && lines.length === 1 ? isolated : []
    return { values, needsChoice: false }
  }

  const actionLabels: Record<string, string[]> = {
    advice: [
      '医嘱',
      '饮食',
      '饮食调护',
      '饮食建议',
      '生活方式',
      '生活指导',
      '起居',
      '起居调摄',
      '起居建议',
      '用药注意',
      '用药注意事项',
      '注意事项',
      '复诊',
      '复诊建议',
      '复诊时间',
      '随访',
      '随访建议',
      '复诊条件',
      '观察指标',
      '监测',
      '危险信号',
      '就医指征',
      '停药条件',
      '运动',
      '饮水',
      '情志调养'
    ],
    disposition: [
      '治法',
      '治疗方法',
      '治疗措施',
      '非药物治疗',
      '用药建议',
      '药品',
      '药名',
      '用法',
      '用量',
      '剂量',
      '途径',
      '频次',
      '疗程',
      '注意事项',
      '禁忌',
      '停药条件',
      '检查',
      '建议检查',
      '检查建议',
      '转诊',
      '转诊建议',
      '处置',
      '中成药选择',
      '中成药',
      '具体措施',
      '治疗方案'
    ],
    formula: [
      '方名',
      '方剂',
      '推荐方剂',
      '推荐方药',
      '方药',
      '组成',
      '加减',
      '煎服法',
      '疗程',
      '总剂数'
    ]
  }
  const allowed = actionLabels[field] || []
  const narrative =
    /根据|结合上述|其药物组成|其原理|其依据|这说明|这提示|分析认为|典型表现|常见分型|病因病机/
  const action =
    /^(?:避免|忌|禁用|慎用|停用|停止|监测|观察|记录|复诊|复查|随访|就诊|就医|转诊|建议|给予|采用|口服|外用|清淡|规律|注意|保持|适量|适当|每日|每天|必要时|如|若|出现|症状加重)/
  let actionGroup = false
  let skipExplanation = false
  const values: string[] = []
  for (const line of lines) {
    if (line.label) {
      skipExplanation = explanation.test(line.label)
      actionGroup = allowed.includes(line.label)
    }
    if (!line.label && line.bullet && action.test(line.text)) skipExplanation = false
    if (skipExplanation) continue
    const value = coreValue(line.text)
    if (!value) continue
    if (actionGroup && (narrative.test(value) || value.length > 180))
      return { values: [], needsChoice: false }
    if (narrative.test(value) || /^(?:由于|因为)/.test(value)) continue
    if (actionGroup || action.test(value)) values.push(value)
  }
  return { values: unique(values), needsChoice: false }
}
