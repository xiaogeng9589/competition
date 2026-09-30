<template>
  <div class="appointment-settings-page art-full-height">
    <ElTabs v-model="activeTab" class="settings-tabs">
      <ElTabPane label="预约设置" name="rules">
        <div v-loading="loading" class="rules-content">
          <ElResult v-if="loadError" icon="error" title="设置加载失败">
            <template #extra><ElButton type="primary" @click="load">重新加载</ElButton></template>
          </ElResult>
          <div v-else class="rules-main">
            <ElForm label-position="left" label-width="126px" class="rules-form">
              <section class="form-section">
                <h3>预约模式</h3>
                <ElFormItem label="就诊时间">
                  <ElRadioGroup v-model="form.booking_mode" :disabled="!canEdit">
                    <ElRadio value="period">按上午、下午、晚上预约</ElRadio>
                    <ElRadio value="interval">按时间间隔预约</ElRadio>
                  </ElRadioGroup>
                  <ElSelect v-if="form.booking_mode === 'interval'" v-model="form.booking_interval" :disabled="!canEdit" class="interval-select">
                    <ElOption :value="15" label="每 15 分钟" />
                    <ElOption :value="30" label="每 30 分钟" />
                    <ElOption :value="60" label="每小时" />
                  </ElSelect>
                </ElFormItem>
              </section>
              <section class="form-section">
                <h3>患者填写字段</h3>
                <ElFormItem label="新增患者">
                  <ElCheckboxGroup v-model="form.intake_fields" :disabled="!canEdit">
                    <ElCheckbox value="name" disabled>姓名</ElCheckbox>
                    <ElCheckbox value="gender" disabled>性别</ElCheckbox>
                    <ElCheckbox value="age" disabled>年龄/生日</ElCheckbox>
                    <ElCheckbox value="address">家庭住址</ElCheckbox>
                    <ElCheckbox value="id_card">身份证号</ElCheckbox>
                  </ElCheckboxGroup>
                </ElFormItem>
              </section>
              <section class="form-section">
                <h3>患者预约</h3>
                <ElFormItem label="开放预约">
                  <ElSwitch v-model="form.booking_enabled" :disabled="!canEdit" />
                  <span class="field-note">{{ form.booking_enabled ? '已开启' : '已关闭' }}</span>
                </ElFormItem>
                <p class="form-hint">仅已排班的医生会出现在可预约日期中。</p>
                <ElFormItem label="提前放号">
                  <ElInputNumber v-model="form.release_days" :disabled="!canEdit" :min="0" :max="30" controls-position="right" />
                  <span class="field-note">天，每天</span>
                  <ElTimePicker v-model="form.release_time" :disabled="!canEdit" format="HH:mm" value-format="HH:mm" class="time-input" />
                  <span class="field-note">放号</span>
                </ElFormItem>
                <ElFormItem label="号源过期">
                  <span>就诊结束前</span>
                  <ElInputNumber v-model="form.expiry_minutes" :disabled="!canEdit" :min="0" :max="120" controls-position="right" />
                  <span class="field-note">分钟关闭预约/挂号</span>
                </ElFormItem>
                <ElFormItem label="现场签到">
                  <ElSwitch v-model="form.onsite_checkin" :disabled="!canEdit" />
                  <span class="field-note">{{ form.onsite_checkin ? '已开启' : '未开启' }}</span>
                </ElFormItem>
              </section>
              <section class="form-section">
                <h3>号源与收费</h3>
                <ElFormItem label="默认挂号费用">
                  <ElInputNumber v-model="form.registration_fee" :disabled="!canEdit" :min="0" :max="9999.99" :precision="2" :step="1" />
                  <span class="field-note">元</span>
                </ElFormItem>
                <div class="slot-limits">
                  <ElFormItem label="上午号源"><ElInputNumber v-model="form.morning_slots" :disabled="!canEdit" :min="1" :max="100" /></ElFormItem>
                  <ElFormItem label="下午号源"><ElInputNumber v-model="form.afternoon_slots" :disabled="!canEdit" :min="1" :max="100" /></ElFormItem>
                  <ElFormItem label="晚上号源"><ElInputNumber v-model="form.evening_slots" :disabled="!canEdit" :min="1" :max="100" /></ElFormItem>
                </div>
              </section>
              <ElButton v-if="canEdit" type="primary" :loading="saving" @click="save">保存</ElButton>
            </ElForm>
            <aside class="preview-panel" aria-label="预约界面预览">
              <h3>患者端预览</h3>
              <p>预约开放后，患者会看到已排班医生和可用号源。</p>
              <div class="preview-surface">
                <span class="preview-caption">{{ form.booking_mode === 'period' ? '按上午、下午、晚上预约' : `每 ${form.booking_interval} 分钟预约` }}</span>
                <div class="preview-screen">
                  <strong>{{ previewDate }}</strong>
                  <small>诊所 · 医生 · 门诊</small>
                  <div v-if="form.booking_enabled" class="preview-slots">
                    <div v-for="slot in previewSlots" :key="slot.label" class="preview-slot">
                      <span>{{ slot.label }}</span><small>号源 {{ slot.count }}</small>
                    </div>
                  </div>
                  <ElEmpty v-else description="预约暂未开放" :image-size="58" />
                  <div class="preview-actions"><span>取消</span><span>预约</span></div>
                </div>
              </div>
            </aside>
          </div>
        </div>
      </ElTabPane>
      <ElTabPane v-if="canViewSchedule" label="问诊排班" name="schedule" lazy>
        <EmployeeSchedule :slot-limits="form" :editable="canManageSchedule" />
      </ElTabPane>
      <ElTabPane v-if="canRequestSchedule" label="我的排班" name="mine" lazy>
        <MySchedule />
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { useWorkspaceStore } from '@/store/modules/workspace'
import { fetchClinicSettings, updateRegistrationSettings, type AppointmentSettings } from '@/api/clinic-settings'
import EmployeeSchedule from '@/views/employee/schedule/index.vue'
import MySchedule from '@/views/doctor/schedule/index.vue'

