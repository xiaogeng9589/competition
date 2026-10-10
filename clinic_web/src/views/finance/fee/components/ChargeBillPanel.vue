<template>
  <div class="charge-bill-panel">
    <header class="bill-toolbar">
      <strong>门诊收费</strong>
      <span class="toolbar-total">¥{{ money(selectedTotal) }}</span>
      <div class="toolbar-actions">
        <ElButton type="primary" :disabled="!canOperate" @click="settle">收费</ElButton>
        <ElButton :disabled="!patientId || loading" @click="emit('history')">收费历史</ElButton>
        <ElButton :disabled="!canOperate" @click="applyAction(allHeld ? 'resume' : 'hold')">{{
          allHeld ? '恢复' : '挂单'
        }}</ElButton>
        <ElButton
          v-if="detail?.fee_policy.arrears_enabled"
          :disabled="!canOperate"
          @click="applyAction('arrears')"
          >欠费</ElButton
        >
        <ElButton :disabled="!canClose" @click="applyAction('close')">关闭</ElButton>
        <ElButton :disabled="!canOperate" @click="printBill">打印</ElButton>
        <ElButton class="catalog-toggle" :icon="List" @click="emit('catalog')">收费项目</ElButton>
      </div>
    </header>
    <ElScrollbar class="bill-scroll" v-loading="loading || operating">
      <div v-if="failed" class="bill-error"
        ><span>收费明细加载失败</span
        ><ElButton type="primary" plain @click="refresh">重新加载</ElButton></div
      >
      <div v-else-if="detail" class="bill-body">
        <div class="visit-context">
          <div class="patient-info"
            ><ElIcon :class="{ female: detail.patient.gender === 2 }"><UserFilled /></ElIcon
            ><strong>{{ detail.patient.name }}</strong
            ><span>{{ gender(detail.patient.gender) }}</span
            ><span
              >{{ detail.patient.age }}岁<template v-if="detail.patient.age_months">
                {{ detail.patient.age_months }}月</template
              ></span
            ><span>{{ detail.patient.phone || '未留电话' }}</span></div
          >
          <div v-if="detail.current_visit" class="doctor-info"
            ><span
              >{{ detail.current_visit.department_name || '未分科室' }} ·
              {{ detail.current_visit.doctor_name || '未指定医生' }}</span
            ><span>{{ date(detail.current_visit.visit_time) }}</span></div
          >
        </div>
        <ElInput
          :model-value="query"
          class="item-search"
          placeholder="搜索收费项目名称"
          clearable
          aria-label="搜索收费项目"
          @update:model-value="emit('query', $event)"
          ><template #prefix
            ><ElIcon><Plus /></ElIcon></template
        ></ElInput>
        <ElEmpty
          v-if="!detail.fee_groups.length"
          description="暂无待收项目，可从右侧添加收费项目"
          :image-size="70"
        />
        <section
          v-for="group in detail.fee_groups"
          :key="group.fee_id"
          class="charge-group art-card-xs"
          :class="{ unselected: !selectedIds.includes(group.fee_id) }"
        >
          <div class="group-heading">
            <ElCheckbox
              :model-value="selectedIds.includes(group.fee_id)"
              :aria-label="`选择${group.type}收费单${group.fee_id}`"
              title="按收费单选择结算，单内明细一起收费"
              @change="toggle(group.fee_id, Boolean($event))"
              >{{ group.type }}</ElCheckbox
            >
            <span class="group-time">{{ date(group.created_at) }}</span>
            <span class="group-state">{{ group.is_held ? '挂单' : group.status_text }}</span>
            <span class="group-id">#{{ group.fee_id }}</span>
          </div>
          <ElTable :data="lines(group)" class="charge-grid" :show-header="true" size="small">
            <ElTableColumn type="index" width="42" align="center" />
            <ElTableColumn label="收费项目" min-width="190"
              ><template #default="{ row }"
                ><span class="line-name">{{ row.name }}</span
                ><small class="line-spec">{{ row.detail }}</small></template
              ></ElTableColumn
            >
            <ElTableColumn label="单价" width="78" align="right"
              ><template #default="{ row }"
                ><ElButton
                  v-if="detail.fee_policy.cashier_item_price_edit && row.line_id && row.kind"
                  link
                  type="primary"
                  :aria-label="`修改${row.name}单价`"
                  @click="editLine(group, row)"
                  >{{ money(row.unit_price) }}</ElButton
                ><span v-else>{{ money(row.unit_price) }}</span></template
              ></ElTableColumn
            >
            <ElTableColumn label="数量" prop="quantity" width="60" align="right" />
            <ElTableColumn label="单位" prop="unit" width="52" align="center" />
            <ElTableColumn label="金额" width="85" align="right"
              ><template #default="{ row }">{{ money(row.amount) }}</template></ElTableColumn
            >
          </ElTable>
          <div class="group-footer"
            ><span>{{ group.detail_items.length || 1 }} 项</span
            ><span v-if="Number(group.discount)">减免 ¥{{ money(group.discount) }}</span
            ><span class="group-payable">应收 ¥{{ money(group.actual_amount) }}</span></div
          >
        </section>
        <div v-if="detail.fee_groups.length" class="bill-summary art-card-xs">
          <div
            ><span>费用合计</span><strong>¥{{ money(detail.total_amount) }}</strong></div
          >
          <div
            ><span>已选 {{ selectedIds.length }} 张收费单</span
            ><strong class="summary-total">¥{{ money(selectedTotal) }}</strong></div
          >
          <p>按收费单结算，单内项目一并收费；优惠和支付方式在收款时确认。</p>
        </div>
      </div>
      <ElEmpty v-else description="从左侧选择收费单，或点击“＋收费”录入费用" :image-size="85" />
    </ElScrollbar>
    <footer class="bill-bottom"
      ><span>已选 {{ selectedIds.length }} 张收费单</span
      ><span class="bottom-total"
        >应收 <strong>¥{{ money(selectedTotal) }}</strong></span
      ><ElButton type="primary" :disabled="!canOperate" @click="settle">收费</ElButton></footer
    >
  </div>
