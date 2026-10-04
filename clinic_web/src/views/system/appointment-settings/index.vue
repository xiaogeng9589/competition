<template>
  <div class="appointment-settings-page art-full-height">
    <ElTabs v-model="activeTab" class="settings-tabs">
      <ElTabPane label="预约设置" name="rules">
        <div v-loading="loading" class="rules-content">
          <ElResult v-if="loadError" icon="error" title="设置加载失败">
            <template #extra><ElButton type="primary" @click="load">重新加载</ElButton></template>
          </ElResult>
          <template v-else>
            <ElForm
              label-position="left"
              label-width="120px"
              class="rules-form"
              :disabled="!canEdit || loading || saving"
            >
              <section class="divider-section">
                <ElDivider content-position="left" class="section-divider"
                  ><h3>预约模式</h3></ElDivider
                >
                <ElFormItem label="就诊时间">
                  <ElRadioGroup v-model="form.booking_mode" class="booking-modes">
                    <ElRadio value="period">按上午、下午、晚上预约</ElRadio>
                    <div class="interval-option"
                      ><ElRadio value="interval">按每</ElRadio
                      ><ElSelect
                        v-model="form.booking_interval"
                        :disabled="form.booking_mode !== 'interval'"
                        class="interval-select"
                        aria-label="预约时间间隔"
                        ><ElOption :value="15" label="每 15 分钟" /><ElOption
                          :value="30"
                          label="每半小时" /><ElOption :value="60" label="每小时" /></ElSelect
                      ><span>预约</span></div
                    >
                  </ElRadioGroup>
                </ElFormItem>
              </section>
              <section class="divider-section">
                <ElDivider content-position="left" class="section-divider"
                  ><h3>小程序/微诊所设置</h3></ElDivider
                >
                <ElFormItem label="新建患者字段">
                  <ElCheckboxGroup v-model="form.intake_fields" class="intake-fields"
                    ><ElCheckbox value="name" disabled>姓名</ElCheckbox
                    ><ElCheckbox value="gender" disabled>性别</ElCheckbox
                    ><ElCheckbox value="age" disabled>年龄/生日</ElCheckbox
                    ><ElCheckbox value="address">家庭住址</ElCheckbox
                    ><ElCheckbox value="id_card">身份证号</ElCheckbox></ElCheckboxGroup
                  >
                </ElFormItem>
              </section>
              <section class="divider-section">
                <ElDivider content-position="left" class="section-divider"
                  ><h3>小程序/微诊所预约</h3></ElDivider
                >
                <ElFormItem label="患者预约"
                  ><ElCheckbox v-model="form.booking_enabled" aria-label="患者预约"
                    >开启</ElCheckbox
                  ></ElFormItem
                >

                <p class="booking-note"
                  >仅已排班的医生会出现在患者预约页面，请先在问诊排班中安排出诊。</p
                >
                <ElFormItem label="放号时间"
                  ><div class="inline-fields"
                    ><span>提前</span
                    ><ElInputNumber
                      v-model="form.release_days"
                      :min="0"
                      :max="30"
                      :controls="false"
                      aria-label="提前放号天数"
                    /><span>天，每天</span
                    ><ElTimePicker
                      v-model="form.release_time"
                      :clearable="false"
                      value-format="HH:mm"
                      format="HH:mm"
                      aria-label="每日放号时间"
                    /><span>放号</span></div
                  ></ElFormItem
                >
                <ElFormItem label="号源过期"
                  ><div class="inline-fields"
                    ><span>就诊结束前</span
                    ><ElInputNumber
                      v-model="form.expiry_minutes"
                      :min="0"
                      :max="120"
                      :controls="false"
                      aria-label="预约截止分钟数"
                    /><span>分钟关闭预约/挂号</span></div
                  ></ElFormItem
                >
                <ElFormItem label="现场签到"
                  ><ElCheckbox v-model="form.onsite_checkin" aria-label="现场签到"
                    >开启</ElCheckbox
                  ></ElFormItem
                >
              </section>
              <div class="save-bar">
                <ElButton
                  v-if="canEdit"
                  type="primary"
                  :loading="saving"
                  :disabled="loading"
                  @click="save"
                  >保存</ElButton
                >
              </div>
            </ElForm>
          </template>
        </div>
      </ElTabPane>
      <ElTabPane v-if="canViewSchedule" label="问诊排班" name="schedule" lazy>
        <EmployeeSchedule :editable="canManageSchedule" />
      </ElTabPane>
    </ElTabs>
  </div>
