<template>
  <ElDialog
    v-model="visible"
    title="新增收费"
    width="460px"
    align-center
    :close-on-click-modal="false"
    @open="open"
  >
    <ElForm label-width="78px">
      <ElFormItem label="患者" required
        ><ElSelect
          v-model="patientId"
          filterable
          remote
          :remote-method="loadPatients"
          placeholder="选择患者"
          style="width: 100%"
          :loading="loadingPatients"
          @change="loadVisits"
          ><ElOption
            v-for="patient in patients"
            :key="patient.id"
            :value="patient.id"
            :label="`${patient.name} ${patient.phone || ''}`" /></ElSelect
      ></ElFormItem>
      <ElFormItem label="就诊记录"
        ><ElSelect
          v-model="visitId"
          clearable
          placeholder="默认关联最新就诊，留空自动创建快捷收费"
          style="width: 100%"
          :loading="loadingVisits"
          :disabled="!patientId || loadingVisits"
          ><ElOption
            v-for="visit in visits"
            :key="visit.id"
            :value="visit.id"
            :label="`${visit.visit_time?.replace('T', ' ').slice(0, 16) || ''} · ${visit.complaint || '就诊记录'}`" /></ElSelect
        ><small v-if="patientId && !loadingVisits && !visits.length" class="visit-hint"
          >该患者暂无历史就诊记录，提交后将自动创建快捷收费记录。</small
        ></ElFormItem
      >
      <ElFormItem label="收费项目" required
        ><ElSelect
          v-model="serviceId"
          filterable
          placeholder="选择收费项目"
          style="width: 100%"
          :loading="loadingPatients"
          ><ElOption
            v-for="service in services"
            :key="service.id"
            :value="service.id"
            :label="`${service.name} · ¥${Number(service.price).toFixed(2)}`" /></ElSelect
      ></ElFormItem>
    </ElForm>
    <template #footer
      ><ElButton @click="visible = false">取消</ElButton
      ><ElButton
        type="primary"
        :loading="saving"
        :disabled="!patientId || !serviceId || loadingVisits"
        @click="submit"
        >加入收费单</ElButton
      ></template
    >
  </ElDialog>
</template>
<script setup lang="ts">
  import { computed, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetPatientList, fetchGetPatientVisitRecords } from '@/api/patient'
  import { fetchClinicServiceItems, type ClinicServiceItem } from '@/api/clinic-service-items'
  import { fetchAddFee } from '@/api/finance'
  const props = defineProps<{ modelValue: boolean }>()
  const emit = defineEmits<{
    'update:modelValue': [value: boolean]
    created: [patientId: number]
  }>()
  const visible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
  })
  const patients = ref<Api.Patient.PatientItem[]>([])
  const visits = ref<Array<{ id: number; visit_time: string; complaint?: string }>>([])
  const services = ref<ClinicServiceItem[]>([])
  const patientId = ref<number>()
  const visitId = ref<number>()
  const serviceId = ref<number>()
  const loadingPatients = ref(false)
  const loadingVisits = ref(false)
  const saving = ref(false)
  let visitRequest = 0
  let patientRequest = 0
  const loadPatients = async (query = '') => {
    const id = ++patientRequest
    loadingPatients.value = true
    try {
      const result = await fetchGetPatientList({ name: query || undefined, size: 50 })
      if (id === patientRequest) patients.value = result.list || []
    } catch (error) {
      console.error('搜索患者失败', error)
    } finally {
      if (id === patientRequest) loadingPatients.value = false
    }
  }
  const open = async () => {
    ++visitRequest
    loadingVisits.value = false
    patientId.value = undefined
    visitId.value = undefined
    serviceId.value = undefined
    visits.value = []
    patients.value = []
    services.value = []
    loadingPatients.value = true
    try {
      const [, serviceData] = await Promise.all([loadPatients(), fetchClinicServiceItems(true)])
      services.value = serviceData.list || []
    } catch (error) {
      console.error('加载新增收费资料失败', error)
    } finally {
      loadingPatients.value = false
    }
  }
  const loadVisits = async () => {
    const id = ++visitRequest
    const selectedPatient = patientId.value
    visitId.value = undefined
    visits.value = []
    if (!selectedPatient) return
    loadingVisits.value = true
    try {
      const result = (await fetchGetPatientVisitRecords(selectedPatient)) as {
        list: typeof visits.value
      }
      if (id !== visitRequest) return
      visits.value = result.list || []
      visitId.value = visits.value[0]?.id
    } catch (error) {
      console.error('加载患者就诊记录失败', error)
    } finally {
      if (id === visitRequest) loadingVisits.value = false
    }
  }
  const submit = async () => {
    const service = services.value.find((item) => item.id === serviceId.value)
    const selectedPatient = patientId.value
    if (!service || !selectedPatient || saving.value) return
    saving.value = true
    try {
      await fetchAddFee({
        patient_id: selectedPatient,
        visit_id: visitId.value || undefined,
        service_item_id: service.id,
        type: service.type,
        amount: Number(service.price)
      })
      ElMessage.success('收费项目已添加')
      visible.value = false
      emit('created', selectedPatient)
    } catch (error) {
      console.error('新增收费失败', error)
    } finally {
      saving.value = false
    }
  }
</script>
<style scoped>
  .visit-hint {
    color: var(--el-color-warning);
  }
</style>
