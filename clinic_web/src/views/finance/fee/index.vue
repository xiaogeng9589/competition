<template>
  <div class="fee-page art-full-height">
    <div class="charge-workbench art-card">
      <aside class="queue-pane"
        ><PatientFeeList
          ref="patientListRef"
          :pause-refresh="historyVisible || chargeVisible || createVisible || catalogVisible"
          @select="selectPatient"
          @create="createVisible = true"
          @history="showHistory"
          @settlements="router.push('/finance/settlement')"
      /></aside>
      <main class="bill-pane"
        ><ChargeBillPanel
          ref="billRef"
          :patient-id="selectedPatient?.patient_id ?? null"
          :query="catalogQuery"
          @settle="settle"
          @refresh="refreshList"
          @history="showHistory"
          @query="catalogQuery = $event"
          @catalog="catalogVisible = true"
          @context="canAdd = $event"
      /></main>
      <div class="catalog-pane"
        ><ChargeItemCatalog
          :query="catalogQuery"
          :disabled="!canAdd"
          :adding="billRef?.adding ?? false"
          @add="addService"
      /></div>
    </div>
    <ChargeDialog
      v-model:visible="chargeVisible"
      :patient-id="chargePatientId"
      :unpaid-fee-ids="unpaidFeeIds"
      :total-amount="chargeTotalAmount"
      @submit="chargeSubmitted"
    />
    <FeeHistoryDrawer
      v-model="historyVisible"
      :patient-id="selectedPatient?.patient_id ?? null"
      :patient-name="selectedPatient?.patient_name || ''"
      @refresh="chargeSubmitted"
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
  import FeeHistoryDrawer from './components/FeeHistoryDrawer.vue'
  defineOptions({ name: 'Fee' })
  const router = useRouter()
  const patientListRef = ref<InstanceType<typeof PatientFeeList>>()
  const billRef = ref<InstanceType<typeof ChargeBillPanel>>()
  const selectedPatient = ref<PatientFeeSummary | null>(null)
  const chargePatientId = ref<number | null>(null)
  const chargeVisible = ref(false)
  const historyVisible = ref(false)
  const createVisible = ref(false)
  const catalogVisible = ref(false)
  const catalogQuery = ref('')
  const canAdd = ref(false)
  const unpaidFeeIds = ref<number[]>([])
  const chargeTotalAmount = ref(0)
  const selectPatient = (item: PatientFeeSummary | null) => {
    const previous = selectedPatient.value
    selectedPatient.value = item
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
    refreshList()
    billRef.value?.refresh()
  }
  const showHistory = () => {
    if (selectedPatient.value) historyVisible.value = true
  }
  const addService = (item: ClinicServiceItem) => billRef.value?.addService(item)
  const created = (patientId: number) => patientListRef.value?.focusPatient(patientId)
</script>
<style scoped lang="scss">
  .fee-page {
    height: var(--art-full-height);
    min-height: 0;
    overflow: hidden;
    container: charge-workbench / inline-size;
  }
  .charge-workbench {
    display: grid;
    grid-template-columns: 264px minmax(0, 1fr) 250px;
    height: 100%;
    overflow: hidden;
    padding: 0;
    background: var(--el-bg-color);
  }
  .queue-pane,
  .bill-pane,
  .catalog-pane {
    min-width: 0;
    min-height: 0;
    height: 100%;
    overflow: hidden;
  }
  .queue-pane {
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .catalog-pane {
    border-left: 1px solid var(--el-border-color-lighter);
  }
  @container charge-workbench (max-width: 1400px) {
    .charge-workbench {
      grid-template-columns: 242px minmax(0, 1fr) 230px;
    }
  }
  @container charge-workbench (max-width: 1150px) {
    .charge-workbench {
      grid-template-columns: 242px minmax(0, 1fr);
    }
    .catalog-pane {
      display: none;
    }
  }
  @container charge-workbench (max-width: 760px) {
    .charge-workbench {
      grid-template-columns: 210px minmax(0, 1fr);
    }
  }
  @container charge-workbench (max-width: 540px) {
    .charge-workbench {
      grid-template-columns: 1fr;
      grid-template-rows: 230px minmax(0, 1fr);
    }
    .queue-pane {
      border-right: 0;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
    .queue-pane :deep(.queue-tools) {
      display: none;
    }
  }
</style>
