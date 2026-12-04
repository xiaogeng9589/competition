<template>
  <div class="fee-page charge-workbench">
    <aside class="queue-pane art-card-xs"
      ><PatientFeeList
        ref="patientListRef"
        :pause-refresh="chargeVisible || createVisible || catalogVisible || billRef?.operating"
        @select="selectPatient"
        @create="createVisible = true"
        @dashboard="router.push('/report/revenue')"
    /></aside>
    <ChargeBillPanel
      ref="billRef"
      :patient-id="selectedPatient?.patient_id ?? null"
      :history-mode="historyMode"
      :query="catalogQuery"
      @settle="settle"
      @refresh="refreshList"
      @query="catalogQuery = $event"
      @catalog="catalogVisible = true"
      @context="canAdd = $event"
    />
    <ChargeDialog
      v-model:visible="chargeVisible"
      :patient-id="chargePatientId"
      :unpaid-fee-ids="unpaidFeeIds"
      :total-amount="chargeTotalAmount"
      @submit="chargeSubmitted"
    />
    <CreateChargeDialog v-model="createVisible" @created="created" />
    <ElDrawer v-model="catalogVisible" title="收费项目" size="300px" append-to-body
      ><ChargeItemCatalog
        v-if="catalogVisible"
        :query="catalogQuery"
        :disabled="!canAdd"
        :adding="billRef?.adding ?? false"
        @add="addService"
    /></ElDrawer>
  </div>
</template>
<script setup lang="ts">
  import { ref } from 'vue'
  import { useRouter } from 'vue-router'
  import type { PatientFeeSummary } from '@/api/finance'
  import type { ClinicServiceItem } from '@/api/clinic-service-items'
  import PatientFeeList from './components/PatientFeeList.vue'
  import ChargeBillPanel from './components/ChargeBillPanel.vue'
  import ChargeItemCatalog from './components/ChargeItemCatalog.vue'
  import CreateChargeDialog from './components/CreateChargeDialog.vue'
  import ChargeDialog from './components/ChargeDialog.vue'
  defineOptions({ name: 'Fee' })
  const router = useRouter()
  const patientListRef = ref<InstanceType<typeof PatientFeeList>>()
  const billRef = ref<InstanceType<typeof ChargeBillPanel>>()
  const selectedPatient = ref<PatientFeeSummary | null>(null)
  const chargePatientId = ref<number | null>(null)
  const chargeVisible = ref(false)
  const historyMode = ref(false)
  const createVisible = ref(false)
  const catalogVisible = ref(false)
  const catalogQuery = ref('')
  const canAdd = ref(false)
  const unpaidFeeIds = ref<number[]>([])
  const chargeTotalAmount = ref(0)
  const selectPatient = (item: PatientFeeSummary | null, viewHistory = false) => {
    const previous = selectedPatient.value
    selectedPatient.value = item
    historyMode.value = viewHistory
    if (previous?.patient_id !== item?.patient_id) catalogQuery.value = ''
    else if (
      previous?.total_amount !== item?.total_amount ||
      previous?.latest_time !== item?.latest_time
    )
      billRef.value?.refresh()
  }
  const settle = (data: { unpaidFeeIds: number[]; totalAmount: number }) => {
    if (!selectedPatient.value || !data.unpaidFeeIds.length) return
    chargePatientId.value = selectedPatient.value.patient_id
    unpaidFeeIds.value = data.unpaidFeeIds
    chargeTotalAmount.value = data.totalAmount
    chargeVisible.value = true
  }
  const refreshList = () => patientListRef.value?.refresh()
  const chargeSubmitted = () => {
    chargeVisible.value = false
    if (chargePatientId.value) patientListRef.value?.focusPatient(chargePatientId.value, true)
    else refreshList()
    billRef.value?.refresh()
  }
  const addService = (item: ClinicServiceItem) => billRef.value?.addService(item)
  const created = (patientId: number) => patientListRef.value?.focusPatient(patientId)
</script>
<style scoped lang="scss">
  .fee-page {
    display: grid;
    grid-template-columns:
      var(--art-business-sidebar-width) minmax(0, 1fr) var(--art-business-sidebar-width);
    gap: 12px;
    height: calc(100vh - var(--app-navigation-size, 60px) - 32px);
    min-height: 560px;
    color: var(--el-text-color-primary);
  }

  .queue-pane {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  @media (width <= 1200px) {
    .fee-page {
      grid-template-rows: minmax(560px, 1fr) 240px;
      grid-template-columns: 240px minmax(0, 1fr);
      height: auto;
      min-height: 800px;
    }

    .queue-pane {
      grid-row: 1 / span 2;
    }

    :deep(.bill-main) {
      min-height: 560px;
    }

    :deep(.fee-details) {
      grid-column: 2;
    }
  }

  @media (width <= 720px) {
    .fee-page {
      grid-template-rows: 320px 650px 300px;
      grid-template-columns: minmax(0, 1fr);
      height: auto;
    }

    .queue-pane {
      grid-row: auto;
    }

    :deep(.fee-details) {
      grid-column: 1;
    }
  }
</style>
