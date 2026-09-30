<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import {
    auditPharmacyPrescription,
    dispensePharmacyPrescription,
    fetchPharmacyPrescriptions,
    type PharmacyPrescription
  } from '@/api/pharmacy'

  defineOptions({ name: 'PharmacyWorkbench' })

  type QueueTab = 'review' | 'dispense' | 'done' | 'returned'

  const prescriptions = ref<PharmacyPrescription[]>([])
  const activePrescriptionId = ref<number>()
  const queueTab = ref<QueueTab>('review')
  const firstVisibleTab = ref(0)
  const keyword = ref('')
  const loading = ref(false)
  const loadError = ref(false)
  const operationLoading = ref(false)
  const reviewConfirmed = ref(false)
  const dispenseConfirmed = ref(false)
  const rejectionReasons = ref<string[]>([])
  const selectedRejectionReason = ref('')
  let loadVersion = 0

  const queueTabs = computed(() => [
    { key: 'review' as const, label: '待审方', count: prescriptions.value.filter((item) => item.status === 1).length },
    { key: 'dispense' as const, label: '待发药', count: prescriptions.value.filter((item) => [2, 5, 6].includes(item.status)).length },
    { key: 'done' as const, label: '已完成', count: prescriptions.value.filter((item) => item.status === 3).length },
    { key: 'returned' as const, label: '审方退回', count: prescriptions.value.filter((item) => item.status === 7).length }
  ])
  const visibleQueueTabs = computed(() => queueTabs.value.slice(firstVisibleTab.value, firstVisibleTab.value + 2))
  const canShowPreviousTabs = computed(() => firstVisibleTab.value > 0)
  const canShowNextTabs = computed(() => firstVisibleTab.value < queueTabs.value.length - 2)

  const filteredPrescriptions = computed(() => {
    const term = keyword.value.trim().toLowerCase()
    return prescriptions.value.filter((item) => {
      const matchesStatus =
        queueTab.value === 'review' ? item.status === 1 :
        queueTab.value === 'dispense' ? [2, 5, 6].includes(item.status) :
        queueTab.value === 'done' ? item.status === 3 : item.status === 7
      if (!matchesStatus) return false
      return !term || [item.no, item.patient?.name, item.doctor?.real_name]
        .some((value) => String(value || '').toLowerCase().includes(term))
    })
  })

  const activePrescription = computed(() =>
    prescriptions.value.find((item) => item.id === activePrescriptionId.value)
  )
  const currentStep = computed(() => {
    const status = activePrescription.value?.status
    if (status === 3) return 3
    if ([2, 5, 6].includes(status || 0)) return 1
    return 0
  })

  watch(filteredPrescriptions, (list) => {
    if (!list.some((item) => item.id === activePrescriptionId.value)) {
      activePrescriptionId.value = list[0]?.id
    }
  })
  watch(activePrescriptionId, () => {
    reviewConfirmed.value = false
    dispenseConfirmed.value = false
  })
  watch(queueTab, (tab) => {
    const index = queueTabs.value.findIndex((item) => item.key === tab)
    if (index < firstVisibleTab.value) firstVisibleTab.value = index
    if (index >= firstVisibleTab.value + 2) firstVisibleTab.value = index - 1
  })

  onMounted(() => {
    void loadPrescriptions()
    void loadRejectionReasons()
  })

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
    return ({
      1: '待审方',
      2: '待发药',
      3: '已发药',
      4: '已作废',
      5: '待发药',
      6: '待发药',
      7: '审方退回'
    } as Record<number, string>)[status] || '未知状态'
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

  async function approvePrescription() {
    const prescription = activePrescription.value
    if (!prescription || prescription.status !== 1 || !reviewConfirmed.value) return
    operationLoading.value = true
    try {
      await auditPharmacyPrescription(prescription.id, true)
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

  async function returnToDoctor() {
    const prescription = activePrescription.value
    if (!prescription || prescription.status !== 1) return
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
      await auditPharmacyPrescription(prescription.id, false, reason)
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
    if (!prescription || ![2, 5, 6].includes(prescription.status) || !dispenseConfirmed.value) return
    try {
      await ElMessageBox.confirm(
        '确认已核对患者和实发药品？完成后将扣减预占库存。',
        '确认发药',
        { type: 'warning', confirmButtonText: '确认发药', cancelButtonText: '取消' }
      )
    } catch {
      return
    }
    operationLoading.value = true
    try {
      await dispensePharmacyPrescription(prescription.id, crypto.randomUUID())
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
</script>

<template>
  <div class="pharmacy-page art-full-height">
    <header class="page-header art-card-xs">
      <div>
        <h2>药房工作台</h2>
        <p>审方、核对发药，流程与处方和库存实时关联</p>
      </div>
      <ElButton :loading="loading" @click="loadPrescriptions">
        <ArtSvgIcon icon="ri:refresh-line" />
        刷新处方
      </ElButton>
    </header>

    <div class="workbench-grid">
      <aside class="queue-panel art-card-xs">
        <div class="queue-search">
          <ElInput v-model="keyword" placeholder="搜索患者或处方号" clearable>
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
        </div>
        <div class="queue-tabs">
          <button
            type="button"
            class="tab-arrow"
            aria-label="查看前面的状态"
            :disabled="!canShowPreviousTabs"
            @click="firstVisibleTab--"
          ><ArtSvgIcon icon="ri:arrow-left-s-line" /></button>
          <div class="queue-tab-items" role="tablist" aria-label="处方状态">
            <button
              v-for="tab in visibleQueueTabs"
              :key="tab.key"
              type="button"
              role="tab"
              :aria-selected="queueTab === tab.key"
              :class="{ active: queueTab === tab.key }"
              @click="queueTab = tab.key"
            >
              {{ tab.label }} <span>{{ tab.count }}</span>
            </button>
          </div>
          <button
            type="button"
            class="tab-arrow"
            aria-label="查看后面的状态"
            :disabled="!canShowNextTabs"
            @click="firstVisibleTab++"
          ><ArtSvgIcon icon="ri:arrow-right-s-line" /></button>
        </div>
        <div v-loading="loading" class="queue-list">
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
              <span>{{ prescription.doctor?.real_name || prescription.doctor?.username || '未知医生' }}</span>
              <ElTag :type="statusType(prescription.status)" size="small" effect="plain">
                {{ statusLabel(prescription.status) }}
              </ElTag>
            </span>
          </button>
          <div v-if="!loading && loadError" class="queue-feedback">
            <ElEmpty description="处方加载失败" :image-size="60" />
            <ElButton link type="primary" @click="loadPrescriptions">重试</ElButton>
          </div>
          <ElEmpty
            v-else-if="!loading && filteredPrescriptions.length === 0"
            description="当前没有处方"
            :image-size="60"
          />
        </div>
      </aside>

      <main v-if="activePrescription" class="prescription-detail">
        <section class="patient-card art-card-xs">
          <div class="section-heading">
            <div>
              <h3>{{ activePrescription.patient?.name || '未知患者' }}</h3>
              <p>
                {{ genderLabel(activePrescription.patient?.gender) }}
                · {{ activePrescription.patient?.age ?? '-' }} 岁
                · {{ activePrescription.doctor?.real_name || activePrescription.doctor?.username || '未知医生' }}
              </p>
            </div>
            <ElTag :type="statusType(activePrescription.status)" effect="plain">
              {{ statusLabel(activePrescription.status) }}
            </ElTag>
          </div>
          <div class="summary-grid">
            <div><span>处方号</span><strong>{{ activePrescription.no }}</strong></div>
            <div><span>开具时间</span><strong>{{ dateLabel(activePrescription.created_at) }}</strong></div>
            <div><span>诊断</span><strong>{{ activePrescription.visit?.diagnosis || '-' }}</strong></div>
            <div><span>处方金额</span><strong>{{ money(activePrescription.amount) }}</strong></div>
          </div>
          <ElAlert
            v-if="activePrescription.patient?.allergy_history || activePrescription.visit?.allergy_history"
            :title="'过敏史：' + (activePrescription.patient?.allergy_history || activePrescription.visit?.allergy_history)"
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

        <section class="flow-card art-card-xs">
          <h3>办理进度</h3>
          <ElSteps :active="currentStep" finish-status="success" align-center>
            <ElStep title="待审方" />
            <ElStep title="待发药" />
            <ElStep title="已完成" />
          </ElSteps>
        </section>

        <section class="medicine-card art-card-xs">
          <div class="section-heading">
            <div>
              <h3>处方药品</h3>
              <p>按处方数量发药，批次由库存服务按效期分配</p>
            </div>
            <strong>{{ money(activePrescription.amount) }}</strong>
          </div>
          <ElTable :data="activePrescription.drug_items || []" class="medicine-table" border>
            <ElTableColumn label="药品" min-width="170">
              <template #default="{ row }">
                <strong>{{ row.drug?.name || '药品 #' + row.drug_id }}</strong>
                <small>{{ row.spec || row.drug?.spec || '-' }}</small>
              </template>
            </ElTableColumn>
            <ElTableColumn label="用法" min-width="180">
              <template #default="{ row }">
                {{ [row.dosage, row.unit, row.frequency, row.course ? row.course + '天' : ''].filter(Boolean).join(' · ') || '-' }}
              </template>
            </ElTableColumn>
            <ElTableColumn prop="quantity" label="数量" width="85" align="center" />
            <ElTableColumn label="金额" width="100" align="right">
              <template #default="{ row }">{{ money(row.amount) }}</template>
            </ElTableColumn>
          </ElTable>
        </section>

        <section v-if="activePrescription.visit?.advice_precautions" class="advice-card art-card-xs">
          <h3>用药交代</h3>
          <p>{{ activePrescription.visit.advice_precautions }}</p>
        </section>
      </main>
      <div v-else class="empty-detail art-card-xs">
        <ElEmpty :description="loadError ? '处方加载失败' : '请选择处方'" />
      </div>

      <aside v-if="activePrescription" class="action-panel art-card-xs">
        <h3>当前操作</h3>
        <template v-if="activePrescription.status === 1">
          <p>核对患者、过敏史、药品及用法用量后确认审方。</p>
          <ElCheckbox v-model="reviewConfirmed">我已核对处方信息</ElCheckbox>
          <ElButton
            v-auth="'PRESCRIPTION_AUDIT'"
            type="primary"
            :disabled="!reviewConfirmed"
            :loading="operationLoading"
            @click="approvePrescription"
          >审方通过</ElButton>
          <ElSelect
            v-model="selectedRejectionReason"
            placeholder="选择常用退回原因（可选）"
            clearable
          >
            <ElOption v-for="reason in rejectionReasons" :key="reason" :label="reason" :value="reason" />
          </ElSelect>
          <ElButton
            v-auth="'PRESCRIPTION_AUDIT'"
            plain
            :disabled="operationLoading"
            @click="returnToDoctor"
          >退回医生重新开方</ElButton>
        </template>
        <template v-else-if="[2, 5, 6].includes(activePrescription.status)">
          <p>处方已审核，核对患者身份和实发药品后完成发药。</p>
          <ElAlert
            v-if="activePrescription.inventory_status !== 'reserved'"
            :title="activePrescription.inventory_message || '库存未成功预占，请联系库存管理员'"
            type="warning"
            :closable="false"
            show-icon
          />
          <ElCheckbox v-model="dispenseConfirmed">我已核对患者和实发药品</ElCheckbox>
          <ElButton
            v-auth="'PRESCRIPTION_AUDIT'"
            type="primary"
            :disabled="!dispenseConfirmed || activePrescription.inventory_status !== 'reserved'"
            :loading="operationLoading"
            @click="dispensePrescription"
          >确认发药</ElButton>
        </template>
        <template v-else-if="activePrescription.status === 3">
          <ElResult icon="success" title="发药完成" :sub-title="'发药时间：' + dateLabel(activePrescription.dispense_time)" />
        </template>
        <template v-else-if="activePrescription.status === 7">
          <ElAlert
            title="处方已退回，医生需重新开方"
            :description="activePrescription.invalid_reason || undefined"
            type="warning"
            :closable="false"
            show-icon
          />
        </template>
        <div class="action-note">审方通过后自动预占库存，发药确认后扣减库存。</div>
      </aside>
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
    background: var(--el-bg-color);
  }

  .page-header,
  .patient-card,
  .flow-card,
  .medicine-card,
  .advice-card,
  .action-panel {
    padding: 16px 18px;
  }

  .page-header,
  .section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  h2, h3, p { margin: 0; }
  h2 { font-size: 19px; }
  h3 { font-size: 16px; }
  .page-header p,
  .section-heading p,
  .action-panel p {
    margin-top: 5px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .workbench-grid {
    display: grid;
    flex: 1;
    grid-template-columns: 280px minmax(0, 1fr) 255px;
    gap: 12px;
    min-height: 0;
  }

  .queue-panel,
  .prescription-detail,
  .action-panel {
    min-width: 0;
    min-height: 0;
  }

  .queue-panel { display: flex; flex-direction: column; overflow: hidden; }
  .queue-search { padding: 14px; }
  .queue-tabs {
    display: grid;
    grid-template-columns: 24px minmax(0, 1fr) 24px;
    align-items: center;
    gap: 2px;
    padding: 0 8px 8px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .queue-tab-items { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); min-width: 0; }
  .queue-tabs button {
    min-width: 0;
    padding: 7px 4px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 6px;
  }
  .queue-tab-items button { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .queue-tabs button.active { color: var(--el-color-primary); background: var(--el-color-primary-light-9); }
  .queue-tabs .tab-arrow { display: grid; place-items: center; padding: 7px 0; }
  .queue-tabs .tab-arrow:disabled { color: var(--el-text-color-placeholder); cursor: default; }
  .queue-tabs .tab-arrow:not(:disabled):hover { color: var(--el-color-primary); background: var(--el-fill-color-light); }
  .queue-tabs span { margin-left: 3px; }
  .queue-list { flex: 1; min-height: 0; padding: 8px; overflow-y: auto; }
  .queue-item {
    display: block;
    width: 100%;
    padding: 12px;
    margin-bottom: 6px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 8px;
  }
  .queue-item:hover { background: var(--el-fill-color-light); }
  .queue-item.active { background: var(--el-color-primary-light-9); }
  .queue-item-head,
  .queue-item-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .queue-item-head small,
  .queue-item-no,
  .queue-item-foot > span { font-size: 12px; color: var(--el-text-color-secondary); }
  .queue-item-no { display: block; margin: 6px 0; }
  .queue-feedback { display: flex; flex-direction: column; align-items: center; }

  .prescription-detail {
    display: flex;
    flex-direction: column;
    gap: 12px;
    overflow-y: auto;
  }
  .summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 18px 0; }
  .summary-grid span,
  .summary-grid strong { display: block; overflow-wrap: anywhere; }
  .summary-grid span { margin-bottom: 5px; font-size: 12px; color: var(--el-text-color-secondary); }
  .summary-grid strong { font-size: 13px; }
  .flow-card h3 { margin-bottom: 18px; }
  .medicine-card .section-heading { margin-bottom: 14px; }
  .medicine-card .section-heading > strong { color: var(--el-color-primary); }
  .medicine-table small { display: block; font-size: 12px; color: var(--el-text-color-secondary); }
  .advice-card p { margin-top: 10px; font-size: 13px; line-height: 1.7; white-space: pre-wrap; }

  .action-panel { display: flex; flex-direction: column; gap: 14px; overflow-y: auto; }
  .action-panel .el-button { width: 100%; margin-left: 0; }
  .action-panel .el-checkbox { white-space: normal; }
  .action-note {
    padding-top: 14px;
    margin-top: auto;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .empty-detail { display: grid; place-items: center; }

  @media (width <= 1250px) {
    .workbench-grid { grid-template-columns: 245px minmax(0, 1fr); }
    .action-panel { grid-column: 2; }
    .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (width <= 850px) {
    .pharmacy-page { height: auto; }
    .workbench-grid { grid-template-columns: 1fr; }
    .queue-panel { max-height: 350px; }
    .prescription-detail { overflow: visible; }
    .action-panel { grid-column: 1; }
  }
</style>
