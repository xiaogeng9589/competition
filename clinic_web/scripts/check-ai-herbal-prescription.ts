import assert from 'node:assert/strict'
import {
  parseAiHerbalPrescription,
  herbalStockIssue
} from '../src/views/outpatient/utils/aiHerbalPrescription'
const source =
  '方名：测试方\n剂型：饮片\n总剂数：3\n组成（每剂）：\n白芍 | 0.5 g | 常规\n炙甘草 | 2 g | 后下\n煎服法：由医生核对。'
const result = parseAiHerbalPrescription(source)!
assert.equal(result.herbs[0].dosage, 0.5)
assert.equal(result.doses, 3)
for (const malformed of [
  source.replace('0.5 g', '3-5 g'),
  source.replace('剂型：饮片', '剂型：颗粒'),
  source.replace('总剂数：3', '总剂数：待定'),
  source.replace('炙甘草 | 2 g | 后下', '白芍 | 2 g | 后下'),
  source.replace('总剂数：3', '总剂数：0')
])
  assert.equal(parseAiHerbalPrescription(malformed), undefined)
const line = { drugId: 1, name: '示例', spec: '', quantity: 10, unit: 'g', stock: 20 }
assert.equal(herbalStockIssue(line), '')
assert(herbalStockIssue({ ...line, stock: 0 }).includes('无库存'))
assert(herbalStockIssue({ ...line, stock: 5 }).includes('不足'))
assert(herbalStockIssue({ ...line, drugId: undefined }).includes('未匹配'))
assert(herbalStockIssue({ ...line, stock: undefined }).includes('待核实'))
assert.equal(
  herbalStockIssue({ ...line, stockIssue: '库存查询失败，请重试' }),
  '库存查询失败，请重试'
)
console.log(
  'PASS: explicit single formula parsing, decimals, reject ambiguous doses/duplicates/granules, stock missing/zero/shortage/error'
)

assert.equal(parseAiHerbalPrescription(source + '\n方名：备选方'), undefined)
assert(
  parseAiHerbalPrescription(source + '\n特殊煎法及风险需核对')!.decoction.includes(
    '特殊煎法及风险需核对'
  )
)