</template>
<script setup lang="ts">
  import { computed, onMounted, reactive, ref, watch } from 'vue'
  import { useRoute } from 'vue-router'
  import { ElMessage } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    fetchClinicSettings,
    updateRegistrationSettings,
    type AppointmentOptions
  } from '@/api/clinic-settings'
  import EmployeeSchedule from '@/views/employee/schedule/index.vue'

  defineOptions({ name: 'AppointmentSettings' })
  const workspace = useWorkspaceStore()
  const route = useRoute()
  const tabFromPath = (path: string) =>
    path === '/system/consultation-settings' ? 'schedule' : 'rules'
  const activeTab = ref(tabFromPath(route.path))
  watch(
    () => route.path,
    (path) => {
      activeTab.value = tabFromPath(path)
    }
  )
  const loading = ref(false)
  const loadError = ref(false)
  const canEdit = ref(false)
  const saving = ref(false)
  const canViewSchedule = computed(
    () =>
      workspace.type === 'clinic' ||
      workspace.type === 'organization' ||
      workspace.permissions.includes('EMPLOYEE_SCHEDULE')
  )
  const canManageSchedule = computed(
    () =>
      (workspace.type === 'clinic' &&
        (canEdit.value || workspace.permissions.includes('EMPLOYEE_SCHEDULE'))) ||
      (workspace.type === 'organization' && workspace.permissions.includes('EMPLOYEE_SCHEDULE'))
  )
  const form = reactive<AppointmentOptions>({
    booking_mode: 'period',
    booking_interval: 30,
    booking_enabled: true,
    release_days: 3,
    release_time: '23:00',
    expiry_minutes: 15,
    onsite_checkin: false,
    intake_fields: ['name', 'gender', 'age']
  })
  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      const result = await fetchClinicSettings()
      for (const key of Object.keys(form) as Array<keyof AppointmentOptions>) {
        Object.assign(form, { [key]: result.registration[key] })
      }
      form.intake_fields = Array.from(
        new Set(['name', 'gender', 'age', ...(result.registration.intake_fields || [])])
      ) as AppointmentOptions['intake_fields']
      canEdit.value = result.can_edit
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  const save = async () => {
    saving.value = true
    try {
      const result = await updateRegistrationSettings({ ...form })
      for (const key of Object.keys(form) as Array<keyof AppointmentOptions>) {
        Object.assign(form, { [key]: result[key] })
      }
      ElMessage.success('预约设置已保存')
    } finally {
      saving.value = false
    }
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .appointment-settings-page {
    height: auto;
    min-height: 100%;
    background: var(--el-bg-color);
  }
  .settings-tabs {
    min-width: 0;
  }
  .settings-tabs :deep(> .el-tabs__header .el-tabs__item) {
    height: 47px;
    padding: 14px 0 12px;
    font-size: 14px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }
  .settings-tabs :deep(> .el-tabs__header .el-tabs__item.is-active) {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .settings-tabs :deep(> .el-tabs__header) {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: 0 20px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
    background: var(--el-bg-color);
  }
  .settings-tabs :deep(> .el-tabs__header .el-tabs__nav) {
    display: flex;
    gap: 24px;
  }
  .settings-tabs :deep(> .el-tabs__header .el-tabs__nav-wrap::after) {
    display: none;
  }
  .settings-tabs :deep(> .el-tabs__header .el-tabs__active-bar) {
    height: 3px;
    border-radius: 2px;
  }
  .rules-content {
    min-height: 480px;
    padding: 28px 20px 24px;
  }
  .settings-tabs :deep(.employee-schedule-page) {
    padding: 0 20px 24px;
  }
  .rules-form {
    max-width: 640px;
    min-width: 0;
  }
  .divider-section {
    min-width: 0;
    padding: 8px 0 20px;
  }
  .section-divider {
    margin: 12px 0 24px;
    h3 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }
  .booking-modes {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
  }
  .interval-option,
  .inline-fields {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .interval-option :deep(.el-radio) {
    margin-right: 0;
  }
  .interval-select {
    width: 125px;
  }
  .intake-fields {
    display: flex;
    flex-wrap: wrap;
    gap: 0 14px;
  }
  .intake-fields :deep(.el-checkbox) {
    margin-right: 0;
  }
  .booking-note {
    margin: 0 0 24px 120px;
    font-size: 12px;
    line-height: 1.7;
    color: var(--el-text-color-secondary);
  }
  .inline-fields :deep(.el-input-number) {
    width: 70px;
  }
  .inline-fields :deep(.el-date-editor) {
    width: 110px;
  }
  .rules-form :deep(.el-form-item) {
    min-width: 0;
    margin-bottom: 18px;
  }
  .rules-form :deep(.el-form-item__label) {
    justify-content: flex-start;
    color: var(--el-text-color-secondary);
  }
  .rules-form :deep(.el-form-item__content) {
    min-width: 0;
  }
  .save-bar {
    padding-top: 24px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  @media (width <= 600px) {
    .rules-form :deep(.el-form-item) {
      display: block;
    }
    .rules-form :deep(.el-form-item__label) {
      width: auto !important;
      margin-bottom: 8px;
    }
    .rules-form :deep(.el-form-item__content) {
      margin-left: 0 !important;
    }
    .booking-modes :deep(.el-radio__label) {
      white-space: normal;
    }
    .booking-note {
      margin-left: 0;
    }
  }
  @media (width <= 700px) {
    .settings-tabs :deep(> .el-tabs__header) {
      padding: 0 12px;
    }
    .settings-tabs :deep(> .el-tabs__header .el-tabs__nav) {
      gap: 16px;
    }
    .rules-content,
    .settings-tabs :deep(.employee-schedule-page) {
      padding: 20px 12px 24px;
    }
  }
</style>
