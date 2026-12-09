<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import dayjs from 'dayjs'
  import { ElMessage } from 'element-plus'
  import {
    fetchFollowUps,
    createFollowUp,
    completeFollowUp,
    type FollowUpPlan,
    type FollowUpInput
  } from '@/api/patient-follow-up'

  const props = defineProps<{
    patientId: number
    patientName: string
    canEdit: boolean
    demo: boolean
  }>()
  const plans = ref<FollowUpPlan[]>([])
  const loading = ref(false)
  const failed = ref(false)
  const saving = ref(false)
  const dialogVisible = ref(false)
  const completing = ref<FollowUpPlan>()
  const result = ref('')
  const form = ref<FollowUpInput>(emptyForm())
  const pendingCount = computed(() => plans.value.filter((p) => p.status === 'pending').length)
  let requestId = 0
  let ownerId = 0

  function emptyForm(): FollowUpInput {
    return { title: '', scheduled_date: dayjs().format('YYYY-MM-DD'), method: '电话', content: '' }
  }

  async function load() {
    const id = ++requestId
    const patientId = props.patientId
    plans.value = []
    failed.value = false
    loading.value = !props.demo
    if (props.demo) return
    try {
      const response = await fetchFollowUps(patientId)
      if (id === requestId) plans.value = response.list
    } catch {
      if (id === requestId) failed.value = true
    } finally {
      if (id === requestId) loading.value = false
    }
  }

  watch(
    () => [props.patientId, props.demo],
    () => {
      dialogVisible.value = false
      load()
    },
    { immediate: true }
  )

  function open(plan?: FollowUpPlan) {
    ownerId = props.patientId
    completing.value = plan
    form.value = emptyForm()
    result.value = ''
    dialogVisible.value = true
  }

  async function save() {
    if (saving.value) return
    if (
      completing.value
        ? !result.value.trim()
        : !form.value.title.trim() || !form.value.scheduled_date || !form.value.content.trim()
    ) {
      ElMessage.warning(completing.value ? '请填写随访结果' : '请填写计划名称、日期和随访内容')
      return
    }
    saving.value = true
    try {
      const patientId = ownerId
      const response = completing.value
        ? await completeFollowUp(patientId, completing.value.id, result.value.trim())
        : await createFollowUp(patientId, {
            ...form.value,
            title: form.value.title.trim(),
            content: form.value.content.trim()
          })
      if (patientId === props.patientId) {
        failed.value = false
        const rest = plans.value.filter((p) => p.id !== response.plan.id)
        plans.value = [...rest, response.plan].sort(
          (a, b) =>
            Number(a.status === 'completed') - Number(b.status === 'completed') ||
            a.scheduled_date.localeCompare(b.scheduled_date) ||
            a.id - b.id
        )
        dialogVisible.value = false
      }
      ElMessage.success(completing.value ? '随访已完成' : '随访计划已创建')
    } catch {
      // 保留输入，接口层展示失败原因。
    } finally {
      saving.value = false
    }
  }

  function disabledDate(date: Date) {
    return dayjs(date).startOf('day').isBefore(dayjs().startOf('day'))
  }

  function status(plan: FollowUpPlan) {
    if (plan.status === 'completed') return '已完成'
    return plan.scheduled_date < dayjs().format('YYYY-MM-DD') ? '已逾期' : '待随访'
  }
</script>

