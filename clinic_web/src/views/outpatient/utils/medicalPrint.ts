export interface PrintDrugRow {
  groupLabel: string
  name: string
  spec: string
  dosage: string
  usage: string
  frequency: string
  course: string
  quantity: string
  remark: string
}

export interface PrintInfusionGroup {
  groupLabel: string
  regimen: string
  items: {
    name: string
    spec: string
    skinTest: string
    dosage: string
    quantity: string
    remark: string
  }[]
}

export interface PrintHerbalPrescription {
  form: string
  processing: string
  doses: number
  usage: string
  dailyDoses: string
  frequency: string
  volume: string
  totalWeight: string
  herbs: {
    name: string
    spec: string
    quantity: string
    remark: string
  }[]
}

export interface PrintServiceRow {
  name: string
  frequency: string
  course: string
  quantity: string
  remark: string
}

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
  vitalSigns?: string[]
  sections: { label: string; value: string; highlight?: boolean }[]
  westernDrugs?: PrintDrugRow[]
  externalDrugs?: PrintDrugRow[]
  infusionGroups?: PrintInfusionGroup[]
  herbalPrescription?: PrintHerbalPrescription | null
  services?: PrintServiceRow[]
}

const escapeHtml = (value: unknown) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (character) =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]!
  )

const CN_NUMERALS = ['一', '二', '三', '四', '五']

function renderDrugTable(title: string, rows: PrintDrugRow[]): string {
  if (!rows.length) return ''
  const hasGroup = rows.some((row) => row.groupLabel && row.groupLabel !== '—')
  const body = rows
    .map((row, index) => {
      const nameHtml = `
        <div class="drug-title">
          <span class="drug-index">${index + 1}.</span>
          <span class="drug-name">${escapeHtml(row.name)}</span>
          ${row.spec ? `<span class="drug-spec">${escapeHtml(row.spec)}</span>` : ''}
        </div>
        ${row.remark ? `<div class="drug-remark">备注：${escapeHtml(row.remark)}</div>` : ''}
      `
      const usageText = [row.usage, row.frequency].filter(Boolean).join(' · ') || '—'
      return `<tr>
        ${hasGroup ? `<td class="col-group">${row.groupLabel && row.groupLabel !== '—' ? `<span class="group-tag">${escapeHtml(row.groupLabel)}</span>` : '<span class="muted">—</span>'}</td>` : ''}
        <td>${nameHtml}</td>
        <td class="num">${escapeHtml(row.dosage || '—')}</td>
        <td>${escapeHtml(usageText)}</td>
        <td class="num">${escapeHtml(row.course || '—')}</td>
        <td class="num strong col-right">${escapeHtml(row.quantity || '—')}</td>
      </tr>`
    })
    .join('')

  return `
    <div class="rx-block">
      <div class="rx-block-head">
        <span class="rp-mark">Rp</span>
        <span class="rx-block-title">${escapeHtml(title)}</span>
        <span class="rx-block-meta">共 ${rows.length} 种</span>
      </div>
      <table class="data-table">
        <thead>
          <tr>
            ${hasGroup ? '<th style="width:42px;text-align:center">分组</th>' : ''}
            <th>药品名称 / 规格</th>
            <th style="width:14%">单次剂量</th>
            <th style="width:22%">用法频次</th>
            <th style="width:10%">疗程</th>
            <th style="width:12%" class="col-right">数量</th>
          </tr>
        </thead>
        <tbody>${body}</tbody>
      </table>
    </div>
  `
}

