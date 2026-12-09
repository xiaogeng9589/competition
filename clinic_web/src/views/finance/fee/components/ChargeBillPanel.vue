<template>
  <main class="bill-main art-card-xs">
    <header class="bill-toolbar"><strong>收费</strong> </header>
    <ElScrollbar class="bill-scroll" v-loading="loading || operating">
      <div v-if="failed || historyUnavailable" class="bill-error"
        ><span>{{ historyUnavailable ? '收费历史加载失败' : '收费明细加载失败' }}</span>
        <ElButton type="primary" plain @click="refresh">重新加载</ElButton>
      </div>
      <div v-else-if="detail" class="bill-body">
        <div v-if="activeHistory?.status === 2" class="paid-stamp">已收费</div>
        <div v-if="activeHistory?.status === 4" class="paid-stamp refunded">已退费</div>
        <div class="visit-context">
          <div class="patient-info">
            <ElIcon :class="{ female: detail.patient.gender === 2 }"><UserFilled /></ElIcon>
            <strong>{{ detail.patient.name }}</strong>
            <span>{{ gender(detail.patient.gender) }}</span>
            <span
              >{{ detail.patient.age }} 岁<template v-if="detail.patient.age_months">
                {{ detail.patient.age_months }} 月</template
              ></span
            >
            <ElTag v-if="detail.current_visit?.department_name" size="small" effect="plain">
              {{ detail.current_visit.department_name }}
            </ElTag>
            <span v-if="detail.current_visit?.diagnosis" class="visit-diagnosis">
              诊断：{{ detail.current_visit.diagnosis }}
            </span>
          </div>
          <div class="contact-info">
            <ElIcon><Phone /></ElIcon><span>{{ detail.patient.phone || '未登记电话' }}</span>
          </div>
        </div>
        <div v-if="!activeHistory" class="item-entry">
          <ElInput
            :model-value="query"
            placeholder="输入项目名回车快速加收（如 血常规、血糖、艾灸）"
            clearable
            aria-label="搜索收费项目"
            @update:model-value="emit('query', $event)"
            @keyup.enter="emit('catalog')"
          />
          <ElButton :icon="List" :disabled="!canAdd" @click="emit('catalog')"
            >加收项目</ElButton
          >
        </div>
        <div v-if="categoryBreakdown.length" class="category-summary-strip">
          <span
            v-for="cat in categoryBreakdown"
            :key="cat.type"
            class="category-pill"
          >
            <span>{{ cat.type }}</span>
            <strong>¥{{ money(cat.amount) }}</strong>
          </span>
        </div>
        <ElEmpty
          v-if="!displayGroups.length"
          description="该患者暂无待收费项目，可点击「加收项目」录入"
          :image-size="70"
        />
        <section v-if="displayGroups.length" class="charge-group art-card-xs">
          <div class="group-heading">
            <strong>{{ activeHistory ? `${activeHistory.type}凭证` : '待收费用明细' }}</strong>
            <span
              v-if="!activeHistory || activeHistory.visit_id === detail.current_visit?.id"
              class="group-doctor"
              >接诊：{{ detail.current_visit?.doctor_name || '未指定医生' }}</span
            >
            <span class="group-time"
              >开单：{{ date(displayGroups.at(-1)?.created_at || '') }}</span
            >
            <span
              class="group-state"
              :class="{
                returned: activeHistory?.status === 4,
                arrears: !activeHistory && hasArrearsSelected
              }"
            >{{
              activeHistory?.status_text ||
              (hasArrearsSelected ? '欠费待补' : allHeld ? '已挂单' : '待收款')
            }}</span>
          </div>
          <ElTable
            :data="tableRows"
            class="charge-grid"
            border
            size="small"
            :row-class-name="rowClass"
          >
            <ElTableColumn width="36" align="center"
              ><template #default="{ row }">
                <ElCheckbox
                  :model-value="Boolean(activeHistory) || selectedIds.includes(row.group.fee_id)"
                  :disabled="Boolean(activeHistory)"
                  :aria-label="`选择${row.group.type}收费单${row.group.fee_id}`"
                  title="勾选一项将同时选择该收费单内的项目"
                  @change="toggle(row.group.fee_id, Boolean($event))"
                /> </template
            ></ElTableColumn>
            <ElTableColumn type="index" width="38" align="center" />
            <ElTableColumn label="类别" width="76" align="center">
              <template #default="{ row }">
                <ElTag size="small" effect="light" :type="categoryTagType(row.category || row.group.type)">
                  {{ row.category || row.group.type }}
                </ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn label="收费项目" min-width="200"
              ><template #default="{ row }">
                <span class="line-name">{{ row.name }}</span
                ><small v-if="row.detail" class="line-spec">{{ row.detail }}</small>
                <ElTag v-if="row.group.status === 4" type="danger" size="small" effect="plain"
                  >已退费</ElTag
                >
              </template></ElTableColumn
            >
            <ElTableColumn label="单价" width="76" align="right"
              ><template #default="{ row }">
                <ElButton
                  v-if="
                    !activeHistory &&
                    detail.fee_policy.cashier_item_price_edit &&
                    row.line_id &&
                    row.kind
                  "
                  link
                  type="primary"
                  :aria-label="`修改${row.name}单价`"
                  @click="editLine(row.group, row)"
                  >{{ money(row.unit_price) }}</ElButton
                >
                <span v-else>{{ money(row.unit_price) }}</span>
              </template></ElTableColumn
            >
            <ElTableColumn label="数量" width="76" align="right">
              <template #default="{ row }">{{ row.quantity }} {{ row.unit }}</template>
            </ElTableColumn>
            <ElTableColumn label="金额" width="82" align="right"
              ><template #default="{ row }">
                <strong>¥{{ money(row.amount) }}</strong>
              </template></ElTableColumn
            >
            <ElTableColumn label="用法 / 说明" min-width="140" show-overflow-tooltip
              ><template #default="{ row }">
                <span class="line-remark">{{ row.remark || row.detail || '—' }}</span>
              </template></ElTableColumn
            >
          </ElTable>
          <div v-if="summaryDiscount" class="group-footer"
            >费用减免 -¥{{ money(summaryDiscount) }}</div
          >
        </section>
      </div>
      <ElEmpty v-else description="从左侧选择患者收费单，或点击「＋收费」快速开单" :image-size="85" />
    </ElScrollbar>
    <div class="bill-total"
      ><span>{{ activeHistory ? '本单实收' : `已选 ${selectedGroups.length} 项 · 应收合计` }}：</span
      ><strong>¥{{ money(displayedTotal) }}</strong></div
    >
    <footer class="bill-bottom">
      <span class="save-status"
        ><ElIcon><Refresh /></ElIcon>{{ savedAt ? `${savedAt} 同步` : '暂无收费单' }}</span
      >
      <div class="bottom-actions">
        <template v-if="!activeHistory">
          <ElButton
            link
            :disabled="!canOperate"
            @click="applyAction(allHeld ? 'resume' : 'hold')"
            >{{ allHeld ? '恢复收款' : '暂挂单' }}</ElButton
          >
          <ElButton
            v-if="detail?.fee_policy.arrears_enabled"
            link
            :disabled="!canOperate"
            @click="applyAction('arrears')"
            >记欠费</ElButton
          >
          <ElButton link :disabled="!canClose" @click="applyAction('close')">作废关闭</ElButton>
          <ElButton link type="primary" :disabled="!canPrint" @click="printBill">打印清单</ElButton>
          <ElButton type="primary" :disabled="!canOperate" @click="settle">
            去收费 ¥{{ money(displayedTotal) }}
          </ElButton>
        </template>
        <template v-else>
          <ElButton link type="danger" :disabled="!canRefund" @click="refund">办理退费</ElButton>
          <ElButton type="primary" plain :disabled="!canPrint" @click="printBill">打印凭证</ElButton>
        </template>
      </div>
    </footer>
  </main>
  <FeeDetailSidebar
    v-model:active-tab="sidebarTab"
    class="fee-details art-card-xs"
    :detail="detail"
    :groups="summaryGroups"
    :history="history"
    :active-history="activeHistory"
    :history-failed="historyFailed"
    @select="selectHistory"
    @unpaid="showUnpaid"
    @retry="refresh"
  />