<template>
  <div class="follow-panel" v-loading="loading">
    <div class="follow-toolbar">
      <span
        >待随访 <strong>{{ pendingCount }}</strong></span
      >
      <ElButton
        v-if="canEdit && !demo"
        type="primary"
        size="small"
        :disabled="saving"
        @click="open()"
        >新增计划</ElButton
      >
    </div>
    <ElScrollbar class="follow-scroll">
      <div class="follow-list">
        <template v-if="failed">
          <ElEmpty description="随访计划加载失败" :image-size="50" />
          <ElButton type="primary" link @click="load">重试</ElButton>
        </template>
        <ElEmpty
          v-else-if="!loading && !plans.length"
          description="暂无随访计划"
          :image-size="50"
        />
        <article v-for="plan in plans" :key="plan.id" class="follow-card">
          <div class="plan-meta">
            <time>{{ plan.scheduled_date }}</time>
            <ElTag
              size="small"
              :type="
                plan.status === 'completed'
                  ? 'success'
                  : status(plan) === '已逾期'
                    ? 'danger'
                    : 'warning'
              "
              >{{ status(plan) }}</ElTag
            >
          </div>
          <h4>{{ plan.title }}</h4>
          <span class="method">{{ plan.method }}随访</span>
          <p>{{ plan.content }}</p>
          <div v-if="plan.status === 'completed'" class="follow-result">
            <span>随访结果</span>
            <p>{{ plan.result }}</p>
            <time>完成于 {{ dayjs(plan.completed_at).format('YYYY-MM-DD HH:mm') }}</time>
          </div>
          <ElButton
            v-else-if="canEdit && !demo"
            type="primary"
            link
            :disabled="saving"
            @click="open(plan)"
            >登记随访</ElButton
          >
        </article>
      </div>
    </ElScrollbar>
    <ElDialog
      v-model="dialogVisible"
      :title="completing ? '登记随访结果' : '新增随访计划'"
      width="min(480px, 92vw)"
      append-to-body
      align-center
      :close-on-click-modal="!saving"
      :close-on-press-escape="!saving"
      :show-close="!saving"
    >
      <ElScrollbar max-height="calc(85dvh - 170px)">
        <p class="dialog-patient">患者：{{ patientName }}</p>
        <ElForm label-position="top" @submit.prevent="save">
          <template v-if="!completing">
            <ElFormItem label="计划名称" required
              ><ElInput v-model="form.title" maxlength="100" placeholder="例如：诊后情况回访"
            /></ElFormItem>
            <ElFormItem label="计划日期" required
              ><ElDatePicker
                v-model="form.scheduled_date"
                type="date"
                value-format="YYYY-MM-DD"
                :disabled-date="disabledDate"
            /></ElFormItem>
            <ElFormItem label="随访方式" required
              ><ElRadioGroup v-model="form.method"
                ><ElRadioButton
                  v-for="method in ['电话', '线上', '到院']"
                  :key="method"
                  :value="method"
                  >{{ method }}</ElRadioButton
                ></ElRadioGroup
              ></ElFormItem
            >
            <ElFormItem label="随访内容" required
              ><ElInput
                v-model="form.content"
                type="textarea"
                :rows="4"
                maxlength="2000"
                show-word-limit
                placeholder="填写本次需要了解或确认的事项"
            /></ElFormItem>
          </template>
          <template v-else>
            <p class="dialog-plan">{{ completing.title }} · {{ completing.method }}</p>
            <ElFormItem label="随访结果" required
              ><ElInput
                v-model="result"
                type="textarea"
                :rows="5"
                maxlength="2000"
                show-word-limit
                placeholder="记录实际沟通情况和患者反馈"
            /></ElFormItem>
          </template>
        </ElForm>
      </ElScrollbar>
      <template #footer>
        <ElButton :disabled="saving" @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="save">{{
          completing ? '保存并完成' : '创建计划'
        }}</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<style scoped lang="scss">
  .follow-panel {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
  }

  .follow-toolbar {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 14px 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);

    strong {
      margin-left: 4px;
      color: var(--el-color-primary);
    }
  }

  .follow-scroll {
    flex: 1;
    min-height: 0;
  }

  .follow-list {
    display: grid;
    gap: 12px;
    padding: 0 12px 12px;
  }

  .follow-card {
    min-width: 0;
    padding: 14px;
    overflow-wrap: anywhere;
    background: var(--el-fill-color-light);
    border-radius: 8px;

    h4 {
      margin: 12px 0 6px;
      font-size: 14px;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 10px 0;
      font-size: 12px;
      line-height: 1.7;
      color: var(--el-text-color-regular);
      white-space: pre-wrap;
    }
  }

  .plan-meta {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .method,
  .follow-result {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .follow-result {
    padding: 12px;
    background: var(--el-bg-color);
    border-radius: 6px;

    time {
      font-size: 11px;
    }
  }

  .dialog-patient,
  .dialog-plan {
    margin: 0 0 16px;
    color: var(--el-text-color-regular);
  }
</style>
