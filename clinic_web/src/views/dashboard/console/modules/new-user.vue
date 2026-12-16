<template>
  <div class="queue-card art-card">
    <div class="panel-header">
      <div class="panel-title">
        <h4>{{ queue.is_today ? '今日就诊队列' : '最近挂号记录' }}</h4>
        <p>{{
          queue.is_today
            ? `展示今日最新 ${queue.items.length} 条挂号与候诊状态`
            : '今日暂无新增挂号，展示近期真实挂号记录'
        }}</p>
      </div>
      <div class="panel-actions">
        <ElButton link type="primary" size="small" @click="router.push('/outpatient/manage')">
          前往门诊 ›
        </ElButton>
      </div>
    </div>

    <div class="queue-body">
      <ElTable
        v-if="queue.items.length"
        :data="queue.items"
        size="small"
        height="100%"
        class="queue-table"
        @row-click="openOutpatient"
      >
        <ElTableColumn prop="queue_no" label="号序" width="108" show-overflow-tooltip>
          <template #default="{ row }">
            <span class="queue-no">{{ row.queue_no }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="患者" min-width="124">
          <template #default="{ row }">
            <div class="patient-cell">
              <strong>{{ row.patient_name }}</strong>
              <span>{{ genderLabel(row.gender) }} · {{ row.age_label }}</span>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="接诊医生 / 科室" min-width="124">
          <template #default="{ row }">
            <div class="doctor-cell">
              <span>{{ row.doctor_name }}</span>
              <small>{{ row.dept_name }}</small>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="来源" width="76">
          <template #default="{ row }">
            <span class="source-text">
              {{ row.register_type === 'appointment' ? '小程序' : '现场' }}
            </span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="状态" width="88" align="right">
          <template #default="{ row }">
            <span class="status-cell" :class="statusToneClass(row.status)">
              <span class="status-dot" aria-hidden="true" />
              <span>{{ row.status_label }}</span>
            </span>
          </template>
        </ElTableColumn>
      </ElTable>
      <ElEmpty v-else :image-size="68" description="暂无挂号与就诊记录" />
    </div>
  </div>
</template>

<script setup lang="ts">
  import { useRouter } from 'vue-router'
  import type { DashboardQueueItem } from '@/api/dashboard'

  defineProps<{
    queue: {
      is_today: boolean
      items: DashboardQueueItem[]
    }
  }>()

  const router = useRouter()

  const genderLabel = (gender: number) => (gender === 1 ? '男' : gender === 2 ? '女' : '未知')

  const statusToneClass = (status: number) => {
    if (status === 2) return 'is-active'
    if (status === 1 || status === 5) return 'is-waiting'
    return 'is-muted'
  }

  const openOutpatient = () => {
    void router.push('/outpatient/manage')
  }
</script>

<style scoped lang="scss">
  .queue-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    height: 368px;
    padding: 18px 20px;
    margin-bottom: 16px;
  }

  .panel-header {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .panel-title {
    min-width: 0;

    h4 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .queue-body {
    flex: 1;
    min-width: 0;
    min-height: 0;
    margin: 0 -8px;
  }

  .queue-card .queue-table.el-table {
    --el-table-header-bg-color: transparent;
    --el-table-border-color: var(--el-border-color-extra-light);

    width: 100%;
    border: 0;
    border-radius: 0;

    :deep(.el-table__inner-wrapper::before),
    :deep(.el-table__inner-wrapper::after) {
      display: none;
    }

    :deep(.el-table__header-wrapper th.el-table__cell) {
      padding: 4px 0 8px;
      font-size: 12px;
      font-weight: 500;
      color: var(--el-text-color-secondary);
      background-color: transparent !important;
      border-bottom: 1px solid var(--el-border-color-extra-light);
    }

    :deep(.el-table__body td.el-table__cell) {
      padding: 9px 0;
      border-bottom: 1px solid var(--el-border-color-extra-light);
      transition: background-color 0.16s ease;
    }

    :deep(.el-table__body tr:last-child td.el-table__cell) {
      border-bottom: 0;
    }

    :deep(.el-table__cell:first-child .cell) {
      padding-left: 8px;
    }

    :deep(.el-table__cell:last-child .cell) {
      padding-right: 12px;
    }

    :deep(.el-table__body td.el-table__cell:first-child) {
      border-radius: calc(var(--custom-radius) / 2) 0 0 calc(var(--custom-radius) / 2);
    }

    :deep(.el-table__body td.el-table__cell:last-child) {
      border-radius: 0 calc(var(--custom-radius) / 2) calc(var(--custom-radius) / 2) 0;
    }

    :deep(.el-table__row) {
      cursor: pointer;
    }
  }

  .queue-no {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }

  .patient-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .doctor-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 12px;
    color: var(--el-text-color-regular);

    small {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .source-text {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .status-cell {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    font-size: 12px;
    font-weight: 500;

    .status-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
    }

    &.is-active {
      color: var(--el-color-primary);

      .status-dot {
        background: var(--el-color-primary);
      }
    }

    &.is-waiting {
      color: var(--el-text-color-regular);

      .status-dot {
        background: color-mix(in srgb, var(--el-color-primary) 50%, var(--el-text-color-secondary));
      }
    }

    &.is-muted {
      color: var(--el-text-color-secondary);

      .status-dot {
        background: var(--el-text-color-placeholder);
      }
    }
  }
</style>