defineOptions({ name: 'AppointmentSettings' })
const workspace = useWorkspaceStore()
const route = useRoute()
const tabFromPath = (path: string) => path === '/system/consultation-settings' ? 'schedule' : path === '/system/my-schedule' ? 'mine' : 'rules'
const activeTab = ref(tabFromPath(route.path))
watch(() => route.path, (path) => { activeTab.value = tabFromPath(path) })
const loading = ref(false)
const loadError = ref(false)
const canEdit = ref(false)
const saving = ref(false)
const canViewSchedule = computed(() => workspace.type === 'clinic' || workspace.type === 'organization' || workspace.permissions.includes('EMPLOYEE_SCHEDULE'))
const canManageSchedule = computed(() =>
  (workspace.type === 'clinic' && (canEdit.value || workspace.permissions.includes('EMPLOYEE_SCHEDULE'))) ||
  (workspace.type === 'organization' && workspace.permissions.includes('EMPLOYEE_SCHEDULE'))
)
const canRequestSchedule = computed(() => workspace.type === 'clinic' && workspace.permissions.includes('DOCTOR_SCHEDULE'))
const form = reactive<AppointmentSettings>({
  registration_fee: 10, morning_slots: 8, afternoon_slots: 12, evening_slots: 6,
  booking_mode: 'period', booking_interval: 30, booking_enabled: true,
  release_days: 3, release_time: '23:00', expiry_minutes: 15,
  onsite_checkin: false, intake_fields: ['name', 'gender', 'age']
})
const previewDate = new Intl.DateTimeFormat('zh-CN', { month: '2-digit', day: '2-digit', weekday: 'short' }).format(new Date())
const previewSlots = computed(() => form.booking_mode === 'period'
  ? [
      { label: '上午', count: form.morning_slots },
      { label: '下午', count: form.afternoon_slots },
      { label: '晚上', count: form.evening_slots }
    ]
  : [
      { label: '08:00', count: form.morning_slots },
      { label: form.booking_interval === 60 ? '09:00' : `08:${String(form.booking_interval).padStart(2, '0')}`, count: form.morning_slots },
      { label: '14:00', count: form.afternoon_slots }
    ])