function renderInfusionBlock(groups: PrintInfusionGroup[]): string {
  if (!groups.length) return ''
  const totalDrugs = groups.reduce((sum, group) => sum + group.items.length, 0)
  const blocks = groups
    .map(
      (group) => `
      <div class="infusion-group">
        <div class="infusion-group-bar">
          <span class="infusion-group-title">第 ${escapeHtml(group.groupLabel)} 组</span>
          <span class="infusion-regimen">${escapeHtml(group.regimen)}</span>
        </div>
        <table class="data-table infusion-table">
          <thead>
            <tr>
              <th>药品名称 / 规格</th>
              <th style="width:14%">皮试</th>
              <th style="width:16%">单次剂量</th>
              <th style="width:14%" class="col-right">数量</th>
            </tr>
          </thead>
          <tbody>
            ${group.items
              .map(
                (item, index) => `<tr>
                  <td>
                    <div class="drug-title">
                      <span class="drug-index">${index + 1}.</span>
                      <span class="drug-name">${escapeHtml(item.name)}</span>
                      ${item.spec ? `<span class="drug-spec">${escapeHtml(item.spec)}</span>` : ''}
                    </div>
                    ${item.remark ? `<div class="drug-remark">备注：${escapeHtml(item.remark)}</div>` : ''}
                  </td>
                  <td>${escapeHtml(item.skinTest || '—')}</td>
                  <td class="num">${escapeHtml(item.dosage || '—')}</td>
                  <td class="num strong col-right">${escapeHtml(item.quantity || '—')}</td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table>
      </div>
    `
    )
    .join('')

  return `
    <div class="rx-block">
      <div class="rx-block-head">
        <span class="rp-mark">Rp</span>
        <span class="rx-block-title">输注处方</span>
        <span class="rx-block-meta">${groups.length} 组 · 共 ${totalDrugs} 种</span>
      </div>
      ${blocks}
    </div>
  `
}

function renderHerbalBlock(herbal: PrintHerbalPrescription | null | undefined): string {
  if (!herbal || !herbal.herbs.length) return ''
  const cells = herbal.herbs
    .map(
      (herb) => `
      <div class="herb-cell">
        <div class="herb-cell-left">
          <span class="herb-name">${escapeHtml(herb.name)}</span>
          ${herb.spec ? `<span class="herb-spec">${escapeHtml(herb.spec)}</span>` : ''}
          ${herb.remark ? `<span class="herb-note">${escapeHtml(herb.remark)}</span>` : ''}
        </div>
        <span class="herb-qty num">${escapeHtml(herb.quantity)}</span>
      </div>
    `
    )
    .join('')

  const formSummary = [herbal.form, herbal.processing].filter(Boolean).join(' · ')
  const regimenParts = [
    herbal.doses ? `共 ${herbal.doses} 剂` : '',
    herbal.usage,
    herbal.dailyDoses,
    herbal.frequency,
    herbal.volume
  ].filter(Boolean)

  return `
    <div class="rx-block">
      <div class="rx-block-head">
        <span class="rp-mark">Rp</span>
        <span class="rx-block-title">中药处方</span>
        <span class="rx-block-meta">${escapeHtml(formSummary)} · 共 ${herbal.herbs.length} 味${herbal.totalWeight ? ` · 单剂 ${escapeHtml(herbal.totalWeight)}` : ''}</span>
      </div>
      <div class="herb-grid">${cells}</div>
      <div class="herb-regimen-bar">
        <span class="herb-regimen-label">服法与剂数：</span>
        <span>${escapeHtml(regimenParts.join('，') || '遵医嘱')}</span>
      </div>
    </div>
  `
}

function renderServicesTable(services: PrintServiceRow[]): string {
  if (!services.length) return ''
  return `
    <table class="data-table">
      <thead>
        <tr>
          <th>项目名称</th>
          <th style="width:16%">频次</th>
          <th style="width:14%">疗程</th>
          <th style="width:12%" class="col-right">次数</th>
          <th style="width:24%">备注</th>
        </tr>
      </thead>
      <tbody>
        ${services
          .map(
            (item, index) => `<tr>
              <td>
                <div class="drug-title">
                  <span class="drug-index">${index + 1}.</span>
                  <span class="drug-name">${escapeHtml(item.name)}</span>
                </div>
              </td>
              <td>${escapeHtml(item.frequency || '—')}</td>
              <td class="num">${escapeHtml(item.course || '—')}</td>
              <td class="num strong col-right">${escapeHtml(item.quantity || '—')}</td>
              <td>${escapeHtml(item.remark || '—')}</td>
            </tr>`
          )
          .join('')}
      </tbody>
    </table>
  `
}

export function buildMedicalPrintDocument(data: MedicalPrintData) {
  const info = (label: string, value: string) =>
    `<div class="info-item"><span class="info-label">${label}：</span><span class="info-val">${escapeHtml(value || '—')}</span></div>`

  const westernDrugs = data.westernDrugs || []
  const externalDrugs = data.externalDrugs || []
  const infusionGroups = data.infusionGroups || []
  const herbalPrescription = data.herbalPrescription
  const services = data.services || []
  const vitalSigns = data.vitalSigns || []

  const hasPrescriptions =
    westernDrugs.length > 0 ||
    externalDrugs.length > 0 ||
    infusionGroups.length > 0 ||
    Boolean(herbalPrescription?.herbs.length)

  let sectionOrder = 0
  const nextSectionTitle = (title: string) => {
    const numeral = CN_NUMERALS[sectionOrder] || String(sectionOrder + 1)
    sectionOrder += 1
    return `<h3 class="section-heading"><span>${numeral}、${escapeHtml(title)}</span></h3>`
  }

  return `<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>${escapeHtml(data.patientName)}-门诊电子病历</title><style>
    *{box-sizing:border-box}
    html{color-scheme:light;background:#fff}
    body{
      margin:0;
      color:#111827;
      background:#fff;
      font:13.5px/1.65 "PingFang SC","Hiragino Sans GB","Microsoft YaHei","Noto Sans SC",-apple-system,BlinkMacSystemFont,sans-serif;
      -webkit-font-smoothing:antialiased;
      font-variant-numeric:tabular-nums;
    }
    .print-sheet{
      display:flex;
      flex-direction:column;
      width:210mm;
      min-height:297mm;
      padding:14mm 15mm 13mm;
      margin:0 auto;
      background:#fff;
    }
    .doc-header{
      position:relative;
      text-align:center;
      padding-bottom:10px;
      margin-bottom:12px;
      border-bottom:2px solid #111827;
    }
    .doc-header::after{
      content:"";
      display:block;
      position:absolute;
      left:0;
      right:0;
      bottom:-5px;
      height:1px;
      background:#9ca3af;
    }
    .doc-clinic{
      margin:0 0 2px;
      font-size:19px;
      font-weight:700;
      letter-spacing:1.5px;
      color:#111827;
    }
    .doc-title{
      margin:0;
      font-size:15px;
      font-weight:600;
      letter-spacing:6px;
      color:#1f2937;
    }
    .draft-badge{
      position:absolute;
      top:2px;
      right:0;
      padding:2px 8px;
      font-size:11px;
      font-weight:500;
      color:#b45309;
      background:#fffbeb;
      border:1px dashed #f59e0b;
      border-radius:4px;
    }
    .patient-info{
      display:grid;
      grid-template-columns:repeat(3,minmax(0,1fr));
      gap:6px 20px;
      padding:10px 0 12px;
      margin:6px 0 0;
      border-bottom:1px solid #d1d5db;
      font-size:13px;
    }
    .info-item{
      display:flex;
      min-width:0;
      line-height:1.5;
    }
    .info-label{
      flex-shrink:0;
      color:#6b7280;
    }
    .info-val{
      color:#111827;
      font-weight:500;
      overflow-wrap:anywhere;
    }
    .vitals-strip{
      display:flex;
      flex-wrap:wrap;
      gap:4px 16px;
      align-items:center;
      padding:8px 0;
      margin:0;
      font-size:12.5px;
      color:#374151;
      border-bottom:1px solid #e5e7eb;
    }
    .vitals-title{
      font-weight:600;
      color:#111827;
    }
    .doc-main{
      flex:1;
    }
    .section-heading{
      display:flex;
      align-items:center;
      margin:18px 0 10px;
      padding-bottom:5px;
      font-size:14px;
      font-weight:700;
      color:#111827;
      border-bottom:1px solid #e5e7eb;
      break-after:avoid;
    }
    .section-heading span{
      display:inline-flex;
      align-items:center;
      line-height:1.25;
      letter-spacing:0.5px;
    }
    .record-grid{
      display:flex;
      flex-direction:column;
      gap:7px;
    }
    .record-row{
      display:grid;
      grid-template-columns:76px minmax(0,1fr);
      gap:8px;
      align-items:baseline;
      font-size:13px;
      line-height:1.65;
      orphans:3;
      widows:3;
    }
    .record-label{
      font-weight:600;
      color:#4b5563;
      text-align:justify;
      text-align-last:justify;
      padding-right:6px;
      position:relative;
    }
    .record-label::after{
      content:"：";
      position:absolute;
      right:-4px;
      top:0;
    }
    .record-value{
      padding-left:4px;
      color:#111827;
      white-space:pre-wrap;
      overflow-wrap:anywhere;
    }
    .record-value.is-empty{
      color:#9ca3af;
    }
    .record-value.is-highlight{
      font-weight:600;
      color:#111827;
    }
    .rx-block{
      margin-bottom:16px;
      break-inside:avoid;
    }
    .rx-block:last-child{
      margin-bottom:0;
    }
    .rx-block-head{
      display:flex;
      align-items:baseline;
      gap:8px;
      padding:2px 0 6px;
    }
    .rp-mark{
      font-family:Georgia,"Times New Roman",serif;
      font-size:16px;
      font-weight:700;
      font-style:italic;
      line-height:1;
      color:#111827;
    }
    .rx-block-title{
      font-size:13px;
      font-weight:600;
      color:#111827;
    }
    .rx-block-meta{
      margin-left:auto;
      font-size:12px;
      color:#6b7280;
    }
    .data-table{
      width:100%;
      border-collapse:collapse;
      table-layout:fixed;
      font-size:12.5px;
    }
    .data-table th,
    .data-table td{
      padding:7px 6px;
      text-align:left;
      vertical-align:top;
      border:0;
      overflow-wrap:anywhere;
    }
    .data-table th:first-child,
    .data-table td:first-child{
      padding-left:0;
    }
    .data-table th:last-child,
    .data-table td:last-child{
      padding-right:0;
    }
    .data-table th{
      padding-top:5px;
      padding-bottom:6px;
      font-size:11.5px;
      font-weight:500;
      color:#6b7280;
      border-bottom:1px solid #d1d5db;
    }
    .data-table tbody td{
      border-bottom:1px dashed #e5e7eb;
    }
    .data-table tbody tr:last-child td{
      border-bottom:1px solid #e5e7eb;
    }
    .data-table thead{
      display:table-header-group;
    }
    .data-table tr{
      break-inside:avoid;
    }
    .col-group{
      text-align:center!important;
      vertical-align:middle!important;
    }
    .col-right{
      text-align:right!important;
    }
    .group-tag{
      display:inline-block;
      font-size:11.5px;
      font-weight:600;
      color:#374151;
    }
    .drug-title{
      display:flex;
      flex-wrap:wrap;
      gap:2px 6px;
      align-items:baseline;
    }
    .drug-index{
      color:#6b7280;
      font-size:12px;
      font-variant-numeric:tabular-nums;
    }
    .drug-name{
      font-weight:500;
      color:#111827;
    }
    .drug-spec{
      font-size:11.5px;
      color:#6b7280;
    }
    .drug-remark{
      margin-top:2px;
      padding-left:16px;
      font-size:11.5px;
      color:#6b7280;
    }
    .num{
      font-variant-numeric:tabular-nums;
      white-space:nowrap;
    }
    .strong{
      font-weight:600;
      color:#111827;
    }
    .muted{
      color:#9ca3af;
    }
    .infusion-group{
      margin-bottom:10px;
    }
    .infusion-group:last-child{
      margin-bottom:0;
    }
    .infusion-group-bar{
      display:flex;
      flex-wrap:wrap;
      align-items:baseline;
      gap:8px;
      padding:4px 0;
      font-size:12px;
    }
    .infusion-group-title{
      font-weight:600;
      color:#111827;
    }
    .infusion-regimen{
      color:#4b5563;
    }
    .herb-grid{
      display:grid;
      grid-template-columns:repeat(4,minmax(0,1fr));
      gap:8px 22px;
      padding:8px 0 10px;
      border-top:1px solid #d1d5db;
    }
    .herb-cell{
      display:flex;
      align-items:baseline;
      justify-content:space-between;
      gap:6px;
      font-size:12.5px;
    }
    .herb-cell-left{
      display:flex;
      flex-wrap:wrap;
      gap:2px 4px;
      align-items:baseline;
      min-width:0;
    }
    .herb-name{
      font-weight:500;
      color:#111827;
    }
    .herb-spec{
      font-size:11px;
      color:#6b7280;
    }
    .herb-note{
      font-size:11px;
      color:#4b5563;
    }
    .herb-note::before{
      content:"(";
    }
    .herb-note::after{
      content:")";
    }
    .herb-qty{
      flex-shrink:0;
      font-weight:600;
      color:#111827;
    }
    .herb-regimen-bar{
      padding:8px 0 2px;
      font-size:12.5px;
      color:#1f2937;
      border-top:1px dashed #e5e7eb;
    }
    .herb-regimen-label{
      font-weight:600;
      color:#4b5563;
    }
    .doc-footer{
      margin-top:auto;
      padding-top:18px;
      break-inside:avoid;
    }
    .signature{
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:20px;
      padding-top:12px;
      border-top:1px solid #111827;
      font-size:13px;
      color:#1f2937;
    }
    .signature-left{
      display:flex;
      gap:20px;
    }
    .signature-line{
      display:inline-block;
      width:110px;
      border-bottom:1px solid #9ca3af;
      vertical-align:-2px;
    }
    .contact{
      margin-top:10px;
      text-align:center;
      font-size:11.5px;
      color:#6b7280;
      overflow-wrap:anywhere;
    }
    @page{
      size:A4 portrait;
      margin:14mm 15mm;
    }
    @media print{
      html,body{background:#fff}
      .print-sheet{width:auto;min-height:0;margin:0;padding:0}
      .doc-footer{margin-top:20px}
      h1,h2,h3,.section-heading{break-after:avoid}
      body{print-color-adjust:exact;-webkit-print-color-adjust:exact}
    }
  </style></head><body><article class="print-sheet">
    <header class="doc-header">
      <h1 class="doc-clinic">${escapeHtml(data.clinicName)}</h1>
      <h2 class="doc-title">门诊电子病历</h2>
      ${data.draft ? '<span class="draft-badge">草稿 · 未保存</span>' : ''}
    </header>
    <section class="patient-info">
      ${info('姓名', data.patientName)}${info('性别', data.gender)}${info('年龄', data.age)}
      ${info('科室', data.department)}${info('就诊日期', data.visitDate)}${info('就诊类型', data.visitType)}
      ${info('门诊号', data.visitNo)}${info('档案号', data.archiveNo)}${info('接诊医师', data.doctor)}
    </section>
    ${vitalSigns.length ? `<section class="vitals-strip"><span class="vitals-title">生命体征：</span><span>${escapeHtml(vitalSigns.join('  ·  '))}</span></section>` : ''}
    <main class="doc-main">
      ${nextSectionTitle('诊疗记录')}
      <section class="record-grid">
        ${data.sections
          .map(
            (section) =>
              `<div class="record-row"><span class="record-label">${escapeHtml(section.label)}</span><span class="record-value${section.value ? (section.highlight ? ' is-highlight' : '') : ' is-empty'}">${escapeHtml(section.value || '未填写')}</span></div>`
          )
          .join('')}
      </section>
      ${
        hasPrescriptions
          ? `${nextSectionTitle('处方与用药记录')}
             ${renderDrugTable('成药处方', westernDrugs)}
             ${renderInfusionBlock(infusionGroups)}
             ${renderHerbalBlock(herbalPrescription)}
             ${renderDrugTable('外治处方', externalDrugs)}`
          : ''
      }
      ${services.length ? `${nextSectionTitle('诊疗项目')}${renderServicesTable(services)}` : ''}
    </main>
    <footer class="doc-footer">
      <div class="signature">
        <div class="signature-left">
          <span>接诊医师：${escapeHtml(data.doctor || '—')}</span>
          <span>就诊日期：${escapeHtml(data.visitDate || '—')}</span>
        </div>
        <span>医师签名：<span class="signature-line"></span></span>
      </div>
      ${data.clinicContact ? `<div class="contact">${escapeHtml(data.clinicContact)}</div>` : ''}
    </footer>
  </article></body></html>`
}
