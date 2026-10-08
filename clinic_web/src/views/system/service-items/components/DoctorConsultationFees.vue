<template>
  <div class="consultation-fees">
    <div class="default-fee">
      <span>默认诊查费：{{ money(defaultFee) }}</span>
      <ElButton v-if="canEdit" link type="primary" :disabled="loading" @click="openDefault"
        >修改</ElButton
      >
    </div>
    <ElAlert
      v-if="loadError"
      title="诊查费加载失败"
      type="error"
      :closable="false"
      class="load-error"
    >
      <template #default><ElButton link type="primary" @click="load">重新加载</ElButton></template>
    </ElAlert>
    <ElTable v-loading="loading" :data="doctors" empty-text="暂无医生" class="doctor-fee-table">
      <ElTableColumn label="医生" min-width="210">
        <template #default="{ row }">
          <div class="doctor-name">
            <ElAvatar :size="30" :src="row.avatar || undefined"
              ><ElIcon><UserFilled /></ElIcon
            ></ElAvatar>
            <ElButton v-if="canEdit" link type="primary" @click="openDoctor(row)">{{
              row.name
            }}</ElButton>
            <span v-else>{{ row.name }}</span>
          </div>
        </template>
      </ElTableColumn>
      <ElTableColumn prop="department" label="科室" min-width="180" />
      <ElTableColumn label="诊查费" min-width="160">
        <template #default="{ row }">¥{{ money(row.price) }}</template>
      </ElTableColumn>
      <ElTableColumn label="成本" min-width="160">
        <template #default="{ row }">¥{{ money(row.cost) }}</template>
      </ElTableColumn>
      <ElTableColumn label="医保对码" min-width="220">
        <template #default="{ row }">{{ row.insurance_code || '不刷医保/暂不对码' }}</template>
      </ElTableColumn>
    </ElTable>
    <ElDialog
      v-model="visible"
      :title="editingDoctor ? '设置医生诊查费' : '修改默认诊查费'"
      width="min(440px, 94vw)"
      :close-on-click-modal="!saving"
      :close-on-press-escape="!saving"
      :show-close="!saving"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm class="consultation-fee-form" label-width="100px" :disabled="saving">
          <template v-if="editingDoctor">
            <ElFormItem label="医生">{{ editingDoctor.name }}</ElFormItem>
            <ElFormItem label="科室">{{ editingDoctor.department }}</ElFormItem>
            <ElFormItem label="使用默认"><ElSwitch v-model="form.use_default" /></ElFormItem>
          </template>
          <ElFormItem :label="editingDoctor ? '诊查费' : '默认诊查费'" required>
            <ElInputNumber
              v-model="form.price"
              :disabled="!!editingDoctor && form.use_default"
              :min="0"
              :max="99999999.99"
              :precision="2"
              :controls="false"
            />
            <span class="money-unit">元</span>
            <span v-if="editingDoctor && form.use_default" class="default-note"
              >当前默认：¥{{ money(defaultFee) }}</span
            >
          </ElFormItem>
          <template v-if="editingDoctor">
            <ElFormItem label="成本" required
              ><ElInputNumber
                v-model="form.cost"
                :min="0"
                :max="99999999.99"
                :precision="2"
                :controls="false"
              /><span class="money-unit">元</span></ElFormItem
            >
            <ElFormItem label="医保对码"
              ><ElInput
                v-model="form.insurance_code"
                maxlength="64"
                placeholder="不刷医保/暂不对码"
                clearable
            /></ElFormItem>
          </template> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton :disabled="saving" @click="visible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="save">保存</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { onMounted, reactive, ref } from 'vue'
  import { UserFilled } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import {
    fetchDoctorConsultationFees,
    updateDefaultConsultationFee,
    updateDoctorConsultationFee,
    type DoctorConsultationFee
  } from '@/api/doctor-consultation-fees'

  const defaultFee = ref<number | string>(0)
  const doctors = ref<DoctorConsultationFee[]>([])
  const canEdit = ref(false)
  const loading = ref(false)
  const loadError = ref(false)
  const saving = ref(false)
  const visible = ref(false)
  const editingDoctor = ref<DoctorConsultationFee | null>(null)
  const form = reactive({
    price: 0 as number | undefined,
    cost: 0 as number | undefined,
    use_default: true,
    insurance_code: ''
  })
  const money = (value: number | string) => Number(value).toFixed(2)
  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      const data = await fetchDoctorConsultationFees()
      defaultFee.value = data.default_fee
      doctors.value = data.list
      canEdit.value = data.can_edit
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  const openDefault = () => {
    editingDoctor.value = null
    form.price = Number(defaultFee.value)
    visible.value = true
  }
  const openDoctor = (doctor: DoctorConsultationFee) => {
    editingDoctor.value = doctor
    Object.assign(form, {
      price: Number(doctor.price),
      cost: Number(doctor.cost),
      use_default: doctor.use_default,
      insurance_code: doctor.insurance_code || ''
    })
    visible.value = true
  }
  const validAmount = (value: number | undefined): value is number =>
    value !== undefined && Number.isFinite(value) && value >= 0 && value <= 99999999.99
  const save = async () => {
    if (!canEdit.value || saving.value) return
    if ((!editingDoctor.value || !form.use_default) && !validAmount(form.price))
      return ElMessage.warning('请填写有效的诊查费')
    if (editingDoctor.value && !validAmount(form.cost)) return ElMessage.warning('请填写有效的成本')
    saving.value = true
    try {
      if (editingDoctor.value) {
        await updateDoctorConsultationFee(editingDoctor.value.id, {
          price: form.use_default ? null : form.price!,
          cost: form.cost!,
          insurance_code: form.insurance_code.trim() || null
        })
      } else {
        await updateDefaultConsultationFee(form.price!)
      }
      ElMessage.success('诊查费已保存')
      visible.value = false
      await load()
    } finally {
      saving.value = false
    }
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .consultation-fee-form :deep(.el-input-number .el-input__inner) {
    text-align: left;
  }
  .default-fee {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
    font-size: 14px;
    color: var(--el-text-color-primary);
  }
  .doctor-name {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .doctor-name :deep(.el-avatar) {
    flex-shrink: 0;
    background: var(--el-color-primary-light-9);
    color: var(--el-color-primary-light-5);
  }
  .doctor-name :deep(.el-button) {
    font-weight: 400;
  }
  .doctor-fee-table :deep(th.el-table__cell) {
    background: var(--el-fill-color-light);
    font-weight: 400;
  }
  .doctor-fee-table :deep(td.el-table__cell) {
    height: 51px;
  }
  .load-error {
    margin-bottom: 16px;
  }
  .money-unit {
    margin-left: 8px;
  }
  .default-note {
    width: 100%;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
</style>
