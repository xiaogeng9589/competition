<template>
  <div class="appointment-settings-page art-full-height">
    <ElTabs v-model="activeTab" class="settings-tabs">
      <ElTabPane label="预约设置" name="rules">
        <div v-loading="loading" class="rules-content">
          <ElResult v-if="loadError" icon="error" title="设置加载失败">
            <template #extra><ElButton type="primary" @click="load">重新加载</ElButton></template>
          </ElResult>

          <div v-else class="rules-shell" :class="{ 'is-readonly': isFormDisabled }">
            <!-- 1. 预约模式 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:time-line" /></span>
                <div class="card-heading">
                  <h3>预约模式</h3>
                  <p>设置患者线上预约和前台挂号的号源时间颗粒度</p>
                </div>
              </header>

              <div class="mode-grid" role="radiogroup" aria-label="就诊时间预约模式">
                <button
                  type="button"
                  role="radio"
                  :aria-checked="form.booking_mode === 'period'"
                  :disabled="isFormDisabled"
                  class="mode-option"
                  :class="{ 'is-selected': form.booking_mode === 'period' }"
                  @click="selectBookingMode('period')"
                >
                  <div class="mode-option-top">
                    <div class="mode-title">
                      <ArtSvgIcon icon="ri:sun-cloudy-line" class="mode-svg" />
                      <strong>按时段预约</strong>
                    </div>
                    <span class="mode-radio-dot" aria-hidden="true" />
                  </div>
                  <p class="mode-desc">按上午、下午、晚上三个出诊时段开放号源，适合常规门诊快速挂号。</p>
                  <div class="mode-tags">
                    <span>上午</span>
                    <span>下午</span>
                    <span>晚上</span>
                  </div>
                </button>

                <div
                  role="radio"
                  :tabindex="isFormDisabled ? -1 : 0"
                  :aria-checked="form.booking_mode === 'interval'"
                  :aria-disabled="isFormDisabled"
                  class="mode-option"
                  :class="{
                    'is-selected': form.booking_mode === 'interval',
                    'is-disabled': isFormDisabled
                  }"
                  @click="selectBookingMode('interval')"
                  @keydown.enter.prevent="selectBookingMode('interval')"
                  @keydown.space.prevent="selectBookingMode('interval')"
                >
                  <div class="mode-option-top">
                    <div class="mode-title">
                      <ArtSvgIcon icon="ri:timer-2-line" class="mode-svg" />
                      <strong>按固定间隔精细预约</strong>
                    </div>
                    <span class="mode-radio-dot" aria-hidden="true" />
                  </div>
                  <p class="mode-desc">按固定时长切分可约时间点，有效错峰分流并减少现场候诊等待。</p>
                  <div class="interval-pills" @click.stop>
                    <button
                      v-for="opt in intervalOptions"
                      :key="opt.value"
                      type="button"
                      class="interval-pill"
                      :class="{
                        'is-active':
                          form.booking_mode === 'interval' && form.booking_interval === opt.value
                      }"
                      :disabled="isFormDisabled"
                      @click="selectInterval(opt.value)"
                    >
                      {{ opt.label }}
                    </button>
                  </div>
                </div>
              </div>
            </section>

            <!-- 2. 小程序 / 微诊所预约规则 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:calendar-check-line" /></span>
                <div class="card-heading">
                  <h3>小程序 / 微诊所预约</h3>
                  <p>控制患者端线上预约入口、每日放号策略与到院签到流程</p>
                </div>
              </header>

              <div class="switch-row">
                <div class="switch-info">
                  <strong>开启患者线上预约</strong>
                  <p>
                    仅已排班的医生会出现在患者预约页面，请先在问诊排班中安排出诊。
                    <ElButton
                      v-if="canViewSchedule"
                      link
                      type="primary"
                      class="schedule-jump-btn"
                      @click="activeTab = 'schedule'"
                    >
                      去安排排班
                    </ElButton>
                  </p>
                </div>
                <ElSwitch
                  v-model="form.booking_enabled"
                  :disabled="isFormDisabled"
                  aria-label="患者预约"
                />
              </div>

              <div class="rule-grid">
                <div class="rule-box">
                  <span class="rule-label">放号时间</span>
                  <div class="inline-fields">
                    <span>提前</span>
                    <ElInputNumber
                      v-model="form.release_days"
                      :min="0"
                      :max="30"
                      :controls="false"
                      :disabled="isFormDisabled"
                      aria-label="提前放号天数"
                    />
                    <span>天，每天</span>
                    <ElTimePicker
                      v-model="form.release_time"
                      :clearable="false"
                      value-format="HH:mm"
                      format="HH:mm"
                      :disabled="isFormDisabled"
                      aria-label="每日放号时间"
                    />
                    <span>放号</span>
                  </div>
                </div>

                <div class="rule-box">
                  <span class="rule-label">号源过期</span>
                  <div class="inline-fields">
                    <span>就诊结束前</span>
                    <ElInputNumber
                      v-model="form.expiry_minutes"
                      :min="0"
                      :max="120"
                      :controls="false"
                      :disabled="isFormDisabled"
                      aria-label="预约截止分钟数"
                    />
                    <span>分钟关闭预约 / 挂号</span>
                  </div>
                </div>
              </div>

              <div class="switch-row switch-row--bottom">
                <div class="switch-info">
                  <strong>开启现场签到</strong>
                  <p>患者到院后需在小程序或前台完成签到确认，再进入医生候诊队列。</p>
                </div>
                <ElSwitch
                  v-model="form.onsite_checkin"
                  :disabled="isFormDisabled"
                  aria-label="现场签到"
                />
              </div>
            </section>

            <!-- 3. 新建患者建档字段 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:user-add-line" /></span>
                <div class="card-heading">
                  <h3>小程序 / 微诊所新建患者字段</h3>
                  <p>配置患者首次线上建档时需提交的基础信息与补充字段</p>
                </div>
              </header>

              <div class="fields-group">
                <div class="fields-row">
                  <span class="fields-label">默认必填</span>
                  <div class="field-chips">
                    <span v-for="item in requiredFieldOptions" :key="item.value" class="field-chip is-locked">
                      <ArtSvgIcon icon="ri:lock-line" class="chip-icon" />
                      {{ item.label }}
                    </span>
                  </div>
                </div>

                <div class="fields-row">
                  <span class="fields-label">可选采集</span>
                  <div class="field-chips">
                    <button
                      v-for="item in optionalFieldOptions"
                      :key="item.value"
                      type="button"
                      class="field-chip is-toggle"
                      :class="{ 'is-checked': isFieldSelected(item.value) }"
                      :disabled="isFormDisabled"
                      :aria-pressed="isFieldSelected(item.value)"
                      @click="toggleOptionalField(item.value)"
                    >
                      <ArtSvgIcon
                        :icon="isFieldSelected(item.value) ? 'ri:checkbox-circle-fill' : 'ri:add-circle-line'"
                        class="chip-icon"
                      />
                      {{ item.label }}
                    </button>
                  </div>
                </div>
              </div>
            </section>

            <footer v-if="canEdit" class="save-bar">
              <span class="save-hint">保存后将立即同步至患者端小程序与挂号工作台</span>
              <ElButton
                type="primary"
                :loading="saving"
                :disabled="loading"
                @click="save"
              >
                保存设置
              </ElButton>
            </footer>
          </div>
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
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    fetchClinicSettings,
    updateRegistrationSettings,
    type AppointmentOptions
  } from '@/api/clinic-settings'
  import EmployeeSchedule from '@/views/employee/schedule/index.vue'

  defineOptions({ name: 'AppointmentSettings' })

  const intervalOptions = [
    { value: 15, label: '每 15 分钟' },
    { value: 30, label: '每半小时' },
    { value: 60, label: '每小时' }
  ] as const

  const requiredFieldOptions = [
    { value: 'name', label: '姓名' },
    { value: 'gender', label: '性别' },
    { value: 'age', label: '年龄 / 生日' }
  ] as const

  const optionalFieldOptions = [
    { value: 'address', label: '家庭住址' },
    { value: 'id_card', label: '身份证号' }
  ] as const

  const workspace = useWorkspaceStore()
  const route = useRoute()
  const router = useRouter()
  const tabFromPath = (path: string) =>
    path === '/system/consultation-settings' || route.query.section === 'schedule' ? 'schedule' : 'rules'
  const activeTab = ref(tabFromPath(route.path))
  watch(
    () => [route.path, route.query.section],
    () => {
      activeTab.value = tabFromPath(route.path)
    }
  )

  watch(activeTab, (tab) => {
    if (!workspace.isClinicManager || route.path !== '/system/appointment-settings') return
    if (tab === tabFromPath(route.path)) return
    void router.replace({ path: route.path, query: { ...route.query, section: tab === 'schedule' ? 'schedule' : undefined } })
  })

  const loading = ref(false)
  const loadError = ref(false)
  const canEdit = ref(false)
  const saving = ref(false)
  const isFormDisabled = computed(() => !canEdit.value || loading.value || saving.value)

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

  const selectBookingMode = (mode: AppointmentOptions['booking_mode']) => {
    if (isFormDisabled.value) return
    form.booking_mode = mode
  }

  const selectInterval = (value: AppointmentOptions['booking_interval']) => {
    if (isFormDisabled.value) return
    form.booking_mode = 'interval'
    form.booking_interval = value
  }

  const isFieldSelected = (field: 'address' | 'id_card') => form.intake_fields.includes(field)

  const toggleOptionalField = (field: 'address' | 'id_card') => {
    if (isFormDisabled.value) return
    const next = new Set(form.intake_fields)
    if (next.has(field)) {
      next.delete(field)
    } else {
      next.add(field)
    }
    form.intake_fields = Array.from(
      new Set(['name', 'gender', 'age', ...next])
    ) as AppointmentOptions['intake_fields']
  }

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
    background: transparent;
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
    padding: 0 24px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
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
    padding: 26px 28px 32px;
  }

  .settings-tabs :deep(.employee-schedule-page) {
    padding: 0 20px 24px;
  }

  .rules-shell {
    display: flex;
    flex-direction: column;
    gap: 30px;
    min-width: 0;
    max-width: 880px;
  }

  .setting-card {
    padding: 0;
    background: transparent;
    border: 0;
    box-shadow: none;
  }

  .card-header {
    display: flex;
    gap: 12px;
    align-items: center;
    padding-bottom: 0;
    margin-bottom: 14px;
    border-bottom: 0;
  }

  .card-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 32px;
    height: 32px;
    font-size: 16px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border: 0;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .card-heading {
    min-width: 0;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      line-height: 1.35;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 2px 0 0;
      font-size: 12px;
      line-height: 1.5;
      color: var(--el-text-color-secondary);
    }
  }

  /* 1. 预约模式双卡片选择器 */
  .mode-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }

  .mode-option {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 16px 18px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border: 1px solid transparent;
    border-radius: calc(var(--custom-radius) / 2 + 4px);
    outline: none;
    transition:
      background-color 0.2s ease,
      border-color 0.2s ease,
      box-shadow 0.2s ease;

    &:hover:not(:disabled, .is-disabled) {
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &:focus-visible {
      box-shadow: 0 0 0 2px color-mix(in srgb, var(--el-color-primary) 42%, transparent);
    }

    &.is-selected {
      background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 55%, transparent);
      box-shadow: 0 6px 18px color-mix(in srgb, var(--el-color-primary) 12%, transparent);

      .mode-radio-dot {
        border-color: var(--el-color-primary);

        &::after {
          transform: scale(1);
        }
      }

      .mode-svg {
        color: var(--el-color-primary);
      }
    }

    &:disabled,
    &.is-disabled {
      cursor: not-allowed;
      opacity: 0.65;
    }
  }

  .mode-option-top {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .mode-title {
    display: flex;
    gap: 8px;
    align-items: center;

    strong {
      font-size: 14px;
      font-weight: 600;
    }
  }

  .mode-svg {
    font-size: 18px;
    color: var(--el-text-color-secondary);
    transition: color 0.2s ease;
  }

  .mode-radio-dot {
    position: relative;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 18px;
    height: 18px;
    border: 1.5px solid var(--el-border-color);
    border-radius: 50%;
    transition: border-color 0.2s ease;

    &::after {
      width: 9px;
      height: 9px;
      content: '';
      background: var(--el-color-primary);
      border-radius: 50%;
      transition: transform 0.2s cubic-bezier(0.34, 1.4, 0.64, 1);
      transform: scale(0);
    }
  }

  .mode-desc {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .mode-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding-top: 4px;
    margin-top: auto;

    span {
      padding: 4px 10px;
      font-size: 12px;
      color: var(--el-text-color-secondary);
      background: color-mix(in srgb, var(--el-color-primary) 9%, transparent);
      border-radius: 999px;
    }
  }

  .interval-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding-top: 4px;
    margin-top: auto;
  }

  .interval-pill {
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border: 0;
    border-radius: 999px;
    outline: none;
    transition:
      background-color 0.18s ease,
      color 0.18s ease;

    &:hover:not(:disabled, .is-active) {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    }

    &.is-active {
      color: #fff;
      background: var(--el-color-primary);
      box-shadow: 0 3px 10px color-mix(in srgb, var(--el-color-primary) 28%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  /* 2. 预约规则开关与双栏参数（去框去横线，用柔底和间距区分） */
  .switch-row {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    &.switch-row--bottom {
      margin-top: 10px;
    }
  }

  .switch-info {
    min-width: 0;

    strong {
      display: block;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 3px 0 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--el-text-color-secondary);
    }
  }

  .schedule-jump-btn {
    height: auto;
    padding: 0;
    margin-left: 4px;
    font-size: 12px;
    vertical-align: baseline;
  }

  .rule-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 10px;
  }

  .rule-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border: 0;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .rule-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .inline-fields {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  .inline-fields :deep(.el-input-number) {
    width: 68px;
  }

  .inline-fields :deep(.el-date-editor) {
    width: 108px;
  }

  /* 3. 新建患者字段芯片 */
  .fields-group {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .fields-row {
    display: flex;
    gap: 14px;
    align-items: center;
  }

  .fields-label {
    flex-shrink: 0;
    width: 68px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .field-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .field-chip {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 7px 14px;
    font-size: 13px;
    font-weight: 500;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.18s ease,
      border-color 0.18s ease,
      color 0.18s ease;

    .chip-icon {
      font-size: 15px;
    }

    &.is-locked {
      color: var(--el-text-color-secondary);
      background: color-mix(in srgb, var(--el-border-color) 22%, transparent);
      border: 1px solid transparent;
    }

    &.is-toggle {
      color: var(--el-text-color-regular);
      cursor: pointer;
      background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
      border: 1px solid transparent;

      &:hover:not(:disabled) {
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
      }

      &.is-checked {
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 17%, transparent);
        border-color: color-mix(in srgb, var(--el-color-primary) 45%, transparent);
      }

      &:disabled {
        cursor: not-allowed;
        opacity: 0.6;
      }
    }
  }

  /* 底部保存栏 */
  .save-bar {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding-top: 4px;
  }

  .save-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 820px) {
    .mode-grid,
    .rule-grid {
      grid-template-columns: 1fr;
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
      padding: 18px 12px 24px;
    }

    .setting-card {
      padding: 16px;
    }

    .fields-row {
      flex-direction: column;
      gap: 8px;
      align-items: flex-start;
    }

    .save-bar {
      flex-direction: column;
      align-items: flex-start;
    }
  }
</style>
