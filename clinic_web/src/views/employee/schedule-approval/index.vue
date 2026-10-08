<template>
  <div class="approval-page art-full-height">
    <ElCard shadow="never">
      <div class="heading"
        ><h2>排班审批</h2><ElButton :icon="Refresh" @click="load">刷新</ElButton></div
      >
      <ElTabs v-model="status" @tab-change="load">
        <ElTabPane label="待审批" name="pending" />
        <ElTabPane label="已通过" name="approved" />
        <ElTabPane label="已驳回" name="rejected" />
      </ElTabs>
      <ElTable v-loading="loading" :data="rows" empty-text="暂无排班申请">
        <ElTableColumn label="医生" min-width="110"
          ><template #default="{ row }">{{
            row.doctor_name || row.doctor_username
          }}</template></ElTableColumn
        >
        <ElTableColumn prop="schedule_date" label="日期" min-width="120" />
        <ElTableColumn label="安排" min-width="95"
          ><template #default="{ row }"
            ><ElTag :type="row.status === 1 ? 'success' : 'info'">{{
              row.status === 1 ? '出诊' : '停诊'
            }}</ElTag></template
          ></ElTableColumn
        >
        <ElTableColumn label="时段" min-width="245"
          ><template #default="{ row }">{{ slots(row) }}</template></ElTableColumn
        >
        <ElTableColumn prop="remark" label="申请备注" min-width="130" show-overflow-tooltip />
        <ElTableColumn prop="review_note" label="审批意见" min-width="130" show-overflow-tooltip />
        <ElTableColumn prop="created_at" label="提交时间" min-width="165" />
        <ElTableColumn v-if="status === 'pending'" label="操作" fixed="right" min-width="155">
          <template #default="{ row }"
            ><ElButton link type="primary" @click="review(row, 'approved')">通过</ElButton
            ><ElButton link type="danger" @click="review(row, 'rejected')">驳回</ElButton></template
          >
        </ElTableColumn>
      </ElTable>
    </ElCard>
    <ElDialog
      v-model="visible"
      :title="decision === 'approved' ? '确认通过排班' : '驳回排班申请'"
      width="460px"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><p
          >{{ selected?.doctor_name || selected?.doctor_username }} ·
          {{ selected?.schedule_date }} · {{ selected?.status === 1 ? slots(selected) : '停诊' }}</p
        >
        <ElInput
          v-model="note"
          type="textarea"
          :rows="3"
          maxlength="255"
          show-word-limit
          placeholder="审批意见（选填）"
      /></ElScrollbar>
      <template #footer
        ><ElButton @click="visible = false">取消</ElButton
        ><ElButton
          :type="decision === 'approved' ? 'primary' : 'danger'"
          :loading="saving"
          @click="confirm"
          >确认</ElButton
        ></template
      >
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { onMounted, ref } from 'vue'
  import { Refresh } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import {
    fetchScheduleApprovals,
    reviewScheduleRequest,
    type ScheduleRequest
  } from '@/api/doctor-schedule'

  const status = ref<ScheduleRequest['review_status']>('pending')
  const rows = ref<ScheduleRequest[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const visible = ref(false)
  const selected = ref<ScheduleRequest | null>(null)
  const decision = ref<'approved' | 'rejected'>('approved')
  const note = ref('')
  const periods = [
    { key: 'am', label: '上午' },
    { key: 'pm', label: '下午' },
    { key: 'night', label: '夜间' }
  ] as const
  const slots = (row: ScheduleRequest) =>
    row.status === 3
      ? '停诊'
      : periods
          .filter((p) => row[`${p.key}_start`])
          .map(
            (p) =>
              `${p.label} ${row[`${p.key}_start`]?.slice(0, 5)}-${row[`${p.key}_end`]?.slice(0, 5)}`
          )
          .join(' / ') || '无'
  const load = async () => {
    loading.value = true
    try {
      rows.value = (await fetchScheduleApprovals(status.value)).list || []
    } finally {
      loading.value = false
    }
  }
  const review = (row: ScheduleRequest, value: 'approved' | 'rejected') => {
    selected.value = row
    decision.value = value
    note.value = ''
    visible.value = true
  }
  const confirm = async () => {
    if (!selected.value) return
    saving.value = true
    try {
      await reviewScheduleRequest(selected.value.id, decision.value, note.value)
      ElMessage.success('审批完成')
      visible.value = false
      await load()
    } finally {
      saving.value = false
    }
  }
  onMounted(load)
</script>

<style scoped>
  .approval-page {
    padding: 0;
  }
  .heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .heading h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
  }
</style>
