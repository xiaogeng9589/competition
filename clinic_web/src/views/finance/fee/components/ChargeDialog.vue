<!-- 收费弹窗 -->
<template>
  <ElDialog
    v-model="dialogVisible"
    title="收费"
    width="720px"
    align-center
    :close-on-click-modal="false"
    @open="onOpen"
  >
    <!-- 支付方式标签页 + 优惠 -->
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div class="pay-tabs app-tab-header">
        <div :class="['pay-tab', { active: payMode === 'single' }]" @click="switchMode('single')"
          >单种支付</div
        >
        <div :class="['pay-tab', { active: payMode === 'multi' }]" @click="switchMode('multi')"
          >多种支付</div
        >
        <div class="pay-tab-spacer"></div>
        <ElRadioGroup v-model="discountType" size="small" :disabled="!feePolicy.cashier_total_edit">
          <ElRadio value="none">无优惠</ElRadio>
          <ElRadio value="amount">金额优惠</ElRadio>
          <ElRadio value="percent">比例优惠</ElRadio>
        </ElRadioGroup>
      </div>

      <!-- 支付方式网格 -->
      <div class="pay-methods">
        <div
          v-for="method in payMethods"
          :key="method.key"
          :class="['pay-method-card', { active: isMethodSelected(method.key) }]"
          @click="toggleMethod(method.key)"
        >
          <span class="method-icon" v-if="method.svg" v-html="method.svg"></span>
          <span class="method-icon" v-else>{{ method.icon }}</span>
          <span class="method-name">{{ method.label }}</span>
          <ElIcon v-if="isMethodSelected(method.key)" class="check-icon"
            ><CircleCheckFilled
          /></ElIcon>
        </div>
      </div>

      <!-- 单种支付：单个金额输入 -->
      <div class="pay-inputs" v-if="payMode === 'single' && selectedMethod">
        <div class="input-group">
          <span class="input-label">{{ getMethodLabel(selectedMethod) }}：</span>
          <ElInput v-model="singlePayAmount" placeholder="0.00" style="width: 120px" size="default">
            <template #suffix>元</template>
          </ElInput>
        </div>
      </div>

      <!-- 多种支付：每个选中的方式都有金额输入，横排 -->
      <div class="pay-inputs" v-if="payMode === 'multi' && multiSelected.length > 0">
        <div class="input-group" v-for="key in multiSelected" :key="key">
          <span class="input-label">{{ getMethodLabel(key) }}：</span>
          <ElInput
            v-model="multiAmounts[key]"
            :placeholder="getMethodLabel(key)"
            style="width: 120px"
            size="default"
          >
            <template #suffix>元</template>
          </ElInput>
        </div>
      </div>

      <!-- 优惠输入 -->
      <div class="pay-inputs" v-if="discountType === 'amount'">
        <div class="input-group">
          <span class="input-label">优惠金额：</span>
          <ElInput v-model="discountValue" placeholder="0.00" style="width: 120px" size="default">
            <template #suffix>元</template>
          </ElInput>
        </div>
      </div>
      <div class="pay-inputs" v-if="discountType === 'percent'">
        <div class="input-group">
          <span class="input-label">折扣比例：</span>
          <ElInput v-model="discountPercent" placeholder="0" style="width: 100px" size="default">
            <template #suffix>%</template>
          </ElInput>
        </div>
      </div>

      <div v-if="feePolicy.cashier_total_edit" class="pay-inputs"
        ><div class="input-group"
          ><span class="input-label">整单金额：</span
          ><ElInputNumber
            v-model="manualAmount"
            :min="0"
            :max="99999999"
            :precision="2"
            :controls="false"
            placeholder="按应收金额"
          /><span>元</span></div
        ></div
      >
      <!-- 底部金额 -->
      <div class="pay-summary">
        <span
          >应收：<b class="text-danger">¥{{ totalAmountVal.toFixed(2) }}</b></span
        >
        <span class="ml-6"
          >实收：<b class="text-danger">¥{{ actualPay.toFixed(2) }}</b></span
        >
      </div></ElScrollbar
    >

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton
        type="primary"
        :loading="submitting"
        :disabled="policyLoading"
        @click="handleCharge(false)"
        >立即收费</ElButton
      >
      <ElButton
        type="warning"
        :loading="submitting"
        :disabled="policyLoading"
        @click="handleCharge(true)"
        >收费并打印小票</ElButton
      >
    </template>
  </ElDialog>
  <ElDialog
    v-model="receiptVisible"
    width="400px"
    align-center
    append-to-body
    :show-close="false"
    class="receipt-paper-dialog"
  >
    <div class="receipt-stage">
      <div class="receipt-stage-bar">
        <span class="stage-title">收费小票预览</span>
        <span class="stage-paper-tag">{{ receipt.paper }} 热敏纸</span>
      </div>

      <ElScrollbar class="app-dialog-scroll receipt-scroll" max-height="calc(84dvh - 170px)">
        <div class="receipt-slot-wrap">
          <div class="printer-slot" aria-hidden="true"></div>
          <div class="thermal-paper">
            <div class="thermal-paper-body">
              <div class="paper-header">
                <h3>{{ receipt.title }}</h3>
                <span class="paper-subtitle">门诊收费凭证</span>
              </div>

              <div class="paper-divider is-double"></div>

              <dl class="paper-meta">
                <div>
                  <dt>单据号</dt>
                  <dd>{{ receipt.no }}</dd>
                </div>
                <div>
                  <dt>收费时间</dt>
                  <dd>{{ receipt.time }}</dd>
                </div>
                <div>
                  <dt>患者姓名</dt>
                  <dd>{{ receipt.patient }}</dd>
                </div>
                <div v-if="receipt.payMethod">
                  <dt>支付方式</dt>
                  <dd>{{ receipt.payMethod }}</dd>
                </div>
              </dl>

              <div class="paper-divider"></div>

              <div class="paper-items-head">
                <span>收费项目</span>
                <span>金额(元)</span>
              </div>
              <div class="paper-items">
                <div v-for="(item, index) in receipt.items" :key="index" class="receipt-line">
                  <span class="line-name">{{ item.name }}</span>
                  <span class="line-dots" aria-hidden="true"></span>
                  <span class="line-amount">¥{{ item.amount }}</span>
                </div>
              </div>

              <div class="paper-divider"></div>

              <div class="paper-summary">
                <div v-if="Number(receipt.discountAmount) > 0" class="summary-row">
                  <span>原价合计</span>
                  <span>¥{{ receipt.originalTotal }}</span>
                </div>
                <div v-if="Number(receipt.discountAmount) > 0" class="summary-row">
                  <span>优惠减免</span>
                  <span>-¥{{ receipt.discountAmount }}</span>
                </div>
                <div class="receipt-total">
                  <span>实收合计</span>
                  <b>¥{{ receipt.total }}</b>
                </div>
                <div v-if="Number(receipt.changeAmount) > 0" class="summary-row">
                  <span>找零</span>
                  <span>¥{{ receipt.changeAmount }}</span>
                </div>
              </div>

              <div class="paper-barcode" aria-hidden="true">
                <div class="barcode-bars"></div>
                <span class="barcode-code">{{ receipt.no }}</span>
              </div>

              <p v-if="receipt.footer" class="receipt-footer">{{ receipt.footer }}</p>
            </div>
            <div class="paper-zigzag" aria-hidden="true"></div>
          </div>
        </div>
      </ElScrollbar>

      <div class="receipt-stage-footer">
        <ElButton @click="receiptVisible = false">关闭</ElButton>
        <ElButton type="primary" :icon="Printer" @click="printReceipt">打印小票</ElButton>
      </div>
    </div>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch, reactive } from 'vue'
  import { CircleCheckFilled, Printer } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetFeeDetail, fetchCharge } from '@/api/finance'
  import { fetchClinicSettings, type FeeSettings } from '@/api/clinic-settings'

  interface Props {
    visible: boolean
    patientId: number | null
    unpaidFeeIds: number[]
    totalAmount: number
  }

  const props = defineProps<Props>()
  const emit = defineEmits<{
    (e: 'update:visible', val: boolean): void
    (e: 'submit'): void
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (val) => emit('update:visible', val)
  })

  const payMode = ref<'single' | 'multi'>('single')
  const discountType = ref('none')
  const discountValue = ref('0')
  const discountPercent = ref('0')
  const submitting = ref(false)
  const policyLoading = ref(false)
  const manualAmount = ref<number>()
  const feePolicy = ref<FeeSettings>({
    doctor_price_edit: false,
    cashier_item_price_edit: false,
    cashier_total_edit: false,
    fee_rounding: 'none',
    unpaid_auto_close: false,
    unpaid_close_hours: 24,
    arrears_enabled: false,
    refund_return_drugs: false
  })
  const roundAmount = (amount: number) => {
    const mode = feePolicy.value.fee_rounding,
      cents = Math.round(amount * 100)
    if (mode === 'none') return cents / 100
    const unit = mode.endsWith('yuan') ? 100 : 10
    const value = cents / unit
    return (
      ((mode.startsWith('ceil')
        ? Math.ceil(value)
        : mode.startsWith('floor')
          ? Math.floor(value)
          : Math.round(value)) *
        unit) /
      100
    )
  }
  const receiptVisible = ref(false)
  const receipt = ref({
    no: '',
    title: '',
    patient: '',
    time: '',
    payMethod: '',
    footer: '',
    paper: '80mm',
    originalTotal: '0.00',
    discountAmount: '0.00',
    changeAmount: '0.00',
    total: '0.00',
    items: [] as Array<{ name: string; amount: string }>
  })

  // 单种支付
  const selectedMethod = ref('aggregate')
  const singlePayAmount = ref('0')

  // 多种支付
  const multiSelected = ref<string[]>([])
  const multiAmounts = reactive<Record<string, string>>({})

  // 微信支付logo - 绿色对话气泡
  const svgWechat = `<svg viewBox="0 0 32 32" width="28" height="28"><circle cx="16" cy="16" r="16" fill="#07c160"/><path d="M12.5 10c-3.6 0-6.5 2.5-6.5 5.6 0 1.7.9 3.3 2.4 4.3l-.6 1.8 2.1-1.1c.8.2 1.6.4 2.5.4.3 0 .5 0 .8 0-.2-.5-.3-1-.3-1.5 0-3.3 3.1-6 7-6h.5c-.7-2.6-3.7-4.5-7.4-4.5zm-2.3 3.2c-.5 0-1-.4-1-1s.4-1 1-1 1 .4 1 1-.5 1-1 1zm4.6 0c-.5 0-1-.4-1-1s.4-1 1-1 1 .4 1 1-.5 1-1 1z" fill="#fff"/><path d="M26 17.5c0-2.7-2.7-4.8-6-4.8s-6 2.2-6 4.8c0 2.7 2.7 4.8 6 4.8.7 0 1.3-.1 2-.3l1.6.9-.4-1.5c1.7-.9 2.8-2.4 2.8-3.9zm-8.2-.8c-.4 0-.8-.4-.8-.8s.4-.8.8-.8.8.4.8.8-.4.8-.8.8zm4.4 0c-.4 0-.8-.4-.8-.8s.4-.8.8-.8.8.4.8.8-.4.8-.8.8z" fill="#fff"/></svg>`

  // 支付宝logo - 蓝色圆角方块+支字
  const svgAlipay = `<svg viewBox="0 0 32 32" width="28" height="28"><rect width="32" height="32" rx="6" fill="#1677ff"/><text x="16" y="22" text-anchor="middle" font-size="18" font-weight="bold" fill="#fff" font-family="SimHei,Microsoft YaHei,sans-serif">支</text></svg>`

  // 美团logo - 黄色背景+袋鼠
  const svgMeituan = `<svg viewBox="0 0 32 32" width="28" height="28"><rect width="32" height="32" rx="6" fill="#ffc300"/><text x="16" y="21" text-anchor="middle" font-size="13" font-weight="bold" fill="#111" font-family="Arial,sans-serif">美团</text></svg>`

  const payMethods = [
    { key: 'aggregate', label: '聚合支付', icon: '💳' },
    { key: 'cash', label: '现金', icon: '💴' },
    { key: 'insurance', label: '医保', icon: '🏥' },
    { key: 'wechat', label: '微信', svg: svgWechat },
    { key: 'alipay', label: '支付宝', svg: svgAlipay },
    { key: 'meituan', label: '美团', svg: svgMeituan },
    { key: 'douyin', label: '抖音', icon: '🎵' }
  ]

  const getMethodLabel = (key: string) => payMethods.find((m) => m.key === key)?.label || ''

  const isMethodSelected = (key: string) => {
    if (payMode.value === 'single') return selectedMethod.value === key
    return multiSelected.value.includes(key)
  }

  const switchMode = (mode: 'single' | 'multi') => {
    payMode.value = mode
    if (mode === 'single') {
      multiSelected.value = []
      Object.keys(multiAmounts).forEach((k) => delete multiAmounts[k])
    }
  }

  const toggleMethod = (key: string) => {
    if (payMode.value === 'single') {
      selectedMethod.value = key
    } else {
      const idx = multiSelected.value.indexOf(key)
      if (idx >= 0) {
        multiSelected.value.splice(idx, 1)
        delete multiAmounts[key]
      } else {
        multiSelected.value.push(key)
        multiAmounts[key] = ''
      }
    }
  }

  const totalAmountVal = computed(() => props.totalAmount || 0)

  const negotiatedAmount = computed(() => {
    if (feePolicy.value.cashier_total_edit && manualAmount.value !== undefined)
      return Number(manualAmount.value)
    const total = totalAmountVal.value
    if (!feePolicy.value.cashier_total_edit) return total
    if (discountType.value === 'amount') {
      return Math.max(0, total - (parseFloat(discountValue.value) || 0))
    }
    if (discountType.value === 'percent') {
      return total * (1 - (parseFloat(discountPercent.value) || 0) / 100)
    }
    return total
  })

  const actualPay = computed(() => roundAmount(negotiatedAmount.value))
  watch(actualPay, (val) => {
    singlePayAmount.value = val.toFixed(2)
  })
  const onOpen = async () => {
    manualAmount.value = undefined
    payMode.value = 'single'
    selectedMethod.value = 'aggregate'
    singlePayAmount.value = totalAmountVal.value.toFixed(2)
    multiSelected.value = []
    Object.keys(multiAmounts).forEach((k) => delete multiAmounts[k])
    discountType.value = 'none'
    discountValue.value = '0'
    discountPercent.value = '0'
    policyLoading.value = true
    try {
      feePolicy.value = (await fetchClinicSettings()).fee
      singlePayAmount.value = actualPay.value.toFixed(2)
    } catch {
      dialogVisible.value = false
    } finally {
      policyLoading.value = false
    }
  }

  watch(totalAmountVal, (val) => {
    singlePayAmount.value = val.toFixed(2)
  })

  const handleCharge = async (print: boolean) => {
    if (!props.patientId || !props.unpaidFeeIds.length) {
      ElMessage.warning('没有待收费项目')
      return
    }
    submitting.value = true
    try {
      const payments =
        payMode.value === 'single'
          ? [
              {
                method: getMethodLabel(selectedMethod.value),
                amount: Number(singlePayAmount.value)
              }
            ]
          : multiSelected.value.map((key) => ({
              method: getMethodLabel(key),
              amount: Number(multiAmounts[key])
            }))
      if (
        !payments.length ||
        payments.some((payment) => !Number.isFinite(payment.amount) || payment.amount < 0) ||
        !Number.isFinite(negotiatedAmount.value)
      ) {
        ElMessage.warning('请填写有效的支付金额')
        return
      }
      const result = await fetchCharge({
        patient_id: props.patientId,
        fee_item_ids: props.unpaidFeeIds,
        actual_amount: negotiatedAmount.value,
        payments
      })
      if (result.change_amount > 0) ElMessage.info(`找零 ¥${result.change_amount.toFixed(2)}`)
      ElMessage.success('收费成功')
      if (print) {
        try {
          const [settings, details] = await Promise.all([
            fetchClinicSettings(),
            Promise.all(props.unpaidFeeIds.map((id) => fetchGetFeeDetail(id)))
          ])
          const items = result.fee_items.map((fee) => ({
            name: fee.type || '费用',
            amount: Number(fee.settled_amount || 0).toFixed(2)
          }))
          const now = new Date()
          const fallbackNo = `SF${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}${String(now.getSeconds()).padStart(2, '0')}`
          const actualPay = Number(result.settlement.actual_pay || 0)
          const originalVal = Number(props.totalAmount || actualPay)
          const discountVal = Math.max(0, originalVal - actualPay)
          receipt.value = {
            no: (result.settlement as any)?.settlement_no || fallbackNo,
            title: settings.printing.receipt_title || settings.clinic.name,
            patient: (details[0] as any)?.patient?.name || '患者',
            time: now.toLocaleString('zh-CN'),
            payMethod: payments.map((p) => p.method).join(' / '),
            footer: settings.printing.receipt_footer || '',
            paper: settings.printing.receipt_paper,
            originalTotal: originalVal.toFixed(2),
            discountAmount: discountVal.toFixed(2),
            changeAmount: Number(result.change_amount || 0).toFixed(2),
            total: actualPay.toFixed(2),
            items
          }
          receiptVisible.value = true
        } catch {
          ElMessage.warning('收费已完成，小票预览暂时无法加载')
        }
      }
      dialogVisible.value = false
      emit('submit')
    } catch (e: any) {
      ElMessage.error(e?.message || '收费失败')
    } finally {
      submitting.value = false
    }
  }
  const escapeHtml = (value: string) =>
    value.replace(
      /[&<>"']/g,
      (char) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char] || char
    )
  const printReceipt = () => {
    const popup = window.open('', '_blank', 'width=440,height=640')
    if (!popup) return ElMessage.warning('浏览器阻止了打印窗口，请允许弹出窗口后重试')
    const data = receipt.value
    const lines = data.items
      .map(
        (item) =>
          `<div class="line"><span>${escapeHtml(item.name)}</span><span>¥${escapeHtml(item.amount)}</span></div>`
      )
      .join('')
    // Keep the closing script tag split so the Vue parser does not end this component script.
    const closeScript = '</' + 'script>'
    popup.document.write(
      `<!doctype html><html><head><meta charset="utf-8"><title>收费小票</title><style>@page{size:${data.paper} auto;margin:4mm}body{font:13px Arial,"Microsoft YaHei",sans-serif;width:${data.paper};box-sizing:border-box;padding:8px;margin:0;color:#111}h2{text-align:center;font-size:17px}.line,.total{display:flex;justify-content:space-between;gap:12px;padding:6px 0}.total{border-top:1px dashed #777;margin-top:8px;font-weight:bold}footer{text-align:center;border-top:1px dashed #777;margin-top:12px;padding-top:10px}</style></head><body><h2>${escapeHtml(data.title)}</h2><p>收费时间：${escapeHtml(data.time)}</p><p>患者：${escapeHtml(data.patient)}</p>${lines}<div class="total"><span>合计</span><span>¥${escapeHtml(data.total)}</span></div><footer>${escapeHtml(data.footer)}</footer><script>window.onload=()=>window.print()${closeScript}</body></html>`
    )
    popup.document.close()
  }
