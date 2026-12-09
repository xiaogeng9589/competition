<template>
  <ElDialog
    v-model="visible"
    title="费用预览"
    width="min(680px, 94vw)"
    class="fee-preview-dialog"
    append-to-body
    align-center
    destroy-on-close
  >
    <div class="fee-preview-body">
      <div class="fee-register-bar">
        <div class="fee-register-left">
          <span class="fee-register-label">诊查费</span>
          <span v-if="registerFeeNote" class="fee-register-note">{{ registerFeeNote }}</span>
        </div>
        <span class="fee-register-amount num">¥ {{ registerFee.toFixed(2) }}</span>
      </div>

      <ElScrollbar max-height="min(56vh, 440px)" class="fee-preview-scroll">
        <div class="fee-sections">
          <section v-for="section in drugSections" :key="section.key" class="fee-section">
            <table class="fee-table" :aria-label="section.title">
              <colgroup>
                <col />
                <col class="col-price" />
                <col class="col-qty" />
                <col class="col-amount" />
              </colgroup>
              <thead>
                <tr>
                  <th class="col-name">
                    <span class="section-head-title">
                      <ArtSvgIcon :icon="section.icon" :class="['section-icon', section.key]" />
                      <span>{{ section.title }}</span>
                      <span class="section-head-meta">{{ section.meta }}</span>
                    </span>
                  </th>
                  <th class="col-right">单价</th>
                  <th class="col-right">{{ section.qtyHeader }}</th>
                  <th class="col-right">金额</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, rowIndex) in section.rows" :key="rowIndex">
                  <td class="col-name">
                    <div class="item-name-line">
                      <span v-if="row.groupLabel" class="item-group-badge">{{
                        row.groupLabel
                      }}</span>
                      <span class="item-name" :title="row.name">{{ row.name }}</span>
                      <span v-if="row.spec" class="item-spec">{{ row.spec }}</span>
                      <span v-if="row.isSplitSale" class="item-tag">拆零</span>
                    </div>
                  </td>
                  <td class="col-right num">
                    ¥{{ row.unitPrice.toFixed(2)
                    }}<span v-if="row.priceUnit" class="unit-muted">/{{ row.priceUnit }}</span>
                  </td>
                  <td class="col-right num">{{ row.quantityText }}</td>
                  <td class="col-right num item-amount">¥{{ row.amount.toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
            <div class="fee-section-subtotal">
              <span v-if="section.subtotalHint" class="subtotal-hint">{{
                section.subtotalHint
              }}</span>
              <span class="subtotal-label">小计</span>
              <strong class="subtotal-value num">¥{{ section.subtotal.toFixed(2) }}</strong>
            </div>
          </section>

          <section v-if="serviceRows.length" class="fee-section">
            <table class="fee-table" aria-label="诊疗项目">
              <colgroup>
                <col />
                <col class="col-price" />
                <col class="col-qty" />
                <col class="col-amount" />
              </colgroup>
              <thead>
                <tr>
                  <th class="col-name">
                    <span class="section-head-title">
                      <ArtSvgIcon icon="ri:hand-heart-fill" class="section-icon service" />
                      <span>诊疗项目</span>
                      <span class="section-head-meta">共 {{ serviceRows.length }} 项</span>
                    </span>
                  </th>
                  <th class="col-right">单价</th>
                  <th class="col-right">次数</th>
                  <th class="col-right">金额</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in serviceRows" :key="row.id">
                  <td class="col-name">
                    <div class="item-name-line">
                      <span class="item-name" :title="row.name">{{ row.name }}</span>
                      <span v-if="row.category" class="item-spec">{{ row.category }}</span>
                      <span v-if="row.feeId" class="item-tag is-settled">已录入</span>
                    </div>
                  </td>
                  <td class="col-right num">¥{{ row.unitPrice.toFixed(2) }}</td>
                  <td class="col-right num">{{ row.quantity }} 次</td>
                  <td class="col-right num item-amount">¥{{ row.amount.toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
            <div class="fee-section-subtotal">
              <span class="subtotal-label">小计</span>
              <strong class="subtotal-value num">¥{{ serviceSubtotal.toFixed(2) }}</strong>
            </div>
          </section>

          <div v-if="!drugSections.length && !serviceRows.length" class="fee-empty">
            暂未开具药品处方或诊疗项目，当前仅包含诊查费
          </div>
        </div>
      </ElScrollbar>

      <div v-if="canEditPrescriptionPrice" class="fee-override-bar">
        <div class="override-info">
          <span class="override-label">处方金额调整</span>
          <span class="override-origin num">原价 ¥{{ prescriptionSubtotal.toFixed(2) }}</span>
        </div>
        <div class="override-control">
          <ElInputNumber
            v-model="overrideDraft"
            :min="0"
            :max="99999999"
            :precision="2"
            :controls="false"
            size="small"
            :placeholder="prescriptionSubtotal.toFixed(2)"
            aria-label="处方金额"
            class="override-input"
          />
          <ElButton
            v-if="overrideDraft !== undefined"
            link
            type="primary"
            size="small"
            @click="overrideDraft = undefined"
          >
            恢复原价
          </ElButton>
        </div>
      </div>
    </div>

    <template #footer>
      <div class="fee-preview-footer">
        <div class="fee-breakdown">
          <span>诊查费 ¥{{ registerFee.toFixed(2) }}</span>
          <span v-if="drugSections.length"
            >+ 药品费 ¥{{ effectivePrescriptionFee.toFixed(2) }}</span
          >
          <span v-if="serviceRows.length">+ 诊疗项目 ¥{{ serviceSubtotal.toFixed(2) }}</span>
        </div>
        <div class="fee-footer-right">
          <div class="fee-grand-total">
            <span class="total-label">总费用：</span>
            <strong class="total-amount num">¥{{ grandTotal.toFixed(2) }}</strong>
          </div>
          <div class="fee-footer-actions">
            <ElButton v-if="canEditPrescriptionPrice" @click="visible = false">取消</ElButton>
            <ElButton v-if="canEditPrescriptionPrice" type="primary" @click="confirmOverride">
              保存
            </ElButton>
            <ElButton v-else type="primary" @click="visible = false">关闭</ElButton>
          </div>
        </div>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import {
    prescriptionKind,
    type HerbalRegimen,
    type PrescriptionKind,
    type PrescriptionLine,
    type PrescriptionService
  } from './prescriptionTypes'

  const visible = defineModel<boolean>({ required: true })
  const amountOverride = defineModel<number | undefined>('amountOverride')

  const props = defineProps<{
    registerFee: number
    registerFeeNote?: string
    prescriptions: PrescriptionLine[]
    services: PrescriptionService[]
    herbalRegimen: HerbalRegimen
    canEditPrice: boolean
    readonly: boolean
  }>()

  const overrideDraft = ref<number | undefined>(undefined)

  watch(visible, (open) => {
    if (open) overrideDraft.value = amountOverride.value
  })

  const canEditPrescriptionPrice = computed(
    () => props.canEditPrice && !props.readonly && props.prescriptions.length > 0
  )

  const herbalDoses = computed(() => Math.max(1, Number(props.herbalRegimen?.doses || 1)))

  const formatQty = (value: number) => {
    if (!Number.isFinite(value)) return '0'
    return Number.isInteger(value) ? String(value) : Number(value.toFixed(2)).toString()
  }

  interface FeeSectionRow {
    groupLabel?: string
    name: string
    spec?: string
    isSplitSale?: boolean
    unitPrice: number
    priceUnit?: string
    quantityText: string
    amount: number
  }

  interface FeeSection {
    key: Exclude<PrescriptionKind, 'service'>
    title: string
    icon: string
    meta: string
    qtyHeader: string
    subtotalHint?: string
    rows: FeeSectionRow[]
    subtotal: number
  }

  const SECTION_META: {
    key: Exclude<PrescriptionKind, 'service'>
    title: string
    icon: string
  }[] = [
    { key: 'western', title: '成药处方', icon: 'ri:capsule-fill' },
    { key: 'infusion', title: '输注处方', icon: 'ri:syringe-fill' },
    { key: 'herbal', title: '中药处方', icon: 'ri:leaf-fill' },
    { key: 'external', title: '外治处方', icon: 'ri:heart-pulse-fill' }
  ]

  const drugSections = computed<FeeSection[]>(() => {
    const sections: FeeSection[] = []
    for (const config of SECTION_META) {
      const rawLines = props.prescriptions.filter((item) => prescriptionKind(item) === config.key)
      if (!rawLines.length) continue

      if (config.key === 'herbal') {
        const doses = herbalDoses.value
        const form = props.herbalRegimen?.form || '饮片'
        const processing =
          form === '饮片'
            ? props.herbalRegimen?.processingMethod ||
              (props.herbalRegimen?.processing ? '代煎' : '自煎')
            : ''
        let singleDoseAmount = 0
        const rows: FeeSectionRow[] = rawLines.map((item) => {
          const unitPrice = item.isSplitSale
            ? Number(item.splitPrice || 0)
            : Number(item.price || 0)
          const qty = Number(item.quantity || 0)
          const unit = item.isSplitSale ? item.minPackUnit || 'g' : item.unit || 'g'
          const singlePrice = unitPrice * qty
          singleDoseAmount += singlePrice
          const totalAmount = singlePrice * doses
          return {
            name: item.name,
            spec: item.spec || '',
            unitPrice,
            priceUnit: unit,
            quantityText:
              doses > 1 ? `${formatQty(qty)} ${unit} × ${doses}剂` : `${formatQty(qty)} ${unit}`,
            amount: totalAmount
          }
        })
        const subtotal = singleDoseAmount * doses
        const metaParts = [form, processing, `共 ${doses} 剂`, `${rawLines.length} 味`].filter(
          Boolean
        )
        sections.push({
          key: config.key,
          title: config.title,
          icon: config.icon,
          meta: metaParts.join(' · '),
          qtyHeader: doses > 1 ? '用量 × 剂数' : '数量',
          subtotalHint:
            doses > 1 ? `单剂 ¥${singleDoseAmount.toFixed(2)} × ${doses} 剂` : undefined,
          rows,
          subtotal
        })
        continue
      }

      // 成药 / 输注 / 外治：按分组号排序并映射 1-based 序号
      const isInfusion = config.key === 'infusion'
      const groupNos = [
        ...new Set(
          rawLines
            .map((item) => (isInfusion ? item.groupNo || 1 : item.groupNo || 0))
            .filter((num) => num > 0)
        )
      ].sort((a, b) => a - b)
      const groupOrdinals = new Map(groupNos.map((num, index) => [num, `组${index + 1}`]))
      const ordered = [
        ...groupNos.flatMap((num) =>
          rawLines.filter((item) => (isInfusion ? item.groupNo || 1 : item.groupNo || 0) === num)
        ),
        ...(isInfusion ? [] : rawLines.filter((item) => !item.groupNo))
      ]

      let subtotal = 0
      const rows: FeeSectionRow[] = ordered.map((item) => {
        const unitPrice = item.isSplitSale ? Number(item.splitPrice || 0) : Number(item.price || 0)
        const qty = Number(item.quantity || 0)
        const unit = item.isSplitSale ? item.minPackUnit || '' : item.unit || ''
        const amount = unitPrice * qty
        subtotal += amount
        const groupNum = isInfusion ? item.groupNo || 1 : item.groupNo || 0
        return {
          groupLabel: groupNum ? groupOrdinals.get(groupNum) : undefined,
          name: item.name,
          spec: item.spec || '',
          isSplitSale: Boolean(item.isSplitSale),
          unitPrice,
          quantityText: `${formatQty(qty)}${unit ? ` ${unit}` : ''}`,
          amount
        }
      })

      const meta = isInfusion
        ? `${groupNos.length} 组 · 共 ${rawLines.length} 种`
        : `共 ${rawLines.length} 种`
      sections.push({
        key: config.key,
        title: config.title,
        icon: config.icon,
        meta,
        qtyHeader: '数量',
        rows,
        subtotal
      })
    }
    return sections
  })

  const serviceRows = computed(() =>
    props.services.map((item) => {
      const unitPrice = Number(item.price || 0)
      const quantity = Number(item.quantity || 0)
      return {
        id: item.id,
        name: item.name,
        category: item.category || '',
        feeId: item.feeId,
        unitPrice,
        quantity,
        amount: unitPrice * quantity
      }
    })
  )

  const prescriptionSubtotal = computed(() =>
    drugSections.value.reduce((sum, section) => sum + section.subtotal, 0)
  )

  const serviceSubtotal = computed(() =>
    serviceRows.value.reduce((sum, row) => sum + row.amount, 0)
  )

  const effectivePrescriptionFee = computed(() =>
    canEditPrescriptionPrice.value && overrideDraft.value !== undefined
      ? overrideDraft.value
      : (amountOverride.value ?? prescriptionSubtotal.value)
  )

  const grandTotal = computed(
    () => props.registerFee + effectivePrescriptionFee.value + serviceSubtotal.value
  )

  function confirmOverride() {
    amountOverride.value = overrideDraft.value
    visible.value = false
  }
</script>

<style scoped lang="scss">
  .fee-preview-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .fee-register-bar {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    background: var(--el-fill-color-lighter);
    border-bottom: 1px dashed var(--el-border-color);
    border-radius: 6px;
  }

  .fee-register-left {
    display: flex;
    gap: 8px;
    align-items: baseline;
  }

  .fee-register-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .fee-register-note {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .fee-register-amount {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .fee-preview-scroll {
    min-width: 0;
  }

  .fee-sections {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding-right: 2px;
  }

  .fee-section {
    overflow: hidden;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }

  .fee-table {
    width: 100%;
    font-size: 13px;
    color: var(--el-text-color-primary);
    table-layout: fixed;
    border-spacing: 0;
    border-collapse: collapse;
  }

  .col-price {
    width: 96px;
  }

  .col-qty {
    width: 112px;
  }

  .col-amount {
    width: 96px;
  }

  .fee-table thead tr {
    background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
  }

  .fee-table th {
    padding: 8px 12px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--el-text-color-regular);
    text-align: left;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .fee-table td {
    padding: 9px 12px;
    vertical-align: middle;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .fee-table .col-right {
    text-align: right;
  }

  .section-head-title {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    color: var(--el-text-color-primary);
  }

  .section-icon {
    font-size: 14px;

    &.western {
      color: var(--el-color-primary);
    }

    &.infusion {
      color: var(--el-color-primary-light-3);
    }

    &.herbal {
      color: var(--el-color-success);
    }

    &.external {
      color: var(--el-color-danger);
    }

    &.service {
      color: var(--el-color-warning);
    }
  }

  .section-head-meta {
    font-size: 11.5px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .item-name-line {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 6px;
    align-items: center;
    min-width: 0;
  }

  .item-group-badge {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    height: 18px;
    padding: 0 5px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 4px;
  }

  .item-name {
    font-weight: 500;
    color: var(--el-text-color-primary);
    overflow-wrap: anywhere;
  }

  .item-spec {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .item-tag {
    padding: 0 5px;
    font-size: 11px;
    line-height: 18px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    border-radius: 4px;

    &.is-settled {
      color: var(--el-color-warning);
      background: var(--el-color-warning-light-9);
    }
  }

  .unit-muted {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .item-amount {
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .fee-section-subtotal {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: flex-end;
    padding: 7px 12px;
    font-size: 12.5px;
    background: var(--el-fill-color-blank);
  }

  .subtotal-hint {
    margin-right: auto;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .subtotal-label {
    color: var(--el-text-color-secondary);
  }

  .subtotal-value {
    min-width: 76px;
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    text-align: right;
  }

  .fee-empty {
    padding: 28px 16px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
    text-align: center;
    background: var(--el-fill-color-lighter);
    border-radius: 6px;
  }

  .fee-override-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 12px;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 20%, transparent);
    border-radius: 6px;
  }

  .override-info {
    display: flex;
    gap: 8px;
    align-items: baseline;
  }

  .override-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .override-origin {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .override-control {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .override-input {
    width: 112px;
  }

  .fee-preview-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 16px;
    align-items: center;
    justify-content: space-between;
  }

  .fee-breakdown {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 8px;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .fee-footer-right {
    display: flex;
    gap: 14px;
    align-items: center;
    margin-left: auto;
  }

  .fee-grand-total {
    display: inline-flex;
    align-items: baseline;
    white-space: nowrap;
  }

  .total-label {
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  .total-amount {
    font-size: 18px;
    font-weight: 700;
    color: color-mix(in srgb, var(--el-color-danger) 82%, var(--el-text-color-primary));
  }

  .fee-footer-actions {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .num {
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }

  @media (width <= 600px) {
    .col-price {
      width: 74px;
    }

    .col-qty {
      width: 84px;
    }

    .col-amount {
      width: 76px;
    }

    .fee-table th,
    .fee-table td {
      padding: 8px;
    }

    .fee-breakdown {
      display: none;
    }
  }
</style>
