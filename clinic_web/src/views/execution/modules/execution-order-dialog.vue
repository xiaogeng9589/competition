<script setup lang="ts">
  import { ref, watch } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { fetchGetPatientList } from '@/api/patient'
  import { createExecutionOrder, type ExecutionOrder } from '@/api/execution'
  import type { ClinicServiceLine } from '@/api/clinic-service-items'
  import ClinicServiceEditor from '@/components/business/clinic-service-editor/index.vue'
  const visible = defineModel<boolean>({ required: true })
  const emit = defineEmits<{ created: [order: ExecutionOrder] }>()
  const saving = ref(false)
  const searching = ref(false)
  const patients = ref<{ id: number; name: string; phone?: string }[]>([])
  const patientId = ref<number>()
  const diagnosis = ref('')
  const items = ref<ClinicServiceLine[]>([])
  let version = 0
  async function searchPatients(name = '') {
    const id = ++version
    searching.value = true
    try {
      const res = await fetchGetPatientList({ name, size: 30 })
      if (id === version) patients.value = res.list || []
    } catch {
      if (id === version) patients.value = []
    } finally {
      if (id === version) searching.value = false
    }
  }
  watch(visible, (value) => {
    if (!value) {
      version++
      return
    }
    patientId.value = undefined
    diagnosis.value = ''
    items.value = []
    void searchPatients()
  })
  async function clearItems() {
    if (saving.value || !items.value.length) return
    try {
      await ElMessageBox.confirm('清除已选择的诊疗项目？', '清除诊疗项目', { type: 'warning' })
      if (!saving.value) items.value = []
    } catch {
      /* 取消时保留输入。 */
    }
  }
  async function save() {
    if (saving.value) return
    if (!patientId.value || !items.value.length)
      return void ElMessage.warning('请选择患者和诊疗项目')
    if (
      items.value.some(
        (item) => !Number.isInteger(item.quantity) || item.quantity < 1 || item.quantity > 99
      )
    )
      return void ElMessage.warning('项目次数应为1至99次')
    saving.value = true
    try {
      const order = await createExecutionOrder({
        patient_id: patientId.value,
        diagnosis: diagnosis.value.trim(),
        items: items.value.map((item) => ({
          service_item_id: item.id,
          total_times: item.quantity,
          frequency: item.frequency || '1日1次',
          days: item.days,
          remark: item.remark?.trim()
        }))
      })
      emit('created', order)
      visible.value = false
      ElMessage.success('执行单已开立')
    } catch {
      /* 保留输入供重试。 */
    } finally {
      saving.value = false
    }
  }
</script>
<template>
  <ElDialog
    v-model="visible"
    title="开立执行单"
    width="min(600px, 92vw)"
    align-center
    :show-close="!saving"
    :close-on-click-modal="!saving"
    :close-on-press-escape="!saving"
  >
    <ElScrollbar max-height="calc(85dvh - 170px)">
      <ElForm
        class="execution-order-form"
        label-position="left"
        label-width="104px"
        :disabled="saving"
      >
        <ElFormItem label="患者" required
          ><ElSelect
            v-model="patientId"
            filterable
            remote
            :remote-method="searchPatients"
            :loading="searching"
            placeholder="搜索患者姓名"
            style="width: 100%"
            ><ElOption
              v-for="p in patients"
              :key="p.id"
              :value="p.id"
              :label="`${p.name} · ${p.phone?.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2') || '未记录手机号'}`" /></ElSelect
        ></ElFormItem>
        <ElFormItem label="诊断 / 执行说明"
          ><ElInput v-model="diagnosis" maxlength="500" placeholder="填写诊断或执行说明"
        /></ElFormItem>
      </ElForm>
      <ClinicServiceEditor
        v-if="visible"
        v-model="items"
        standalone
        compact
        :readonly="saving"
        :show-save="false"
        @clear="clearItems"
      />
      <p class="execution-order-hint"
        >仅支持可独立执行的诊疗项目；输液、注射等请通过门诊处方开立。</p
      >
    </ElScrollbar>
    <template #footer
      ><ElButton :disabled="saving" @click="visible = false">取消</ElButton
      ><ElButton type="primary" :loading="saving" @click="save">开立执行单</ElButton></template
    >
  </ElDialog>
</template>
<style scoped lang="scss">
  .execution-order-form {
    :deep(.el-form-item) {
      margin-bottom: 10px;
    }

    :deep(.el-form-item__content) {
      min-width: 0;
    }
  }

  .execution-order-hint {
    margin: 8px 0 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
  }
</style>
