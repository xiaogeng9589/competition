import assert from 'node:assert/strict'
import { extractAiAdoption as extract } from '../src/views/outpatient/utils/aiAdoption'
assert.deepEqual(extract('syndrome', '证型：脾虚气滞证\n依据：胃脘胀闷，食少纳呆。').values, [
  '脾虚气滞证'
])
const screenshot =
  '根据现有信息，症状以餐后上腹胀满为主。结合中医辨证分型常见分为五种证型：\n脾虚气滞证：胃脘痞闷或胀痛，食少纳呆。\n肝胃不和证：胃脘胀满或疼痛，两胁胀满。\n脾胃湿热证：胃脘痞满，口干口苦。'
const candidates = extract('syndrome', screenshot)
assert(candidates.needsChoice)
assert.deepEqual(candidates.values, [
  '脾虚气滞证（待辨证）',
  '肝胃不和证（待辨证）',
  '脾胃湿热证（待辨证）'
])
assert.deepEqual(
  extract('diagnosis', '病名：功能性消化不良（待核实）\n依据：检查尚不完整。').values,
  ['功能性消化不良（待核实）']
)
assert.deepEqual(extract('diagnosis', '可能诊断：甲病或乙病').values, [
  '甲病（疑似）',
  '乙病（疑似）'
])
assert.deepEqual(extract('treatment', '治法：健脾理气\n依据：脾虚气滞。').values, ['健脾理气'])
assert.deepEqual(
  extract(
    'advice',
    '饮食：清淡饮食，避免辛辣。\n依据：有助减少刺激。\n复诊：若出现持续胸痛，立即就医。'
  ).values,
  ['清淡饮食，避免辛辣', '若出现持续胸痛，立即就医']
)
assert.deepEqual(extract('advice', '注意事项：孕妇禁用；不得自行停药。').values, [
  '孕妇禁用；不得自行停药'
])
assert.deepEqual(
  extract(
    'disposition',
    '药名：示例药（需核对）\n剂量：0.5 mg\n频次：每日2次\n禁忌：过敏者禁用\n依据：示例解释。'
  ).values,
  ['示例药（需核对）', '0.5 mg', '每日2次', '过敏者禁用']
)
assert.deepEqual(extract('formula', '方名：测试方\n方义：解释内容。').values, ['测试方'])
assert.deepEqual(extract('syndrome', '证型：待辨证（资料不足）').values, [])
assert.deepEqual(extract('diagnosis', '根据症状考虑多种情况，需检查判断。').values, [])
assert.deepEqual(extract('advice', '用药注意：根据肝肾功能调整，不可自行服药。').values, []) // Review instead of silently dropping a safety condition.
console.log(
  'PASS: screenshot candidates, field-specific values, no explanatory paragraphs, preserved uncertainty/dose/conditional warnings, manual review fallback'
)
