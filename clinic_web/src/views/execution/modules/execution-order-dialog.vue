<script setup lang="ts">
  import { ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetPatientList } from '@/api/patient'
  import {
    createExecutionOrder,
    fetchExecutionCatalog,
    type ExecutionOrder,
    type ExecutionServiceItem
  } from '@/api/execution'
  const visible = defineModel<boolean>({ required: true })
  const emit = defineEmits<{ created: [order: ExecutionOrder] }>()
  const saving = ref(false)
  const searching = ref(false)
  const patients = ref<{ id: number; name: string; phone?: string }[]>([])
  const catalog = ref<ExecutionServiceItem[]>([])
  const patientId = ref<number>()
  const diagnosis = ref('')
  const items = ref<{ service_item_id?: number; total_times: number; remark: string }[]>([])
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
  watch(visible, async (value) => {
    if (!value) {
      version++
      return
    }
    patientId.value = undefined
    diagnosis.value = ''
    items.value = [{ total_times: 1, remark: '' }]
    catalog.value = []
    void searchPatients()
    try {
      const res = await fetchExecutionCatalog()
      if (visible.value) catalog.value = res.list
    } catch {
      /* 接口层展示加载失败。 */
    }
  })
  async function save() {
    if (saving.value) return
    if (!patientId.value || items.value.some((i) => !i.service_item_id))
      return void ElMessage.warning('请选择患者和诊疗项目')
    if (new Set(items.value.map((i) => i.service_item_id)).size !== items.value.length)
      return void ElMessage.warning('诊疗项目不能重复')
    saving.value = true
    try {
      const order = await createExecutionOrder({
        patient_id: patientId.value,
        diagnosis: diagnosis.value.trim(),
        items: items.value.map((i) => ({
          service_item_id: i.service_item_id!,
          total_times: i.total_times,
          remark: i.remark.trim()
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
    width="min(680px, 92vw)"
    :show-close="!saving"
    :close-on-click-modal="!saving"
    :close-on-press-escape="!saving"
  >
    <ElScrollbar max-height="calc(85dvh - 170px)">
      <ElForm label-position="top" :disabled="saving">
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
        <div v-for="(item, index) in items" :key="index" class="order-item">
          <ElFormItem :label="`诊疗项目 ${index + 1}`" required
            ><ElSelect
              v-model="item.service_item_id"
              filterable
              placeholder="选择诊疗项目"
              style="width: 100%"
              ><ElOption
                v-for="service in catalog"
                :key="service.id"
                :label="service.name"
                :value="service.id" /></ElSelect
          ></ElFormItem>
          <ElFormItem label="计划次数" required
            ><ElInputNumber v-model="item.total_times" :min="1" :max="99" :precision="0"
          /></ElFormItem>
          <ElFormItem label="项目备注"
            ><ElInput v-model="item.remark" maxlength="500"
          /></ElFormItem>
          <ElButton v-if="items.length > 1" type="danger" link @click="items.splice(index, 1)"
            >移除</ElButton
          >
        </div>
        <ElButton :disabled="items.length >= 20" @click="items.push({ total_times: 1, remark: '' })"
          >添加项目</ElButton
        >
      </ElForm>
    </ElScrollbar>
    <template #footer
      ><ElButton :disabled="saving" @click="visible = false">取消</ElButton
      ><ElButton type="primary" :loading="saving" @click="save">开立执行单</ElButton></template
    >
  </ElDialog>
</template>
<style scoped lang="scss">
  .order-item {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 160px;
    gap: 0 16px;
    padding: 16px;
    margin-bottom: 12px;
    background: var(--el-fill-color-light);
    border-radius: 8px;
  }

  @media (width <= 600px) {
    .order-item {
      grid-template-columns: minmax(0, 1fr);
    }
  }
</style>