</template>
<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { List, Phone, UserFilled, Refresh } from '@element-plus/icons-vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchGetPatientFeeDetail,
    fetchGetPatientFeeHistory,
    fetchRefundFee,
    fetchFeeWorkbenchAction,
    fetchUpdateFeeLine,
    fetchAddFee,
    type PatientFeeDetail,
    type FeeGroup,
    type FeeHistoryItem,
    type FeeLine,
    type FeeWorkbenchAction
  } from '@/api/finance'
  import FeeDetailSidebar from './FeeDetailSidebar.vue'
  import type { ClinicServiceItem } from '@/api/clinic-service-items'

  const props = defineProps<{ patientId: number | null; query: string; historyMode: boolean }>()
  const emit = defineEmits<{
    settle: [data: { unpaidFeeIds: number[]; totalAmount: number }]
    refresh: []
    catalog: []
    query: [value: string]
    context: [canAdd: boolean]
  }>()
  const detail = ref<PatientFeeDetail | null>(null)
  const sidebarTab = ref('detail')
  const history = ref<FeeHistoryItem[]>([])
  const historyFailed = ref(false)
  const historyUnavailable = computed(() => props.historyMode && historyFailed.value)
  const historicalFeeId = ref<number | null>(null)
  const savedAt = ref('')
  const activeHistory = computed(
    () => history.value.find((item) => item.id === historicalFeeId.value) || null
  )
  const historyGroup = (item: FeeHistoryItem): FeeGroup => ({
    ...item,
    fee_id: item.id,
    is_held: false
  })
  const displayGroups = computed(() =>
    activeHistory.value ? [historyGroup(activeHistory.value)] : detail.value?.fee_groups || []
  )
  const summaryGroups = computed(() =>
    activeHistory.value ? displayGroups.value : selectedGroups.value
  )
  const displayedTotal = computed(() =>
    activeHistory.value ? Number(activeHistory.value.actual_amount) : selectedTotal.value
  )
  const canRefund = computed(() =>
    Boolean(
      detail.value &&
        !failed.value &&
        activeHistory.value?.status === 2 &&
        !operating.value &&
        !loading.value
    )
  )
  const canPrint = computed(() =>
    Boolean(
      detail.value &&
        !historyUnavailable.value &&
        summaryGroups.value.length &&
        !loading.value &&
        !operating.value
    )
  )
  const selectHistory = (id: number) => {
    historicalFeeId.value = id
  }
  const showUnpaid = () => {
    historicalFeeId.value = null
  }
  const selectedIds = ref<number[]>([])
  const loading = ref(false)
  const failed = ref(false)
  const operating = ref(false)
  const adding = ref(false)
  let requestId = 0
  const money = (value: number | string) => Number(value || 0).toFixed(2)
  const date = (value: string) => value?.replace('T', ' ').slice(0, 16) || ''
  const gender = (value: number) => (value === 1 ? '男' : value === 2 ? '女' : '性别未登记')
  const selectedGroups = computed(
    () => detail.value?.fee_groups.filter((group) => selectedIds.value.includes(group.fee_id)) || []
  )
  const selectedTotal = computed(
    () =>
      selectedGroups.value.reduce(
        (total, group) => total + Math.round(Number(group.actual_amount) * 100),
        0
      ) / 100
  )
  const canOperate = computed(() =>
    Boolean(
      props.patientId &&
        !historyUnavailable.value &&
        !activeHistory.value &&
        selectedIds.value.length &&
        !loading.value &&
        !operating.value &&
        !adding.value &&
        !failed.value
    )
  )
  const canClose = computed(
    () => canOperate.value && selectedGroups.value.every((group) => group.status === 1)
  )
  const hasArrearsSelected = computed(
    () => selectedGroups.value.some((group) => group.status === 3)
  )
  const categoryBreakdown = computed(() => {
    const map = new Map<string, number>()
    for (const group of summaryGroups.value) {
      const key = group.type || '其他'
      map.set(key, (map.get(key) || 0) + Math.round(Number(group.actual_amount || 0) * 100))
    }
    return [...map.entries()].map(([type, cents]) => ({ type, amount: cents / 100 }))
  })
  const categoryTagType = (type?: string): 'primary' | 'success' | 'warning' | 'info' => {
    if (type === '药品费') return 'primary'
    if (type === '检查费') return 'warning'
    if (type === '护理费' || type === '治疗费') return 'success'
    return 'info'
  }
  const allHeld = computed(
    () => selectedGroups.value.length > 0 && selectedGroups.value.every((group) => group.is_held)
  )
  const canAdd = computed(() =>
    Boolean(
      detail.value?.current_visit &&
        !historyUnavailable.value &&
        !activeHistory.value &&
        !loading.value &&
        !failed.value &&
        !operating.value &&
        !adding.value
    )
  )
  watch(canAdd, (value) => emit('context', value), { immediate: true })
  const lines = (group: FeeGroup): FeeLine[] =>
    group.detail_items.length
      ? group.detail_items
      : [
          {
            name: group.type,
            quantity: 1,
            unit: '次',
            unit_price: group.amount,
            amount: group.actual_amount
          }
        ]
  type ChargeTableRow = FeeLine & { group: FeeGroup }
  const rowClass = ({ row }: { row: ChargeTableRow }) =>
    !activeHistory.value && !selectedIds.value.includes(row.group.fee_id) ? 'unselected-line' : ''
  const tableRows = computed<ChargeTableRow[]>(() =>
    displayGroups.value.flatMap((group) => lines(group).map((line) => ({ ...line, group })))
  )
  const summaryDiscount = computed(
    () =>
      summaryGroups.value.reduce(
        (sum, group) => sum + Math.round(Number(group.discount) * 100),
        0
      ) / 100
  )
  const toggle = (id: number, checked: boolean) => {
    selectedIds.value = checked
      ? [...new Set([...selectedIds.value, id])]
      : selectedIds.value.filter((value) => value !== id)
  }
  const load = async (preserve = true) => {
    const patientId = props.patientId
    const id = ++requestId
    if (!patientId) {
      detail.value = null
      history.value = []
      historicalFeeId.value = null
      historyFailed.value = false
      savedAt.value = ''
      selectedIds.value = []
      loading.value = false
      failed.value = false
      return
    }
    const previousIds = new Set(
      preserve ? detail.value?.fee_groups.map((group) => group.fee_id) : []
    )
    const previousSelected = new Set(selectedIds.value)
    loading.value = true
    failed.value = false
    try {
      const [result, historyResult] = await Promise.all([
        fetchGetPatientFeeDetail(patientId),
        fetchGetPatientFeeHistory(patientId).catch(() => null)
      ])
      if (id !== requestId || patientId !== props.patientId) return
      detail.value = result
      history.value = historyResult?.list || []
      historyFailed.value = historyResult === null
      savedAt.value = new Date().toLocaleString('zh-CN', { hour12: false })
      if (!preserve && props.historyMode) {
        historicalFeeId.value = history.value[0]?.id ?? null
        sidebarTab.value = 'history'
      } else if (!preserve && !props.historyMode) {
        sidebarTab.value = 'detail'
      }
      if (historicalFeeId.value && !history.value.some((item) => item.id === historicalFeeId.value))
        historicalFeeId.value = null
      selectedIds.value = result.fee_groups
        .filter((group) => !previousIds.has(group.fee_id) || previousSelected.has(group.fee_id))
        .map((group) => group.fee_id)
    } catch {
      if (id === requestId) {
        detail.value = null
        selectedIds.value = []
        failed.value = true
      }
    } finally {
      if (id === requestId) loading.value = false
    }
  }
  const refresh = () => load()
  watch(
    () => [props.patientId, props.historyMode],
    () => {
      detail.value = null
      history.value = []
      historicalFeeId.value = null
      selectedIds.value = []
      load(false)
    },
    { immediate: true }
  )
  const settle = () => {
    if (canOperate.value)
      emit('settle', { unpaidFeeIds: [...selectedIds.value], totalAmount: selectedTotal.value })
  }
  const applyAction = async (action: FeeWorkbenchAction) => {
    if (!canOperate.value || !props.patientId) return
    const patientId = props.patientId
    const feeIds = [...selectedIds.value]
    const labels = { hold: '挂单', resume: '恢复', close: '关闭', arrears: '记为欠费' }
    operating.value = true
    try {
      if (action === 'close' || action === 'arrears')
        await ElMessageBox.confirm(
          action === 'close'
            ? '关闭所选未付款收费单？关联的未发药处方将作废并释放库存预占。'
            : '将所选收费单记为欠费，之后可以继续收款。',
          labels[action],
          { type: 'warning', confirmButtonText: '确认', cancelButtonText: '取消' }
        )
      await fetchFeeWorkbenchAction({ patient_id: patientId, fee_item_ids: feeIds, action })
      ElMessage.success(`收费单已${labels[action]}`)
      if (patientId === props.patientId) await load()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error('更新收费单失败', error)
    } finally {
      operating.value = false
    }
  }
  const editLine = async (group: FeeGroup, row: FeeLine) => {
    if (!row.line_id || !row.kind || operating.value) return
    const patientId = props.patientId
    operating.value = true
    try {
      const { value } = await ElMessageBox.prompt(`修改“${row.name}”的单价`, '单项议价', {
        inputValue: String(row.unit_price),
        inputPattern: /^\d+(\.\d{1,2})?$/,
        inputErrorMessage: '请输入非负金额，最多两位小数'
      })
      await fetchUpdateFeeLine(group.fee_id, {
        kind: row.kind,
        line_id: row.line_id,
        unit_price: Number(value)
      })
      if (patientId === props.patientId) await load()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error('修改单价失败', error)
    } finally {
      operating.value = false
    }
  }
  const addService = async (item: ClinicServiceItem) => {
    if (!canAdd.value || !props.patientId || !detail.value?.current_visit) return
    const patientId = props.patientId
    const visitId = detail.value.current_visit.id
    adding.value = true
    try {
      await fetchAddFee({
        patient_id: patientId,
        visit_id: visitId,
        service_item_id: item.id,
        type: item.type,
        amount: Number(item.price)
      })
      ElMessage.success('收费项目已添加')
      if (patientId === props.patientId) await load()
      emit('refresh')
    } catch (error) {
      console.error('添加收费项目失败', error)
    } finally {
      adding.value = false
    }
  }
  const escape = (value: unknown) =>
    String(value ?? '').replace(
      /[&<>"']/g,
      (char) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char] || char
    )
  const printBill = () => {
    if (!detail.value || !canPrint.value) return
    const popup = window.open('', '_blank', 'width=780,height=720')
    if (!popup) return ElMessage.warning('请允许弹出窗口后重试打印')
    const rows = summaryGroups.value
      .flatMap((group) => lines(group))
      .map(
        (row) =>
          `<tr><td>${escape(row.name)}</td><td>${escape(row.quantity)} ${escape(row.unit)}</td><td>${escape(money(row.amount))}</td></tr>`
      )
      .join('')
    popup.document.write(
      `<!doctype html><html><head><meta charset="utf-8"><title>收费项目清单</title><style>body{font:14px Arial,sans-serif;padding:24px}table{width:100%;border-collapse:collapse}th,td{text-align:left;border-bottom:1px solid #ddd;padding:10px}h2{text-align:center}</style></head><body><h2>收费项目清单</h2><p>患者：${escape(detail.value.patient.name)} ${escape(new Date().toLocaleString('zh-CN'))}</p><table><thead><tr><th>收费项目</th><th>数量</th><th>金额</th></tr></thead><tbody>${rows}</tbody></table><p>应收合计：¥${escape(money(displayedTotal.value))}</p></body></html>`
    )
    popup.document.close()
    popup.focus()
    popup.print()
  }
  const refund = async () => {
    const item = activeHistory.value
    if (!item || !canRefund.value) return
    operating.value = true
    try {
      await ElMessageBox.confirm(
        `确认退费 ¥${money(item.actual_amount)}？退药按诊所收费设置执行。`,
        '退费确认',
        {
          type: 'warning',
          confirmButtonText: '确认退费',
          cancelButtonText: '取消'
        }
      )
      await fetchRefundFee(item.id)
      ElMessage.success('退费完成')
      if (item.id === historicalFeeId.value) await load()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error('退费失败', error)
    } finally {
      operating.value = false
    }
  }
  defineExpose({ refresh, addService, adding, operating })
