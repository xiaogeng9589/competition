import { cleanAiText } from './aiResultText'
import type { PrescriptionLine } from '../components/prescriptionTypes'
export interface AiHerbalPrescription {
  formulaName: string
  form: '饮片'
  doses: number
  herbs: Array<{ name: string; dosage: number; instruction: string }>
  decoction: string
}
/** Only an explicit, single decoction formula is eligible for inventory import. */
export function parseAiHerbalPrescription(text: string): AiHerbalPrescription | undefined {
  const clean = cleanAiText(text)
  if ((clean.match(/^方名[：:]/gm) || []).length !== 1) return
  const formulaName = clean.match(/^方名[：:]\s*(.+)$/m)?.[1]?.trim()
  const form = clean.match(/^剂型[：:]\s*(.+)$/m)?.[1]?.trim()
  const dosesText = clean.match(/^总剂数[：:]\s*(\d+)\s*剂?\s*$/m)?.[1]
  const decoction = clean.match(/^煎服法[：:]\s*([\s\S]+)$/m)?.[1]?.trim()
  const body = clean.match(/^组成[（(]每剂[）)][：:]\s*\n([\s\S]*?)(?=^煎服法[：:])/m)?.[1]
  if (!formulaName || form !== '饮片' || !dosesText || !decoction || !body) return
  const doses = Number(dosesText)
  if (!Number.isInteger(doses) || doses < 1 || doses > 30) return
  const herbs: AiHerbalPrescription['herbs'] = []
  for (const row of body
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)) {
    const match = row.match(
      /^(?:\d+[.)、]\s*)?([\u4e00-\u9fff（）()]{1,24})\s*\|\s*(\d+(?:\.\d+)?)\s*(?:g|克)\s*\|\s*(.+)$/i
    )
    if (
      !match ||
      Number(match[2]) <= 0 ||
      Number(match[2]) * doses > 9999 ||
      herbs.some((herb) => herb.name === match[1])
    )
      return
    herbs.push({ name: match[1], dosage: Number(match[2]), instruction: match[3].trim() })
  }
  if (!herbs.length || herbs.length > 30) return
  return { formulaName, form, doses, herbs, decoction }
}
export function herbalStockIssue(item: PrescriptionLine): string {
  if (item.stockIssue) return item.stockIssue
  if (!item.drugId) return '无库存（未匹配药品）'
  if (item.stock === undefined || !Number.isFinite(Number(item.stock))) return '库存待核实'
  if (Number(item.stock) <= 0) return '无库存'
  if (item.quantity > Number(item.stock)) return `库存不足（现有 ${item.stock}${item.unit || 'g'}）`
  return ''
}
