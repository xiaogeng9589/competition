/** Presentation-only cleanup: never summarize away clinical qualifiers or quantities. */
export function cleanAiText(value: string, referenceNumbers: number[] = []): string {
  const references = new Set(referenceNumbers.map(String))
  return (
    value
      .replace(/\r\n?/g, '\n')
      // Explicit citation syntax, including the provider's ^[10]^ form.
      .replace(/\^\[\d+(?:\s*[,，、-]\s*\d+)*\]\^?/g, '')
      .replace(/\[\^\d+\]/g, '')
      .replace(/\[\d+\]\^/g, '')
      // Bare numeric brackets are citations only when linked to returned evidence.
      .replace(/\[(\d+)\]/g, (match, number: string) => (references.has(number) ? '' : match))
      .replace(/([。；，])(?:\s*\1)+/g, '$1')
      .replace(/(?<!\d)\*\*([^\n]*?)\*\*(?!\d)/g, '$1')
      .replace(/__([^\n]*?)__/g, '$1')
      .replace(/`([^`\n]+)`/g, '$1')
      .replace(/^\s{0,3}#{1,6}\s+/gm, '')
      .replace(/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/gm, '')
      .split('\n')
      .map((line) => line.trimEnd())
      .join('\n')
      .replace(/\n{3,}/g, '\n\n')
      .trim()
  )
}

export interface AdviceLine {
  label?: string
  text: string
  bullet: boolean
}

export function adviceLines(value: string): AdviceLine[] {
  return cleanAiText(value)
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const bullet = /^(?:[-*•·]\s+|\d{1,3}[.)、]\s+)/.test(line)
      const text = line.replace(/^(?:[-*•·]\s+|\d{1,3}[.)、]\s+)/, '')
      const match = text.match(/^([\u4e00-\u9fff][\u4e00-\u9fff /（）、]{0,14})[：:]\s*(.*)$/)
      return match ? { label: match[1], text: match[2], bullet } : { text, bullet }
    })
}

export function plainAiText(value: string): string {
  return adviceLines(value)
    .map((line) => (line.label ? `${line.label}：${line.text}` : line.text))
    .join('\n')
}