</template>
<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { List, Plus, UserFilled } from '@element-plus/icons-vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchGetPatientFeeDetail,
    fetchFeeWorkbenchAction,
    fetchUpdateFeeLine,
    fetchAddFee,
    type PatientFeeDetail,
    type FeeGroup,
    type FeeLine,
    type FeeWorkbenchAction
  } from '@/api/finance'
  import type { ClinicServiceItem } from '@/api/clinic-service-items'

  const props = defineProps<{ patientId: number | null; query: string }>()
  const emit = defineEmits<{
    settle: [data: { unpaidFeeIds: number[]; totalAmount: number }]
    refresh: []
    history: []
    catalog: []
    query: [value: string]
    context: [canAdd: boolean]
  }>()
  const detail = ref<PatientFeeDetail | null>(null)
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
  const allHeld = computed(
    () => selectedGroups.value.length > 0 && selectedGroups.value.every((group) => group.is_held)
  )
  const canAdd = computed(() =>
    Boolean(
      detail.value?.current_visit &&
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
      const result = await fetchGetPatientFeeDetail(patientId)
      if (id !== requestId || patientId !== props.patientId) return
      detail.value = result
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
    () => props.patientId,
    () => {
      detail.value = null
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
    if (!detail.value || !canOperate.value) return
    const popup = window.open('', '_blank', 'width=780,height=720')
    if (!popup) return ElMessage.warning('请允许弹出窗口后重试打印')
    const rows = selectedGroups.value
      .flatMap((group) => lines(group))
      .map(
        (row) =>
          `<tr><td>${escape(row.name)}</td><td>${escape(row.quantity)} ${escape(row.unit)}</td><td>${escape(money(row.amount))}</td></tr>`
      )
      .join('')
    popup.document.write(
      `<!doctype html><html><head><meta charset="utf-8"><title>待收费用清单</title><style>body{font:14px Arial,sans-serif;padding:24px}table{width:100%;border-collapse:collapse}th,td{text-align:left;border-bottom:1px solid #ddd;padding:10px}h2{text-align:center}</style></head><body><h2>待收费用清单</h2><p>患者：${escape(detail.value.patient.name)} ${escape(new Date().toLocaleString('zh-CN'))}</p><table><thead><tr><th>收费项目</th><th>数量</th><th>金额</th></tr></thead><tbody>${rows}</tbody></table><p>应收合计：¥${escape(money(selectedTotal.value))}</p></body></html>`
    )
    popup.document.close()
    popup.focus()
    popup.print()
  }
  defineExpose({ refresh, addService, adding })
</script>
<style scoped lang="scss">
  .charge-bill-panel {
    height: 100%;
    min-height: 0;
    display: flex;
    flex-direction: column;
    background: var(--el-bg-color);
  }
  .bill-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 60px;
    padding: 10px 20px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    flex-wrap: wrap;
  }
  .bill-toolbar > strong {
    font-size: 16px;
    white-space: nowrap;
    margin-right: auto;
  }
  .toolbar-total {
    font-size: 20px;
    font-weight: 600;
    color: var(--el-color-warning);
  }
  .toolbar-actions {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
  }
  .toolbar-actions .el-button {
    margin: 0;
    padding: 0 12px;
  }
  .catalog-toggle {
    display: none;
  }
  .bill-scroll {
    flex: 1;
    min-height: 0;
    background: var(--el-fill-color-lighter);
  }
  .bill-body {
    max-width: 1100px;
    padding: 18px 28px 24px;
    margin: 0 auto;
  }
  .visit-context {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 15px;
    justify-content: space-between;
    font-size: 12px;
  }
  .patient-info,
  .doctor-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 10px 12px;
    border: 1px solid var(--art-card-border);
    border-radius: 7px;
    background: var(--el-bg-color);
  }
  .patient-info strong {
    font-weight: 500;
  }
  .patient-info .el-icon {
    color: var(--el-color-primary);
  }
  .patient-info .el-icon.female {
    color: var(--el-color-danger);
  }
  .doctor-info {
    gap: 12px;
    color: var(--el-text-color-regular);
  }
  .item-search {
    margin-bottom: 12px;
    height: 40px;
  }
  .charge-group {
    margin-bottom: 14px;
    overflow: hidden;
  }
  .charge-group.unselected {
    opacity: 0.6;
  }
  .group-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 4px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    min-height: 40px;
  }
  .group-heading :deep(.el-checkbox__label) {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .group-time,
  .group-id {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }
  .group-state {
    margin-left: auto;
    font-size: 12px;
    color: var(--el-color-primary);
  }
  .charge-grid {
    --el-table-border-color: var(--el-border-color-lighter);
    --el-table-header-bg-color: var(--el-bg-color);
    --el-table-row-hover-bg-color: var(--el-color-primary-light-9);
  }
  .charge-grid :deep(th.el-table__cell) {
    font-weight: 400;
    height: 34px;
  }
  .charge-grid :deep(td.el-table__cell) {
    height: 42px;
    border-bottom-style: dashed;
  }
  .charge-grid :deep(td.el-table__cell:not(:last-child):nth-child(n + 3)) {
    border-right: 1px dashed var(--el-border-color-lighter);
  }
  .charge-grid :deep(.el-table__inner-wrapper::before) {
    display: none;
  }
  .line-name {
    font-size: 13px;
  }
  .line-spec {
    margin-left: 8px;
    color: var(--el-text-color-secondary);
  }
  .group-footer {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 10px 12px;
    font-size: 12px;
  }
  .group-payable {
    margin-left: auto;
    color: var(--el-text-color-primary);
  }
  .bill-summary {
    padding: 4px 12px;
  }
  .bill-summary > div {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
    font-size: 13px;
  }
  .summary-total {
    color: var(--el-color-warning);
  }
  .bill-summary p {
    margin: 12px 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }
  .bill-bottom {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    gap: 16px;
    border-top: 1px solid var(--el-border-color-lighter);
    font-size: 12px;
  }
  .bottom-total {
    margin-left: auto;
  }
  .bottom-total strong {
    font-size: 19px;
    color: var(--el-color-warning);
  }
  .bill-error {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
    padding: 80px 12px;
    color: var(--el-text-color-secondary);
  }
  @container charge-workbench (max-width: 1150px) {
    .catalog-toggle {
      display: inline-flex;
    }
    .bill-body {
      padding: 16px;
    }
  }
  @container charge-workbench (max-width: 760px) {
    .bill-toolbar {
      padding: 10px 12px;
    }
    .bill-body {
      padding: 12px;
    }
    .patient-info {
      flex-wrap: wrap;
      gap: 8px;
    }
    .group-time {
      display: none;
    }
  }
</style>
