export interface MedicalPrintData {
  clinicName: string
  clinicContact: string
  patientName: string
  gender: string
  age: string
  department: string
  visitDate: string
  visitType: string
  visitNo: string
  archiveNo: string
  doctor: string
  draft: boolean
  sections: { label: string; value: string }[]
  medications: { name: string; quantity: string; usage: string }[]
  services: string[]
}

const escapeHtml = (value: unknown) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (character) =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]!
  )

export function buildMedicalPrintDocument(data: MedicalPrintData) {
  const info = (label: string, value: string) =>
    `<div><span>${label}：</span>${escapeHtml(value || '—')}</div>`
  return `<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>${escapeHtml(data.patientName)}-门诊病历</title><style>
    *{box-sizing:border-box}html{color-scheme:light;background:#fff}body{margin:0;color:#111;background:#fff;font:14px/1.7 "SimSun","Songti SC","Microsoft YaHei",serif}
    .print-sheet{width:210mm;min-height:297mm;padding:16mm;margin:0 auto;background:#fff}
    header{text-align:center;border-bottom:2px solid #111;padding-bottom:12px;margin-bottom:14px}h1{font:600 23px/1.5 "Microsoft YaHei",sans-serif;margin:0 0 3px}h2{font-size:21px;letter-spacing:5px;margin:0;font-weight:600}.draft{font:12px/1.6 "Microsoft YaHei",sans-serif;margin:4px 0 0;color:#555}
    .patient-info{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px 14px;border-bottom:1px solid #111;padding-bottom:12px;margin-bottom:16px}.patient-info div{overflow-wrap:anywhere}.patient-info span{color:#333}
    .record-section{margin:0 0 12px;overflow-wrap:anywhere;white-space:pre-wrap;orphans:3;widows:3}.record-section strong{font-weight:700}
    h3{font-size:15px;margin:18px 0 8px;break-after:avoid}table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:13px}th,td{border:1px solid #777;padding:6px 8px;text-align:left;overflow-wrap:anywhere;vertical-align:top}thead{display:table-header-group}tr{break-inside:avoid}th:nth-child(2){width:18%}th:nth-child(3){width:40%}
    .services{margin:0;padding-left:22px}footer{break-inside:avoid}.signature{display:flex;justify-content:space-between;gap:20px;border-top:1px solid #111;margin-top:26px;padding-top:14px;break-inside:avoid}.contact{text-align:center;font-size:12px;color:#555;margin-top:20px;overflow-wrap:anywhere}
    @page{size:A4 portrait;margin:16mm}@media print{html,body{background:#fff}.print-sheet{width:auto;min-height:0;margin:0;padding:0}h1,h2,h3{break-after:avoid}body{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
  </style></head><body><article class="print-sheet"><header><h1>${escapeHtml(data.clinicName)}</h1><h2>门诊病历</h2>${data.draft ? '<p class="draft">草稿 · 未保存</p>' : ''}</header>
    <section class="patient-info">${info('姓名', data.patientName)}${info('性别', data.gender)}${info('年龄', data.age)}${info('科室', data.department)}${info('就诊日期', data.visitDate)}${info('就诊类型', data.visitType)}${info('门诊号', data.visitNo)}${info('档案号', data.archiveNo)}${info('接诊医师', data.doctor)}</section>
    <main>${data.sections.map((section) => `<p class="record-section"><strong>${escapeHtml(section.label)}：</strong>${escapeHtml(section.value || '未填写')}</p>`).join('')}
    ${data.medications.length ? `<h3>用药记录</h3><table><thead><tr><th>药品名称 / 规格</th><th>数量</th><th>用法用量</th></tr></thead><tbody>${data.medications.map((item) => `<tr><td>${escapeHtml(item.name)}</td><td>${escapeHtml(item.quantity)}</td><td>${escapeHtml(item.usage)}</td></tr>`).join('')}</tbody></table>` : ''}
    ${data.services.length ? `<h3>诊疗项目</h3><ul class="services">${data.services.map((item) => `<li>${escapeHtml(item)}</li>`).join('')}</ul>` : ''}</main>
    <footer><div class="signature"><span>接诊医师：${escapeHtml(data.doctor || '—')}</span><span>医师签名：________________</span></div>${data.clinicContact ? `<div class="contact">${escapeHtml(data.clinicContact)}</div>` : ''}</footer>
  </article></body></html>`
}