const load = async () => {
  loading.value = true
  loadError.value = false
  try {
    const result = await fetchClinicSettings()
    Object.assign(form, result.registration, { registration_fee: Number(result.registration.registration_fee) })
    form.intake_fields = Array.from(new Set(['name', 'gender', 'age', ...(result.registration.intake_fields || [])])) as AppointmentSettings['intake_fields']
    canEdit.value = result.can_edit
  } catch { loadError.value = true }
  finally { loading.value = false }
}
const save = async () => {
  saving.value = true
  try {
    const result = await updateRegistrationSettings({ ...form })
    Object.assign(form, result, { registration_fee: Number(result.registration_fee) })
    ElMessage.success('预约设置已保存')
  } finally { saving.value = false }
}
onMounted(load)
</script>

<style scoped lang="scss">
.appointment-settings-page { min-width: 0; height: auto; min-height: 100%; background: var(--el-bg-color); padding: 0 20px 24px; }
.settings-tabs { min-width: 0; }
.settings-tabs :deep(.el-tabs__header) {
  position: sticky;
  z-index: 2;
  top: 0;
  background: var(--el-bg-color);
}
.rules-content { min-height: 480px; }
.rules-main { display: grid; grid-template-columns: minmax(440px, 1fr) minmax(280px, 0.9fr); gap: 28px; }
.rules-form { min-width: 0; padding: 12px 24px 24px 0; border-right: 1px solid var(--el-border-color-lighter); }
.form-section { padding: 12px 0 20px; border-bottom: 1px solid var(--el-border-color-lighter); }
.form-section + .form-section { padding-top: 24px; }
h3, p { margin: 0; }
h3 { font-size: 14px; font-weight: 600; margin-bottom: 18px; }
.rules-form :deep(.el-form-item) { margin-bottom: 18px; }
.rules-form :deep(.el-input-number) { width: 118px; }
.rules-form :deep(.el-form-item__label) { color: var(--el-text-color-secondary); }
.rules-form :deep(.el-checkbox-group) { display: flex; flex-wrap: wrap; column-gap: 12px; }
.rules-form :deep(.el-radio-group) { display: flex; flex-wrap: wrap; column-gap: 16px; }
.interval-select { width: 142px; margin-left: 10px; }
.field-note { color: var(--el-text-color-secondary); margin: 0 10px; font-size: 13px; }
.time-input { width: 112px !important; }
.form-hint { color: var(--el-text-color-placeholder); font-size: 12px; margin: -10px 0 18px 126px; }
.slot-limits { display: flex; flex-wrap: wrap; column-gap: 16px; }
.slot-limits :deep(.el-form-item) { width: 245px; }
.rules-form > .el-button { margin-top: 22px; }
.preview-panel { min-width: 0; padding: 24px 0; }
.preview-panel > p { color: var(--el-text-color-secondary); font-size: 13px; line-height: 1.6; }
.preview-surface { width: min(100%, 320px); margin-top: 26px; padding: 16px; background: var(--el-fill-color-light); border-radius: 6px; }
.preview-caption { color: var(--el-text-color-secondary); font-size: 13px; }
.preview-screen { background: var(--el-bg-color); border-radius: 6px; margin-top: 12px; padding: 16px 12px 12px; display: flex; flex-direction: column; gap: 8px; }
.preview-screen strong { font-size: 13px; }.preview-screen > small { color: var(--el-text-color-placeholder); }
.preview-slots { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; margin: 8px 0; }
.preview-slot { min-width: 0; padding: 10px 4px; text-align: center; border: 1px solid var(--el-border-color-lighter); border-radius: 4px; display: flex; flex-direction: column; gap: 5px; font-size: 12px; }
.preview-slot small { color: var(--el-text-color-secondary); }
.preview-actions { display: flex; gap: 8px; }.preview-actions span { flex: 1; padding: 7px; border-radius: 20px; background: var(--el-fill-color-light); text-align: center; color: var(--el-text-color-secondary); font-size: 12px; }.preview-actions span:last-child { background: var(--el-color-primary-light-9); color: var(--el-color-primary); }
@media (max-width: 920px) { .rules-main { grid-template-columns: 1fr; gap: 0; }.rules-form { border-right: 0; padding-right: 0; }.preview-panel { border-top: 1px solid var(--el-border-color-lighter); } }
@media (max-width: 600px) { .appointment-settings-page { padding: 0 12px 20px; }.rules-form :deep(.el-form-item__label) { width: 100% !important; justify-content: flex-start; }.rules-form :deep(.el-form-item__content) { margin-left: 0 !important; }.form-hint { margin-left: 0; }.slot-limits :deep(.el-form-item) { width: 100%; } }
</style>