</script>
<style scoped lang="scss">
  .bill-main {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  .bill-toolbar {
    position: relative;
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: space-between;
    height: 48px;
    padding: 0 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .bill-toolbar > strong {
    font-size: 16px;
    font-weight: 600;
  }

  .bill-scroll {
    flex: 1;
    min-height: 0;
  }

  .bill-body {
    position: relative;
    max-width: 1100px;
    padding: 20px;
    margin: 0 auto;
  }

  .visit-context {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    margin-bottom: 18px;
    font-size: 12px;
  }

  .patient-info,
  .contact-info {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    align-items: center;
    min-height: 40px;
    padding: 10px 12px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 7px;
  }

  .patient-info {
    min-width: 270px;
  }

  .patient-info strong {
    font-weight: 500;
  }

  .patient-info .el-icon {
    color: var(--el-color-primary-light-3);
  }

  .patient-info .el-icon.female {
    color: var(--el-color-danger);
  }

  .contact-info {
    min-width: 240px;
    color: var(--el-text-color-secondary);
  }

  .paid-stamp {
    position: absolute;
    top: 12px;
    right: 42px;
    z-index: 1;
    padding: 10px 14px;
    font-size: 18px;
    color: var(--el-color-success-light-3);
    letter-spacing: 3px;
    pointer-events: none;
    background: var(--el-bg-color);
    border: 2px solid var(--el-color-success-light-3);
    border-radius: 50%;
    transform: rotate(-25deg);
  }

  .paid-stamp.refunded {
    color: var(--el-color-danger-light-3);
    border-color: var(--el-color-danger-light-3);
  }

  .item-entry {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-bottom: 16px;
  }

  .item-entry .el-input {
    min-width: 0;
  }

  .charge-group {
    margin-bottom: 16px;
    overflow: hidden;
  }

  .charge-grid :deep(.unselected-line) {
    opacity: 0.6;
  }

  .group-heading {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    min-height: 43px;
    padding: 8px 12px;
    background: var(--el-bg-color);
  }

  .group-heading > strong {
    font-size: 13px;
  }

  .group-heading :deep(.el-checkbox__label) {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .group-time,
  .group-doctor {
    font-size: 11px;
    color: var(--el-color-primary);
  }

  .group-state {
    margin-left: auto;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .group-state.returned {
    color: var(--el-color-danger);
  }

  .charge-grid {
    border-left: 0;

    --el-table-border-color: var(--el-border-color-lighter);
    --el-table-row-hover-bg-color: var(--el-color-primary-light-9);
  }

  .charge-grid :deep(th.el-table__cell) {
    height: 34px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .charge-grid :deep(td.el-table__cell) {
    height: 36px;
  }

  .charge-grid :deep(.el-checkbox) {
    height: 20px;
    margin: 0;
    vertical-align: middle;
  }

  .charge-grid :deep(.el-table__cell:first-child .cell) {
    padding: 0 4px;
    overflow: visible;
  }

  .charge-grid :deep(.el-table__inner-wrapper::before),
  .charge-grid :deep(.el-table__border-left-patch),
  .charge-grid :deep(.el-table__inner-wrapper::after) {
    display: none;
  }

  .charge-grid :deep(.el-table__body tr:last-child td) {
    border-bottom: 0;
  }

  .charge-grid::after {
    display: none;
  }

  .charge-grid :deep(.el-table__cell:last-child) {
    border-right: 0;
  }

  .charge-grid :deep(.el-input__wrapper),
  .charge-grid :deep(.el-select__wrapper) {
    background: transparent;
    border: 0 !important;
    border-radius: 0 !important;
    outline: none !important;
    box-shadow: none !important;
  }

  .charge-grid :deep(.el-input__wrapper:hover),
  .charge-grid :deep(.el-input__wrapper.is-focus),
  .charge-grid :deep(.el-select__wrapper:hover),
  .charge-grid :deep(.el-select__wrapper.is-focused) {
    background: var(--el-color-primary-light-9);
  }

  .line-name {
    font-size: 12px;
    font-weight: 500;
  }

  .line-spec {
    margin-left: 8px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .line-remark {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .visit-diagnosis {
    max-width: 240px;
    overflow: hidden;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .category-summary-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
  }

  .category-pill {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 4px 10px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }

  .category-pill strong {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  .group-state.arrears {
    color: var(--el-color-danger);
  }

  .charge-grid .el-tag {
    margin-left: 0;
  }

  .group-footer {
    padding: 8px 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .bill-total {
    display: flex;
    gap: 8px;
    align-items: baseline;
    justify-content: flex-end;
    padding: 8px 18px;
    font-size: 12px;
    background: var(--el-color-warning-light-9);
  }

  .bill-total strong {
    font-size: 20px;
    font-weight: 500;
    color: var(--el-color-warning);
  }

  .bill-bottom {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    min-height: 48px;
    padding: 10px 16px;
    font-size: 11px;
  }

  .save-status {
    display: flex;
    gap: 6px;
    align-items: center;
    color: var(--el-text-color-secondary);
  }

  .bottom-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: center;
    margin-left: auto;
  }

  .bottom-actions .el-button {
    margin: 0;
    font-size: 12px;
  }

  .bill-error {
    display: flex;
    flex-direction: column;
    gap: 14px;
    align-items: center;
    padding: 80px 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 1250px) {
    .visit-context {
      gap: 8px;
    }

    .patient-info {
      gap: 12px;
      min-width: 220px;
    }

    .contact-info {
      min-width: 180px;
    }
  }

  @media (width <= 720px) {
    .bill-body {
      padding: 12px;
    }

    .group-time {
      display: none;
    }

    .save-status {
      display: none;
    }

    .bottom-actions {
      gap: 12px;
    }

    .contact-info {
      min-width: 0;
    }
  }
</style>