</script>

<style scoped lang="scss">
  :global(.receipt-paper-dialog.el-dialog) {
    max-width: calc(100vw - 24px);
    padding: 0 !important;
    overflow: hidden;
    background: var(--el-fill-color-light) !important;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 16px !important;
    box-shadow: 0 24px 60px rgb(15 23 42 / 26%) !important;
  }

  :global(.receipt-paper-dialog .el-dialog__header) {
    display: none;
  }

  :global(.receipt-paper-dialog .el-dialog__body) {
    padding: 0 !important;
  }

  .receipt-stage {
    display: flex;
    flex-direction: column;
  }

  .receipt-stage-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px 10px;
  }

  .stage-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .stage-paper-tag {
    padding: 2px 8px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 999px;
  }

  .receipt-scroll {
    padding: 0 18px;
  }

  .receipt-slot-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 6px 0 20px;
  }

  .printer-slot {
    position: relative;
    z-index: 2;
    width: 326px;
    max-width: 100%;
    height: 12px;
    background: linear-gradient(180deg, #1f2937 0%, #374151 55%, #111827 100%);
    border-radius: 999px;
    box-shadow:
      inset 0 2px 4px rgb(0 0 0 / 60%),
      0 2px 6px rgb(15 23 42 / 22%);
  }

  .thermal-paper {
    position: relative;
    z-index: 1;
    width: 304px;
    max-width: calc(100% - 16px);
    margin-top: -5px;
    font-family:
      'JetBrains Mono', SFMono-Regular, Consolas, 'Liberation Mono', 'Microsoft YaHei', monospace;
    color: #1f2937;
    filter: drop-shadow(0 12px 22px rgb(15 23 42 / 18%));
    animation: receipt-print-out 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
  }

  @keyframes receipt-print-out {
    from {
      opacity: 0;
      transform: translateY(-22px);
    }

    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .thermal-paper {
      animation: none;
    }
  }

  .thermal-paper-body {
    padding: 20px 18px 18px;
    font-size: 12px;
    line-height: 1.55;
    background:
      linear-gradient(180deg, rgb(15 23 42 / 10%) 0%, rgb(15 23 42 / 0%) 16px),
      linear-gradient(180deg, #fcfcfa 0%, #f8f7f2 100%);
  }

  .paper-header {
    text-align: center;

    h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
      color: #111827;
      letter-spacing: 0.04em;
    }
  }

  .paper-subtitle {
    display: inline-block;
    margin-top: 3px;
    font-size: 11px;
    color: #6b7280;
    letter-spacing: 0.18em;
  }

  .paper-divider {
    height: 0;
    margin: 11px 0;
    border-top: 1px dashed #cbd5e1;

    &.is-double {
      height: 3px;
      border-top: 1px dashed #94a3b8;
      border-bottom: 1px dashed #94a3b8;
    }
  }

  .paper-meta {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 0;

    > div {
      display: flex;
      gap: 8px;
      align-items: baseline;
      justify-content: space-between;
    }

    dt {
      flex-shrink: 0;
      color: #6b7280;
    }

    dd {
      margin: 0;
      font-variant-numeric: tabular-nums;
      color: #1f2937;
      text-align: right;
    }
  }

  .paper-items-head {
    display: flex;
    justify-content: space-between;
    margin-bottom: 6px;
    font-size: 11px;
    font-weight: 600;
    color: #6b7280;
  }

  .paper-items {
    display: flex;
    flex-direction: column;
    gap: 5px;
  }

  .receipt-line {
    display: flex;
    gap: 6px;
    align-items: baseline;
    font-size: 12px;
    color: #1f2937;
  }

  .line-name {
    flex-shrink: 0;
    max-width: 65%;
  }

  .line-dots {
    flex: 1;
    height: 1px;
    border-bottom: 1px dotted #cbd5e1;
  }

  .line-amount {
    flex-shrink: 0;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
  }

  .paper-summary {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: #4b5563;
  }

  .receipt-total {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    padding-top: 4px;
    font-size: 13px;
    font-weight: 600;
    color: #111827;

    b {
      font-size: 18px;
      font-variant-numeric: tabular-nums;
      letter-spacing: 0.02em;
    }
  }

  .paper-barcode {
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: center;
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px dashed #cbd5e1;
  }

  .barcode-bars {
    width: 210px;
    height: 30px;
    background: repeating-linear-gradient(
      90deg,
      #111827 0 2px,
      transparent 2px 4px,
      #111827 4px 5px,
      transparent 5px 8px,
      #111827 8px 11px,
      transparent 11px 13px,
      #111827 13px 14px,
      transparent 14px 16px,
      #111827 16px 19px,
      transparent 19px 22px
    );
    opacity: 0.85;
  }

  .barcode-code {
    font-size: 10px;
    font-variant-numeric: tabular-nums;
    color: #6b7280;
    letter-spacing: 0.14em;
  }

  .receipt-footer {
    margin: 10px 0 0;
    font-size: 11px;
    color: #6b7280;
    text-align: center;
  }

  .paper-zigzag {
    height: 10px;
    background:
      linear-gradient(-45deg, transparent 7px, #f8f7f2 0) 0 0 / 14px 10px repeat-x,
      linear-gradient(45deg, transparent 7px, #f8f7f2 0) 0 0 / 14px 10px repeat-x;
  }

  .receipt-stage-footer {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    padding: 12px 18px 14px;
    background: var(--el-bg-color);
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .pay-tabs {
    display: flex;
    align-items: center;
    padding-bottom: 10px;
    margin-bottom: 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    .pay-tab {
      padding: 6px 18px;
      margin-right: 8px;
      font-size: 14px;
      color: var(--el-text-color-regular);
      cursor: pointer;
      border: 1px solid var(--el-border-color);
      border-radius: calc(var(--custom-radius) / 2 + 2px);
      transition: all 0.2s;

      &.active {
        font-weight: 500;
        color: var(--el-color-primary);
        background: var(--el-color-primary-light-9);
        border-color: var(--el-color-primary);
      }
    }

    .pay-tab-spacer {
      flex: 1;
    }
  }

  .pay-methods {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 20px;

    .pay-method-card {
      position: relative;
      display: flex;
      gap: 10px;
      align-items: center;
      padding: 12px 14px;
      cursor: pointer;
      border: 2px solid var(--el-border-color-lighter);
      border-radius: calc(var(--custom-radius) / 2 + 2px);
      transition: all 0.15s;

      &:hover {
        border-color: var(--el-color-primary-light-5);
      }

      &.active {
        background: var(--el-color-primary-light-9);
        border-color: var(--el-color-primary);
      }

      .method-icon {
        display: inline-flex;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        font-size: 24px;

        :deep(svg) {
          width: 28px;
          height: 28px;
          border-radius: calc(var(--custom-radius) / 2 + 2px);
        }
      }

      .method-name {
        font-size: 14px;
        font-weight: 500;
      }

      .check-icon {
        position: absolute;
        right: 2px;
        bottom: 2px;
        font-size: 16px;
        color: var(--el-color-primary);
      }
    }
  }

  .pay-inputs {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 14px;

    .input-group {
      display: flex;
      gap: 6px;
      align-items: center;
    }

    .input-label {
      font-size: 14px;
      font-weight: 500;
      white-space: nowrap;
    }
  }

  .pay-summary {
    padding-top: 16px;
    margin-top: 20px;
    font-size: 15px;
    border-top: 1px solid var(--el-border-color-lighter);

    .text-danger {
      font-size: 18px;
      color: var(--el-color-danger);
    }
  }
</style>
