import assert from 'node:assert/strict'
import { parseAiPrescriptionDraft } from '../src/views/outpatient/utils/aiPrescriptionFields'
const draft = {
  items: [
    {
      drug_id: 1,
      drug_name: '示例药',
      prescription_kind: 'external',
      usage: null,
      dosage: null,
      dosage_unit: null,
      frequency: null,
      course: null,
      quantity: null,
      unit: '盒'
    }
  ],
  services: [
    { service_item_id: 2, service_name: '示例项目', quantity: 2, frequency: '每日一次', days: 3 }
  ]
}
assert.deepEqual(parseAiPrescriptionDraft(JSON.stringify(draft)), draft)
assert.deepEqual(parseAiPrescriptionDraft('```json\n' + JSON.stringify(draft) + '\n```'), draft)
assert.equal(parseAiPrescriptionDraft('{"items":['), undefined)
assert.equal(parseAiPrescriptionDraft('{"items":{},"services":[]}'), undefined)
assert.equal(
  parseAiPrescriptionDraft(
    JSON.stringify({ items: Array.from({ length: 31 }, () => draft.items[0]), services: [] })
  ),
  undefined
)
console.log(
  'PASS: drug/project structured fields, explicit unknowns preserved, fenced JSON and incomplete stream handling'
)
