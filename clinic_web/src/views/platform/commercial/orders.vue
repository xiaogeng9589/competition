<template>
  <div class="platform-page orders-page">
    <!-- 财务 KPI 条 -->
    <ElRow :gutter="16">
      <ElCol v-for="stat in stats" :key="stat.label" :xs="12" :lg="6">
        <div class="stat-card art-card-sm">
          <span class="stat-label">{{ stat.label }}</span>
          <strong class="stat-value" :class="stat.tone">{{ stat.value }}</strong>
          <span class="stat-sub">{{ stat.sub }}</span>
        </div>
      </ElCol>
    </ElRow>

    <!-- 主内容卡片 -->
    <div class="art-card panel-card">
      <div class="panel-toolbar">
        <div class="segmented-tabs">
          <button
            type="button"
            class="seg-btn"
            :class="{ 'is-active': activeTab === 'orders' }"
            @click="switchTab('orders')"
          >
            订阅订单（{{ orders.length }}）
          </button>
          <button
            type="button"
            class="seg-btn"
            :class="{ 'is-active': activeTab === 'invoices' }"
            @click="switchTab('invoices')"
          >
            电子发票（{{ invoices.length }}）
          </button>
          <button
            type="button"
            class="seg-btn"
            :class="{ 'is-active': activeTab === 'refunds' }"
            @click="switchTab('refunds')"
          >
            退款记录（{{ refunds.length }}）
          </button>
        </div>

        <div class="toolbar-filters">
          <ElSelect
            v-if="activeTab === 'orders'"
            v-model="orderStatus"
            clearable
            placeholder="筛选订单状态"
            class="w-150"
            @change="loadOrders"
          >
            <ElOption label="待支付" value="pending" />
            <ElOption label="已支付" value="paid" />
            <ElOption label="已关闭" value="closed" />
            <ElOption label="退款中" value="refunding" />
            <ElOption label="已退款" value="refunded" />
          </ElSelect>
          <ElButton :loading="loading" @click="loadCurrent">刷新</ElButton>
        </div>
      </div>

      <ElAlert
        v-if="loadError"
        title="财务数据加载失败，请点击刷新重试"
        type="error"
        :closable="false"
        show-icon
        class="mb-3"
      />

      <!-- Tab 1: 订阅订单 -->
      <ElTable
        v-if="activeTab === 'orders'"
        v-loading="loading"
        :data="orders"
        empty-text="暂无订阅订单"
      >
        <ElTableColumn label="订单号 / 类型" min-width="200">
          <template #default="{ row }">
            <div class="mono strong">{{ row.order_no }}</div>
            <span class="muted">{{ row.order_type === 'upgrade' ? '版本升级单' : '套餐续费单' }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="诊所主体" min-width="175">
          <template #default="{ row }">{{ row.organization?.name || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn label="订购套餐" min-width="160">
          <template #default="{ row }">{{ row.plan?.name || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn label="实付金额" width="140">
          <template #default="{ row }">
            <div class="money-main">¥{{ money(row.payable_amount_cents) }}</div>
            <div v-if="(row.discount_amount_cents || 0) > 0" class="muted">
              已优惠 ¥{{ money(row.discount_amount_cents || 0) }}
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="授权周期" min-width="195">
          <template #default="{ row }">
            <span class="mono muted">
              {{ shortDate(row.service_starts_at) }} ~ {{ shortDate(row.service_expires_at) }}
            </span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="状态" width="100">
          <template #default="{ row }">
            <ElTag :type="orderStatusTone(row.status)" effect="light">
              {{ orderStatusText(row.status) }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="操作" width="140" fixed="right">
          <template #default="{ row }">
            <ElButton link type="primary" @click="openOrderDetail(row)">详情</ElButton>
            <ElButton
              v-if="canRefund && row.status === 'paid'"
              link
              type="danger"
              @click="openRefundDialog(row)"
            >
              退款
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <!-- Tab 2: 电子发票 -->
      <ElTable
        v-else-if="activeTab === 'invoices'"
        v-loading="loading"
        :data="invoices"
        empty-text="暂无开票记录"
      >
        <ElTableColumn label="关联订单号" min-width="190">
          <template #default="{ row }">
            <span class="mono">{{ row.order?.order_no || '—' }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="诊所 / 开票抬头" min-width="220">
          <template #default="{ row }">
            <div class="strong">{{ row.profile_snapshot?.title || row.organization?.name || '—' }}</div>
            <span v-if="row.profile_snapshot?.tax_no" class="muted mono">
              税号 {{ row.profile_snapshot.tax_no }}
            </span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="开票金额" width="130">
          <template #default="{ row }">
            <span class="money-main">¥{{ money(row.amount_cents) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="发票状态" width="110">
          <template #default="{ row }">
            <ElTag :type="invoiceTone(row.status)" effect="light">
              {{ invoiceText(row.status) }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="票号 / 备注" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            <span v-if="row.provider_invoice_id" class="mono">{{ row.provider_invoice_id }}</span>
            <span v-else-if="row.error_message" class="text-danger">{{ row.error_message }}</span>
            <span v-else class="muted">等待提交开票</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <ElButton
              v-if="canInvoice && ['pending', 'failed'].includes(row.status)"
              type="primary"
              size="small"
              plain
              @click="issueInvoice(row.id)"
            >
              提交开票
            </ElButton>
            <span v-else class="muted">—</span>
          </template>
        </ElTableColumn>
      </ElTable>

      <!-- Tab 3: 退款记录 -->
      <ElTable v-else v-loading="loading" :data="refunds" empty-text="暂无退款记录">
        <ElTableColumn prop="refund_no" label="退款单号" min-width="190" />
        <ElTableColumn label="诊所主体" min-width="180">
          <template #default="{ row }">{{ row.order?.organization?.name || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn label="退款金额" width="135">
          <template #default="{ row }">
            <span class="money-danger">-¥{{ money(row.amount_cents) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="reason" label="退款原因" min-width="240" show-overflow-tooltip />
        <ElTableColumn label="状态" width="105">
          <template #default="{ row }">
            <ElTag :type="row.status === 'success' ? 'success' : row.status === 'failed' ? 'danger' : 'warning'">
              {{ row.status === 'success' ? '退款成功' : row.status === 'failed' ? '退款失败' : '处理中' }}
            </ElTag>
          </template>
        </ElTableColumn>
      </ElTable>
    </div>

    <!-- 订单详情抽屉 -->
    <ElDrawer v-model="detailVisible" title="商业订单详情" size="min(560px, 94vw)">
      <ElDescriptions v-if="selectedOrder" :column="1" border>
        <ElDescriptionsItem label="平台订单号">{{ selectedOrder.order_no }}</ElDescriptionsItem>
        <ElDescriptionsItem label="诊所主体">{{ selectedOrder.organization?.name || '—' }}</ElDescriptionsItem>
        <ElDescriptionsItem label="订购套餐">{{ selectedOrder.plan?.name || '—' }}</ElDescriptionsItem>
        <ElDescriptionsItem label="订单类型">
          {{ selectedOrder.order_type === 'upgrade' ? '版本升级' : '套餐续费' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="实付金额">
          ¥{{ money(selectedOrder.payable_amount_cents) }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="授权生效周期">
          {{ selectedOrder.service_starts_at }} 至 {{ selectedOrder.service_expires_at }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="支付时间">
          {{ selectedOrder.paid_at || '尚未支付' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="渠道交易号">
          {{ selectedOrder.payment?.provider_transaction_id || '—' }}
        </ElDescriptionsItem>
      </ElDescriptions>
    </ElDrawer>

    <!-- 发起退款弹窗 -->
    <ElDialog v-model="refundVisible" title="发起订单退款" width="480px">
      <ElForm label-width="92px">
        <ElFormItem label="关联订单">
          <strong class="mono">{{ refundOrder?.order_no }}</strong>
        </ElFormItem>
        <ElFormItem label="可退上限">
          <span>¥{{ money(refundOrder?.payable_amount_cents || 0) }}</span>
        </ElFormItem>
        <ElFormItem label="退款金额(元)" required>
          <ElInputNumber
            v-model="refundForm.amountYuan"
            :min="0.01"
            :max="(refundOrder?.payable_amount_cents || 100) / 100"
            :precision="2"
            class="w-full"
          />
        </ElFormItem>
        <ElFormItem label="退款原因" required>
          <ElInput
            v-model="refundForm.reason"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="请填写退款原因"
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="refundVisible = false">取消</ElButton>
        <ElButton type="danger" :loading="refundSaving" @click="submitRefund">确认退款</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    fetchPlatformOrders,
    fetchPlatformInvoices,
    fetchPlatformRefunds,
    fetchIssuePlatformInvoice,
    fetchCreatePlatformRefund,
    type CommercialOrder,
    type PlatformInvoice,
    type PlatformRefund
  } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformCommercialOrders' })

  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()

  const canRefund = computed(() => workspace.buttons.includes('PLATFORM_REFUND_MANAGE'))
  const canInvoice = computed(() => workspace.permissions.includes('PLATFORM_INVOICE_MANAGE'))

  const activeTab = ref<'orders' | 'invoices' | 'refunds'>('orders')
  const route = useRoute()
  watch(() => route.query.tab, (value) => {
    activeTab.value = value === 'invoices' ? 'invoices' : 'orders'
  }, { immediate: true })

  const orderStatus = ref('')
  const loading = ref(false)
  const loadError = ref(false)

  const orders = ref<CommercialOrder[]>([])
  const invoices = ref<PlatformInvoice[]>([])
  const refunds = ref<PlatformRefund[]>([])

  const detailVisible = ref(false)
  const selectedOrder = ref<CommercialOrder | null>(null)
  const refundVisible = ref(false)
  const refundSaving = ref(false)
  const refundOrder = ref<CommercialOrder | null>(null)
  const refundForm = reactive({ amountYuan: 0, reason: '' })

  const money = (cents: number) =>
    (cents / 100).toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

  const shortDate = (val?: string | null) => (val ? val.slice(0, 10) : '—')

  const stats = computed(() => {
    const paidOrders = orders.value.filter((o) => o.status === 'paid')
    const paidSum = paidOrders.reduce((acc, o) => acc + o.payable_amount_cents, 0)
    const pendingOrders = orders.value.filter((o) => o.status === 'pending').length
    const pendingInvoices = invoices.value.filter((i) => ['pending', 'failed'].includes(i.status)).length
    const refundSum = refunds.value.reduce((acc, r) => acc + r.amount_cents, 0)
    return [
      {
        label: '累计实收金额',
        value: `¥${money(paidSum)}`,
        sub: `已支付 ${paidOrders.length} 笔订单`,
        tone: 'is-success'
      },
      {
        label: '待支付订单',
        value: `${pendingOrders} 笔`,
        sub: `订单总数 ${orders.value.length} 笔`,
        tone: pendingOrders > 0 ? 'is-warning' : ''
      },
      {
        label: '待处理发票',
        value: `${pendingInvoices} 张`,
        sub: `开票申请共 ${invoices.value.length} 张`,
        tone: pendingInvoices > 0 ? 'is-primary' : ''
      },
      {
        label: '累计退款金额',
        value: `¥${money(refundSum)}`,
        sub: `退款记录 ${refunds.value.length} 笔`,
        tone: ''
      }
    ]
  })

  const orderStatusText = (s: string) =>
    ({ pending: '待支付', paid: '已支付', closed: '已关闭', refunding: '退款中', refunded: '已退款' }[s] || s)

  const orderStatusTone = (s: string) =>
    s === 'paid' ? 'success' : s === 'pending' ? 'warning' : s === 'refunding' || s === 'refunded' ? 'danger' : 'info'

  const invoiceText = (s: string) =>
    ({ pending: '待开票', issuing: '开票中', issued: '已开具', failed: '开票失败', red: '已红冲' }[s] || s)

  const invoiceTone = (s: string) =>
    s === 'issued' ? 'success' : s === 'failed' ? 'danger' : s === 'pending' || s === 'issuing' ? 'warning' : 'info'

  async function loadOrders() {
    const res = await fetchPlatformOrders({ status: orderStatus.value || undefined, size: 100 })
    orders.value = res.list
  }

  async function loadAll() {
    loading.value = true
    loadError.value = false
    const [oRes, iRes, rRes] = await Promise.allSettled([
      fetchPlatformOrders({ status: orderStatus.value || undefined, size: 100 }),
      fetchPlatformInvoices({ size: 100 }),
      fetchPlatformRefunds({ size: 100 })
    ])
    if (oRes.status === 'fulfilled') orders.value = oRes.value.list
    else loadError.value = true
    if (iRes.status === 'fulfilled') invoices.value = iRes.value.list
    if (rRes.status === 'fulfilled') refunds.value = rRes.value.list
    loading.value = false
  }

  function loadCurrent() {
    void loadAll()
  }

  function switchTab(tab: 'orders' | 'invoices' | 'refunds') {
    activeTab.value = tab
  }

  function openOrderDetail(row: CommercialOrder) {
    selectedOrder.value = row
    detailVisible.value = true
  }

  function openRefundDialog(row: CommercialOrder) {
    refundOrder.value = row
    refundForm.amountYuan = row.payable_amount_cents / 100
    refundForm.reason = ''
    refundVisible.value = true
  }

  async function submitRefund() {
    if (!refundOrder.value || refundSaving.value) return
    if (!refundForm.reason.trim()) return void ElMessage.warning('请填写退款原因')
    refundSaving.value = true
    try {
      await fetchCreatePlatformRefund(
        refundOrder.value.id,
        Math.round(refundForm.amountYuan * 100),
        refundForm.reason.trim()
      )
      ElMessage.success('退款申请已提交')
      refundVisible.value = false
      await loadAll()
    } finally {
      refundSaving.value = false
    }
  }

  async function issueInvoice(id: number) {
    try {
      await ElMessageBox.confirm('确认向诺诺电子发票服务提交该笔开票请求？', '提交开票', {
        type: 'info',
        confirmButtonText: '确认提交',
        cancelButtonText: '取消'
      })
      await fetchIssuePlatformInvoice(id)
      ElMessage.success('已提交电子发票开具')
      await loadAll()
      void sidebarBadgeStore.refresh(true)
    } catch {
      // cancelled or error handled by interceptor
    }
  }

  onMounted(loadAll)
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: transparent;
  }

  .page-head {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 16px;
    align-items: center;
    justify-content: space-between;

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
    }

    p {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .stat-card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 16px 18px;
    margin-bottom: 12px;
  }

  .stat-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .stat-value {
    font-size: 22px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);

    &.is-success {
      color: #10b981;
    }

    &.is-warning {
      color: #f59e0b;
    }

    &.is-primary {
      color: var(--el-color-primary);
    }
  }

  .stat-sub {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .panel-card {
    padding: 18px;
  }

  .panel-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
  }

  .segmented-tabs {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .seg-btn {
    padding: 5px 14px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    }
  }

  .toolbar-filters {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .w-150 {
    width: 150px;
  }

  .mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 12px;
  }

  .strong {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .money-main {
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  .money-danger {
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: #ef4444;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .text-danger {
    font-size: 12px;
    color: #ef4444;
  }
</style>
