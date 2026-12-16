<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import PharmacyActionBar from './components/PharmacyActionBar.vue'
  import WorkbenchSkeleton from '@/components/business/WorkbenchSkeleton.vue'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    auditPharmacyPrescription,
    dispensePharmacyPrescription,
    fetchPharmacyPrescriptions,
    fetchPharmacyStaff,
    type PharmacyStaff,
    type PharmacyPrescription
  } from '@/api/pharmacy'

  defineOptions({ name: 'PharmacyWorkbench' })

  const userStore = useUserStore()
  const workspace = useWorkspaceStore()
  const operatorName = computed(
    () => userStore.info.real_name || userStore.info.username || '未记录'
  )

  type QueueTab = 'review' | 'dispense' | 'done' | 'returned'

  const prescriptions = ref<PharmacyPrescription[]>([])
  const activePrescriptionId = ref<number>()
  const queueTab = ref<QueueTab>('review')
  const keyword = ref('')
  const loading = ref(false)
  const loadError = ref(false)
  const operationLoading = ref(false)
  const staff = ref<PharmacyStaff[]>([])
  const staffLoading = ref(false)
  const staffFailed = ref(false)
  const reviewStaffId = ref(0)
  const dispenseStaffId = ref(Number(userStore.info.id || 0))
  const currentOperator = computed<PharmacyStaff>(() => ({
    id: Number(userStore.info.id || 0),
    name: operatorName.value,
    username: userStore.info.username || '',
    role_name: workspace.role?.name
  }))
  const canAudit = computed(() =>
    [...workspace.permissions, ...workspace.buttons].includes('PRESCRIPTION_AUDIT')
  )
  const rejectionReasons = ref<string[]>([])
  const selectedRejectionReason = ref('')
  let loadVersion = 0

  const queueTabs = computed(() => [
    {
      key: 'review' as const,
      label: '待审方',
      count: prescriptions.value.filter((item) => item.status === 1).length
    },
    {
      key: 'dispense' as const,
      label: '待发药',
      count: prescriptions.value.filter((item) => [2, 5, 6].includes(item.status)).length
    },
    {
      key: 'done' as const,
      label: '已完成',
      count: 0
    },
    {
      key: 'returned' as const,
      label: '审方退回',
      count: 0
    }
  ])

  const filteredPrescriptions = computed(() => {
    const term = keyword.value.trim().toLowerCase()
    return prescriptions.value.filter((item) => {
      const matchesStatus =
        queueTab.value === 'review'
          ? item.status === 1
          : queueTab.value === 'dispense'
            ? [2, 5, 6].includes(item.status)
            : queueTab.value === 'done'
              ? item.status === 3
              : item.status === 7
      if (!matchesStatus) return false
      return (
        !term ||
        [item.no, item.patient?.name, item.doctor?.real_name].some((value) =>
          String(value || '')
            .toLowerCase()
            .includes(term)
        )
      )
    })
  })

  const activePrescription = computed(() =>
    prescriptions.value.find((item) => item.id === activePrescriptionId.value)
  )

  watch(filteredPrescriptions, (list) => {
    if (!list.some((item) => item.id === activePrescriptionId.value)) {
      activePrescriptionId.value = list[0]?.id
    }
  })
  watch(activePrescription, (value, previous) => {
    if (value?.id === previous?.id && value?.status === previous?.status) return
    reviewStaffId.value =
      value?.review_staff?.id || (value?.status !== 1 ? value?.reviewer_id || 0 : 0)
    dispenseStaffId.value =
      value?.status === 3
        ? value.dispense_staff?.id || value.dispenser?.id || 0
        : currentOperator.value.id
  })

  onMounted(() => {
    void loadPrescriptions()
    void loadRejectionReasons()
    void loadStaff()
  })

  async function loadStaff() {
    staffLoading.value = true
    staffFailed.value = false
    try {
      staff.value = (await fetchPharmacyStaff()).list
    } catch {
      staffFailed.value = true
    } finally {
      staffLoading.value = false
    }
  }
  async function loadRejectionReasons() {
    try {
      const settings = await fetchClinicSettings()
      rejectionReasons.value = settings.pharmacy.rejection_reasons
    } catch {
      // 预设原因加载失败时仍可手动填写退回原因。
    }
  }

  async function loadPrescriptions() {
    const version = ++loadVersion
    loading.value = true
    loadError.value = false
    try {
      const all: PharmacyPrescription[] = []
      let page = 1
      let total = 0
      do {
        const result = await fetchPharmacyPrescriptions(page, 100)
        const currentPage = result.list || []
        if (currentPage.length === 0) break
        all.push(...currentPage)
        total = Number(result.total || 0)
        page += 1
      } while (all.length < total)
      if (version !== loadVersion) return
      prescriptions.value = all
    } catch {
      if (version === loadVersion) loadError.value = true
    } finally {
      if (version === loadVersion) loading.value = false
    }
  }

  function statusLabel(status: number) {
    return (
      (
        {
          1: '待审方',
          2: '待发药',
          3: '已发药',
          4: '已作废',
          5: '待发药',
          6: '待发药',
          7: '审方退回'
        } as Record<number, string>
      )[status] || '未知状态'
    )
  }

  function statusType(status: number): 'warning' | 'primary' | 'success' | 'danger' {
    if (status === 3) return 'success'
    if (status === 7 || status === 4) return 'danger'
    if (status === 1) return 'warning'
    return 'primary'
  }

  function genderLabel(gender?: number) {
    return gender === 1 ? '男' : gender === 2 ? '女' : '-'
  }

  function dateLabel(value?: string | null) {
    return value ? value.slice(0, 16) : '-'
  }

  function money(value?: string | number) {
    return '¥' + Number(value || 0).toFixed(2)
  }

  function formatNumber(value?: string | number | null) {
    if (value === null || value === undefined || value === '') return ''
    const num = Number(value)
    if (Number.isNaN(num)) return String(value)
    return Number.isInteger(num) ? String(num) : String(Number(num.toFixed(2)))
  }

  function formatUsage(item: {
    dosage?: string | number | null
    unit?: string | null
    frequency?: string | null
    course?: string | number | null
  }) {
    const dose = [formatNumber(item.dosage), item.unit].filter(Boolean).join('')
    const parts = [
      dose ? `每次 ${dose}` : '',
      item.frequency || '',
      item.course ? `${formatNumber(item.course)}天` : ''
    ].filter(Boolean)
    return parts.join(' · ') || '遵医嘱'
  }

  async function approvePrescription() {
    const prescription = activePrescription.value
    if (
      !prescription ||
      prescription.status !== 1 ||
      !reviewStaffId.value ||
      operationLoading.value
    )
      return
    const reviewerId = reviewStaffId.value
    const selected = staff.value.find((s) => s.id === reviewerId)
    if (!selected) return
    try {
      await ElMessageBox.confirm(
        `确认已核对患者、过敏史、药品和用法用量？药事审核人：${selected.name}；实际操作账号：${operatorName.value}（${userStore.info.username}）。`,
        '确认审方',
        { confirmButtonText: '确认通过', cancelButtonText: '取消' }
      )
    } catch {
      return
    }
    if (activePrescriptionId.value !== prescription.id) return
    operationLoading.value = true
    try {
      await auditPharmacyPrescription(prescription.id, true, undefined, reviewerId)
      ElMessage.success('审方通过，库存已预占')
      queueTab.value = 'dispense'
      await loadPrescriptions()
      activePrescriptionId.value = prescription.id
    } catch {
      // 请求层已展示服务端错误，保留当前处方供药师处理。
      await loadPrescriptions()
    } finally {
      operationLoading.value = false
    }
  }

  async function returnToDoctor(preset = '') {
    selectedRejectionReason.value = preset
    const prescription = activePrescription.value
    if (!prescription || prescription.status !== 1 || operationLoading.value) return
    let reason = ''
    try {
      const result = await ElMessageBox.prompt('填写退回原因，医生需重新开方', '退回处方', {
        confirmButtonText: '确认退回',
        cancelButtonText: '取消',
        inputValue: selectedRejectionReason.value,
        inputValidator: (value) => Boolean(value?.trim()) || '请填写退回原因'
      })
      reason = result.value.trim()
    } catch {
      return
    }
    operationLoading.value = true
    try {
      await auditPharmacyPrescription(
        prescription.id,
        false,
        reason,
        reviewStaffId.value || undefined
      )
      selectedRejectionReason.value = ''
      ElMessage.success('处方已退回')
      queueTab.value = 'returned'
      await loadPrescriptions()
      activePrescriptionId.value = prescription.id
    } catch {
      // 请求层已展示服务端错误。
    } finally {
      operationLoading.value = false
    }
  }

  async function dispensePrescription() {
    const prescription = activePrescription.value
    if (
      !prescription ||
      ![2, 5, 6].includes(prescription.status) ||
      !dispenseStaffId.value ||
      operationLoading.value
    )
      return
    const selectedDispenserId = dispenseStaffId.value
    try {
      await ElMessageBox.confirm('确认已核对患者和实发药品？完成后将扣减预占库存。', '确认发药', {
        type: 'warning',
        confirmButtonText: '确认发药',
        cancelButtonText: '取消'
      })
    } catch {
      return
    }
    operationLoading.value = true
    try {
      await dispensePharmacyPrescription(prescription.id, crypto.randomUUID(), selectedDispenserId)
      ElMessage.success('发药完成')
      queueTab.value = 'done'
      await loadPrescriptions()
      activePrescriptionId.value = prescription.id
    } catch {
      // 请求层已展示服务端错误。
    } finally {
      operationLoading.value = false
    }
  }
  function printPrescription() {
    const prescription = activePrescription.value
    if (!prescription) return
    const win = window.open('', '_blank')
    if (!win) return void ElMessage.warning('请允许打开打印窗口')
    const escape = (value: unknown) =>
      String(value ?? '').replace(
        /[&<>"']/g,
        (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!
      )
    win.document.write(
      `<html><head><title>处方单</title><style>body{font:14px sans-serif;padding:24px}table{width:100%;border-collapse:collapse}th,td{padding:10px;border:1px solid #ccc}</style></head><body><h1>处方单</h1><p>${escape(prescription.no)} · ${escape(prescription.patient?.name)} · ${escape(prescription.visit?.diagnosis)}</p><table><tr><th>药品</th><th>规格</th><th>用法用量</th><th>数量</th></tr>${prescription.drug_items.map((i) => `<tr><td>${escape(i.drug?.name)}</td><td>${escape(i.spec)}</td><td>${escape([i.dosage, i.unit, i.frequency].filter(Boolean).join(' '))}</td><td>${escape(i.quantity)}</td></tr>`).join('')}</table><p>药事审核人：${escape(prescription.review_staff?.name || prescription.reviewer_name || (prescription.status === 1 ? '暂未审核' : '未记录'))} · 实际审方账号：${escape(prescription.reviewer_username || '-')}</p><p>发药人：${escape(prescription.dispense_staff?.name || prescription.dispenser?.real_name || prescription.dispenser?.username || '未记录')} · 实际发药账号：${escape(prescription.dispense_operator?.username || '-')}</p></body></html>`
    )
    win.document.close()
    win.focus()
    win.print()
  }
</script>

<template>
  <div class="pharmacy-page art-full-height">
    <div class="workbench-grid">
      <aside class="queue-panel art-card-xs">
        <div class="queue-search">
          <ElInput v-model="keyword" placeholder="搜索患者或处方号" clearable>
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
        </div>
        <div class="queue-tabs app-tab-header">
          <ElScrollbar
            class="queue-tab-items app-scrollbar"
            role="tablist"
            aria-label="处方状态"
            view-style="display: flex"
          >
            <button
              v-for="tab in queueTabs"
              :key="tab.key"
              type="button"
              role="tab"
              :aria-selected="queueTab === tab.key"
              :aria-label="tab.count ? `${tab.label}，${tab.count} 个未处理` : tab.label"
              :class="{ active: queueTab === tab.key }"
              @click="queueTab = tab.key"
            >
              <ElBadge
                v-if="tab.key === 'review' || tab.key === 'dispense'"
                class="pending-badge"
                :value="tab.count"
                :max="Number.MAX_SAFE_INTEGER"
                :hidden="tab.count === 0"
                type="danger"
              >
                <span>{{ tab.label }}</span>
              </ElBadge>
              <span v-else>{{ tab.label }}</span>
            </button>
          </ElScrollbar>
        </div>
        <ElScrollbar
          class="queue-list app-scrollbar"
          view-style="display: block"
        >
          <WorkbenchSkeleton v-if="loading" variant="queue" :rows="6" />
          <template v-else>
            <button
              v-for="prescription in filteredPrescriptions"
              :key="prescription.id"
              type="button"
              class="queue-item"
              :class="{ active: activePrescriptionId === prescription.id }"
              @click="activePrescriptionId = prescription.id"
            >
              <span class="queue-item-head">
                <strong>{{ prescription.patient?.name || '未知患者' }}</strong>
                <small>{{ dateLabel(prescription.created_at) }}</small>
              </span>
              <span class="queue-item-no">{{ prescription.no }}</span>
              <span class="queue-item-foot">
                <span>{{
                  prescription.doctor?.real_name || prescription.doctor?.username || '未知医生'
                }}</span>
                <ElTag
                  class="pharmacy-status-tag"
                  :type="statusType(prescription.status)"
                  size="small"
                  effect="light"
                >
                  {{ statusLabel(prescription.status) }}
                </ElTag>
              </span>
            </button>
            <div v-if="loadError" class="queue-feedback">
              <ElEmpty description="处方加载失败" :image-size="60" />
              <ElButton link type="primary" @click="loadPrescriptions">重试</ElButton>
            </div>
            <ElEmpty
              v-else-if="filteredPrescriptions.length === 0"
              description="当前没有处方"
              :image-size="60"
            />
          </template>
        </ElScrollbar>
      </aside>

      <div v-if="loading && !activePrescription" class="detail-skeleton">
        <WorkbenchSkeleton variant="pharmacy-detail" />
      </div>
      <ElScrollbar
        v-else-if="activePrescription"
        class="prescription-detail app-scrollbar"
        view-style="display: flex"
      >
        <section class="patient-card art-card-xs">
          <div class="section-heading">
            <div>
              <h3>{{ activePrescription.patient?.name || '未知患者' }}</h3>
              <p>
                {{ genderLabel(activePrescription.patient?.gender) }}
                · {{ activePrescription.patient?.age ?? '-' }} 岁 ·
                {{
                  activePrescription.doctor?.real_name ||
                  activePrescription.doctor?.username ||
                  '未知医生'
                }}
              </p>
            </div>
            <ElTag
              class="pharmacy-status-tag"
              :type="statusType(activePrescription.status)"
              effect="plain"
            >
              {{ statusLabel(activePrescription.status) }}
            </ElTag>
          </div>
          <div class="summary-grid">
            <div
              ><span>处方号</span><strong>{{ activePrescription.no }}</strong></div
            >
            <div
              ><span>开具时间</span
              ><strong>{{ dateLabel(activePrescription.created_at) }}</strong></div
            >
            <div
              ><span>诊断</span
              ><strong>{{ activePrescription.visit?.diagnosis || '-' }}</strong></div
            >
            <div
              ><span>处方金额</span><strong>{{ money(activePrescription.amount) }}</strong></div
            >
          </div>
          <ElAlert
            v-if="
              activePrescription.patient?.allergy_history ||
              activePrescription.visit?.allergy_history
            "
            :title="
              '过敏史：' +
              (activePrescription.patient?.allergy_history ||
                activePrescription.visit?.allergy_history)
            "
            type="warning"
            :closable="false"
            show-icon
          />
          <ElAlert
            v-if="activePrescription.inventory_status === 'shortage'"
            :title="activePrescription.inventory_message || '库存不足，暂时无法通过审方'"
            type="error"
            :closable="false"
            show-icon
          />
        </section>

        <section class="medicine-card art-card-xs">
          <div class="medicine-header">
            <div class="medicine-title-group">
              <h3>处方药品</h3>
              <span class="medicine-count-pill">共 {{ (activePrescription.drug_items || []).length }} 种</span>
              <span class="medicine-subtitle">按效期自动分配批次</span>
            </div>
            <div class="medicine-total">
              <span>合计</span>
              <strong>{{ money(activePrescription.amount) }}</strong>
            </div>
          </div>

          <div v-if="(activePrescription.drug_items || []).length" class="medicine-list">
            <div
              v-for="(item, idx) in activePrescription.drug_items || []"
              :key="item.id || `${item.drug_id}-${idx}`"
              class="medicine-row"
            >
              <span class="medicine-index">{{ idx + 1 }}</span>
              <div class="medicine-main">
                <div class="medicine-name-line">
                  <strong class="medicine-name">{{ item.drug?.name || '药品 #' + item.drug_id }}</strong>
                  <span v-if="item.spec || item.drug?.spec" class="medicine-spec">
                    {{ item.spec || item.drug?.spec }}
                  </span>
                </div>
                <div class="medicine-usage">{{ formatUsage(item) }}</div>
              </div>
              <div class="medicine-metrics">
                <span class="medicine-qty">× {{ formatNumber(item.quantity) || '0' }}</span>
                <strong class="medicine-amount">{{ money(item.amount) }}</strong>
              </div>
            </div>
          </div>
          <ElEmpty v-else description="暂无处方药品明细" :image-size="48" />
        </section>

        <section
          v-if="activePrescription.visit?.advice_precautions"
          class="advice-card art-card-xs"
        >
          <h3>用药交代</h3>
          <p>{{ activePrescription.visit.advice_precautions }}</p>
        </section>
      </ElScrollbar>
      <div v-else class="empty-detail art-card-xs">
        <ElEmpty :description="loadError ? '处方加载失败' : '请选择处方'" />
      </div>

      <PharmacyActionBar
        v-if="activePrescription"
        v-model:review-staff-id="reviewStaffId"
        v-model:dispense-staff-id="dispenseStaffId"
        :prescription="activePrescription"
        :staff="staff"
        :staff-loading="staffLoading"
        :staff-failed="staffFailed"
        :loading="operationLoading"
        :can-audit="canAudit"
        :operator="currentOperator"
        :reasons="rejectionReasons"
        @approve="approvePrescription"
        @return="returnToDoctor"
        @dispense="dispensePrescription"
        @retry="loadStaff"
        @close="activePrescriptionId = undefined"
        @print="printPrescription"
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
  .pharmacy-page {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-height: 0;
    color: var(--el-text-color-primary);
    background: transparent;
  }

  .page-header,
  .patient-card,
  .medicine-card,
  .advice-card {
    padding: 16px 18px;
  }

  .page-header,
  .section-heading {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }

  h2,
  h3,
  p {
    margin: 0;
  }

  h2 {
    font-size: 19px;
  }

  h3 {
    font-size: 16px;
  }

  .page-header p,
  .section-heading p {
    margin-top: 5px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .workbench-grid {
    display: grid;
    flex: 1;
    grid-template-rows: minmax(0, 1fr) auto;
    grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr);
    gap: 12px;
    min-height: 0;
  }

  .queue-panel,
  .prescription-detail {
    min-width: 0;
    min-height: 0;
  }

  .queue-panel {
    display: flex;
    flex-direction: column;
    grid-row: 1 / span 2;
    height: 100%;
    overflow: hidden;
  }

  .queue-search {
    padding: 14px;
  }

  .queue-tabs {
    flex-shrink: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .queue-tab-items {
    display: flex;
    min-width: 0;
    overflow: hidden;
  }

  .queue-tabs button {
    flex: 1 0 auto;
    min-width: max-content;
    padding: 18px 12px 10px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-bottom: 2px solid transparent;
    outline: none;
    transition:
      color 0.2s,
      border-color 0.2s;
  }

  .pending-badge :deep(.el-badge__content.is-fixed) {
    right: 0;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    font-size: 10px;
    line-height: 15px;
    transform: translate(50%, -55%);
  }

  .queue-tab-items button {
    white-space: nowrap;
  }

  .queue-tabs button:hover {
    color: var(--el-color-primary);
  }

  .queue-tabs button.active {
    font-weight: 500;
    color: var(--el-color-primary);
    border-bottom-color: var(--el-color-primary);
  }

  .queue-list {
    flex: 1;
    min-height: 0;
    padding: 10px;
    overflow: hidden;
  }

  .queue-item {
    position: relative;
    display: block;
    width: 100%;
    padding: 12px 12px 11px;
    margin-bottom: 6px;
    overflow: hidden;
    font-size: 13px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.2s ease,
      box-shadow 0.2s ease;
  }

  .queue-item:hover:not(.active) {
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
  }

  .queue-item.active {
    color: #fff;
    background: var(--el-color-primary);
    box-shadow:
      inset 0 1px 0 rgb(255 255 255 / 22%),
      0 6px 16px -4px color-mix(in srgb, var(--el-color-primary) 34%, transparent);
  }

  .queue-item.active > * {
    position: relative;
    z-index: 1;
  }

  .queue-item.active::before,
  .queue-item.active::after {
    position: absolute;
    pointer-events: none;
    content: '';
    filter: blur(16px);
    border-radius: 44% 56% 52% 48% / 46% 42% 58% 54%;
  }

  .queue-item.active::before {
    inset: -55% -35%;
    background:
      radial-gradient(
        circle at 28% 35%,
        var(--el-color-primary-light-5) 0%,
        transparent 56%
      ),
      radial-gradient(
        circle at 76% 68%,
        rgb(255 255 255 / 28%) 0%,
        transparent 52%
      );
    animation: pharmacy-water-a 8.3s ease-in-out infinite alternate;
  }

  .queue-item.active::after {
    inset: -60% -40%;
    background:
      radial-gradient(
        circle at 72% 28%,
        var(--el-color-primary-light-3) 0%,
        transparent 58%
      ),
      radial-gradient(
        circle at 24% 74%,
        color-mix(in srgb, var(--el-color-primary-dark-2) 72%, transparent) 0%,
        transparent 56%
      );
    animation: pharmacy-water-b 11.7s ease-in-out infinite alternate-reverse;
  }

  @keyframes pharmacy-water-a {
    0% {
      transform: translate(-12%, -8%) scale(1) rotate(0deg);
    }

    33% {
      transform: translate(10%, -14%) scale(1.12, 0.94) rotate(22deg);
    }

    68% {
      transform: translate(-6%, 12%) scale(0.95, 1.1) rotate(-18deg);
    }

    100% {
      transform: translate(14%, 6%) scale(1.08, 1.02) rotate(32deg);
    }
  }

  @keyframes pharmacy-water-b {
    0% {
      transform: translate(10%, 10%) scale(1.06, 0.96) rotate(0deg);
    }

    38% {
      transform: translate(-14%, 6%) scale(0.94, 1.12) rotate(-26deg);
    }

    72% {
      transform: translate(8%, -12%) scale(1.1, 0.95) rotate(19deg);
    }

    100% {
      transform: translate(-8%, -6%) scale(1, 1.08) rotate(-14deg);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .queue-item.active::before,
    .queue-item.active::after {
      animation: none;
    }
  }

  .queue-item-head,
  .queue-item-foot {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .queue-item-head strong {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    transition: color 0.2s ease;
  }

  .queue-item-head small,
  .queue-item-no,
  .queue-item-foot > span:not(.pharmacy-status-tag) {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    transition: color 0.2s ease;
  }

  .queue-item.active .queue-item-head strong {
    color: #fff;
  }

  .queue-item.active .queue-item-head small,
  .queue-item.active .queue-item-no,
  .queue-item.active .queue-item-foot > span:not(.pharmacy-status-tag) {
    color: rgb(255 255 255 / 86%);
  }

  .queue-item-no {
    display: block;
    margin: 5px 0 7px;
    overflow: hidden;
    font-size: 11.5px;
    letter-spacing: 0.01em;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .queue-feedback {
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .prescription-detail {
    display: flex;
    flex-direction: column;
    gap: 12px;
    overflow: hidden;
  }

  .summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin: 18px 0;
  }

  .summary-grid span,
  .summary-grid strong {
    display: block;
    overflow-wrap: anywhere;
  }

  .summary-grid span {
    margin-bottom: 5px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .summary-grid strong {
    font-size: 13px;
  }

  .medicine-header {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .medicine-title-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .medicine-count-pill {
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    border-radius: 999px;
  }

  .medicine-subtitle {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .medicine-total {
    display: inline-flex;
    gap: 6px;
    align-items: baseline;

    span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }

    strong {
      font-size: 17px;
      font-weight: 600;
      font-variant-numeric: tabular-nums;
      color: var(--el-color-primary);
    }
  }

  .medicine-list {
    display: flex;
    flex-direction: column;
  }

  .medicine-row {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 12px 6px;
    border-bottom: 1px solid var(--el-border-color-extra-light);
    border-radius: 8px;
    transition: background-color 0.16s ease;

    &:last-child {
      border-bottom: 0;
    }

    &:hover {
      background: color-mix(in srgb, var(--el-color-primary) 4%, transparent);
    }
  }

  .medicine-index {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    font-size: 11px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 28%, transparent);
    border-radius: 6px;
  }

  .medicine-main {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
  }

  .medicine-name-line {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: baseline;
  }

  .medicine-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .medicine-spec {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .medicine-usage {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .medicine-metrics {
    display: flex;
    flex-shrink: 0;
    gap: 16px;
    align-items: center;
  }

  .medicine-qty {
    padding: 2px 8px;
    font-size: 12px;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-regular);
    background: color-mix(in srgb, var(--el-fill-color-dark) 45%, transparent);
    border-radius: 6px;
  }

  .medicine-amount {
    min-width: 68px;
    font-size: 14px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
    text-align: right;
  }

  .advice-card p {
    margin-top: 10px;
    font-size: 13px;
    line-height: 1.7;
    white-space: pre-wrap;
  }

  .detail-skeleton {
    grid-row: 1 / span 2;
    min-width: 0;
    min-height: 0;
  }

  .empty-detail {
    display: grid;
    grid-row: 1 / span 2;
    place-items: center;
  }

  @media (width <= 1250px) {
    .workbench-grid {
      grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr);
    }

    .queue-panel {
      grid-row: 1 / span 2;
    }

    .summary-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  @media (width <= 850px) {
    .pharmacy-page {
      height: auto;
    }

    .workbench-grid {
      grid-template-rows: auto;
      grid-template-columns: 1fr;
    }

    .queue-panel,
    .detail-skeleton,
    .empty-detail {
      grid-row: auto;
    }

    .queue-panel {
      height: auto;
      max-height: 350px;
    }

    .prescription-detail {
      overflow: visible;
    }
  }
</style>
