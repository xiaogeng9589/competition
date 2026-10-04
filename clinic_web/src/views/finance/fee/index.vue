<!-- 费用管理页面 - 左右分栏布局 -->
<template>
  <div class="fee-page art-full-height">
    <ElContainer class="page-container">
      <!-- 左侧患者费用列表 -->
      <ElAside width="var(--art-business-sidebar-width)" class="aside-left">
        <PatientFeeList
          ref="patientListRef"
          :pause-refresh="historyVisible || chargeVisible"
          @select="handleSelectPatient"
        />
      </ElAside>
      <!-- 右侧费用明细 -->
      <ElMain class="main-content">
        <FeeDetailPanel
          ref="detailPanelRef"
          :patient-id="selectedPatientId"
          @settle="handleSettle"
          @refresh="handleRefresh"
          @show-history="handleShowHistory"
        />
      </ElMain>
    </ElContainer>
    <!-- 收费弹窗 -->
    <ChargeDialog
      v-model:visible="chargeVisible"
      :patient-id="selectedPatientId"
      :unpaid-fee-ids="unpaidFeeIds"
      :total-amount="chargeTotalAmount"
      @submit="handleChargeSubmit"
    />
    <!-- 收费历史侧边栏 -->
    <FeeHistoryDrawer
      v-model="historyVisible"
      :patient-id="selectedPatientId"
      :patient-name="selectedPatientName"
      @refresh="handleChargeSubmit"
    />
  </div>
</template>

<script setup lang="ts">
  import { ref } from 'vue'
  import PatientFeeList from './components/PatientFeeList.vue'
  import FeeDetailPanel from './components/FeeDetailPanel.vue'
  import ChargeDialog from './components/ChargeDialog.vue'
  import FeeHistoryDrawer from './components/FeeHistoryDrawer.vue'

  defineOptions({ name: 'Fee' })

  const patientListRef = ref<InstanceType<typeof PatientFeeList>>()
  const detailPanelRef = ref<InstanceType<typeof FeeDetailPanel>>()
  const selectedPatientId = ref<number | null>(null)
  const selectedPatientName = ref('')
  const chargeVisible = ref(false)
  const historyVisible = ref(false)
  const unpaidFeeIds = ref<number[]>([])
  const chargeTotalAmount = ref(0)

  const handleSelectPatient = (item: any) => {
    selectedPatientId.value = item.patient_id
    selectedPatientName.value = item.patient_name || ''
  }

  const handleSettle = (data: { unpaidFeeIds: number[]; totalAmount: number }) => {
    if (!selectedPatientId.value) return
    unpaidFeeIds.value = data.unpaidFeeIds
    chargeTotalAmount.value = data.totalAmount
    chargeVisible.value = true
  }

  const handleChargeSubmit = () => {
    chargeVisible.value = false
    patientListRef.value?.refresh()
    detailPanelRef.value?.refresh()
  }

  const handleRefresh = () => {
    patientListRef.value?.refresh()
  }

  const handleShowHistory = () => {
    if (selectedPatientId.value) {
      historyVisible.value = true
    }
  }
</script>

<style scoped lang="scss">
  .fee-page {
    --finance-card-radius: calc(var(--custom-radius) / 2 + 2px);

    height: var(--art-full-height);
    background-color: transparent;
    overflow: hidden;

    .page-container {
      height: 100%;
      gap: 16px;
      padding: 0;

      .aside-left {
        height: 100%;
        overflow: hidden;
        padding: 0;
        flex-shrink: 0;
        background: var(--el-bg-color);
        border: 1px solid var(--art-card-border, var(--el-border-color-light));
        border-radius: var(--finance-card-radius);
        box-sizing: border-box;
      }

      .main-content {
        height: 100%;
        padding: 0;
        overflow: hidden;
        flex: 1;
        background: var(--el-bg-color);
        border: 1px solid var(--art-card-border, var(--el-border-color-light));
        border-radius: var(--finance-card-radius);
        box-sizing: border-box;
      }

      :deep(.el-main) {
        padding: 0;
        --el-main-padding: 0;
      }
    }
  }
</style>
