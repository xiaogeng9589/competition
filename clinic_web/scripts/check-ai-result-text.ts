import assert from 'node:assert/strict'
import { cleanAiText, adviceLines, plainAiText } from '../src/views/outpatient/utils/aiResultText'
const source =
  '1. **治法**：以“活血祛瘀，通络止痛”为主。^[10]^。\n2. **方药**：需核实过敏史，暂不提供剂量 [9]。\n3. **外治法**：\n· **针灸疗法**：由专业人员评估。[^10]'
const clean = cleanAiText(source, [9, 10])
assert(!clean.includes('**'))
assert(!clean.includes('^[10]'))
assert(!clean.includes('[9]'))
assert.deepEqual(
  adviceLines(clean).map((line) => line.label),
  ['治法', '方药', '外治法', '针灸疗法']
)
const adopted = plainAiText(clean)
assert(adopted.includes('需核实过敏史，暂不提供剂量'))
assert(!adopted.startsWith('1.'))
const clinical =
  '0.5 mg，每日2次；血小板 100×10^9/L；范围 [3,5]；分级 [1]；不得自行停药；孕妇禁用。'
assert.equal(cleanAiText(clinical), clinical)
assert.equal(plainAiText(clinical), clinical)
assert.equal(cleanAiText('2*3*4，10**9/L，10^9/L'), '2*3*4，10**9/L，10^9/L')
assert.equal(
  cleanAiText('### **【诊疗建议】**\n**尚不能确定诊断**'),
  '【诊疗建议】\n尚不能确定诊断'
)
assert.equal(cleanAiText('<script>alert(1)</script>'), '<script>alert(1)</script>') // Vue text interpolation, never v-html.
console.log(
  'PASS: screenshot markup, extracted labels, clean adoption, preserved doses/lab notation/uncertainty, evidence-aware references'
)

assert.equal(cleanAiText('10**9/L，10**6/L，**需复核**'), '10**9/L，10**6/L，需复核')
