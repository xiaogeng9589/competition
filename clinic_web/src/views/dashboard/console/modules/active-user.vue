<template>
  <div class="visit-card art-card">
    <div class="visit-heading">
      <div>
        <h4>门诊接诊概览</h4>
        <p>
          近 7 天接诊较上周
          <span :class="weekChangeClass">{{ weekChangeText }}</span>
        </p>
      </div>
      <ElButton link type="primary" size="small" @click="router.push('/report/business')">
        业务报表 ›
      </ElButton>
    </div>

    <div class="visit-chart-wrap">
      <ArtBarChart
        barWidth="42%"
        height="100%"
        :showAxisLine="false"
        :data="visitChart.data"
        :xAxisData="visitChart.labels"
      />
    </div>

    <div class="summary-grid">
      <div
        v-for="item in summaryList"
        :key="item.label"
        class="summary-item"
        :class="`tone-${item.tone}`"
      >
        <strong class="summary-value">{{ item.value }}</strong>
        <span class="summary-label">{{ item.label }}</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import { useRouter } from 'vue-router'
  import type { DashboardVisitChart } from '@/api/dashboard'

  const props = defineProps<{
    visitChart: DashboardVisitChart
  }>()

  const router = useRouter()

  const weekChangeText = computed(() => {
    const pct = props.visitChart.week_change_pct
    if (pct === 0) return '持平'
    return `${pct > 0 ? '+' : ''}${pct}%`
  })

  const weekChangeClass = computed(() => {
    const pct = props.visitChart.week_change_pct
    if (pct > 0) return 'is-up'
    if (pct < 0) return 'is-down'
    return 'is-muted'
  })

  const summaryList = computed(() => [
    {
      label: '累计建档患者',
      value: String(props.visitChart.summary.total_patients),
      tone: 'blue'
    },
    {
      label: '本月新增患者',
      value: String(props.visitChart.summary.monthly_new_patients),
      tone: 'emerald'
    },
    {
      label: '近90天复诊率',
      value: `${props.visitChart.summary.return_rate}%`,
      tone: 'violet'
    },
    {
      label: '小程序预约占比',
      value: `${props.visitChart.summary.online_booking_rate}%`,
      tone: 'teal'
    }
  ])
</script>

<style scoped lang="scss">
  .visit-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    height: 400px;
    padding: 18px 20px;
    margin-bottom: 16px;
  }

  .visit-heading {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 12px;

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

      .is-up {
        padding: 1px 6px;
        margin-left: 4px;
        font-weight: 600;
        color: #059669;
        background: rgb(16 185 129 / 12%);
        border-radius: 999px;
      }

      .is-down {
        padding: 1px 6px;
        margin-left: 4px;
        font-weight: 600;
        color: #dc2626;
        background: rgb(239 68 68 / 10%);
        border-radius: 999px;
      }

      .is-muted {
        font-weight: 500;
        color: var(--el-text-color-regular);
      }
    }
  }

  .visit-chart-wrap {
    flex: 1;
    min-height: 0;
    padding: 2px 0;
  }

  .summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    padding-top: 14px;
    margin-top: 10px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .summary-item {
    --item-color: var(--el-color-primary);

    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
    padding: 8px 10px;
    background: color-mix(in srgb, var(--item-color) 7%, transparent);
    border-radius: 10px;

    &.tone-blue {
      --item-color: #3b82f6;
    }

    &.tone-emerald {
      --item-color: #10b981;
    }

    &.tone-violet {
      --item-color: #8b5cf6;
    }

    &.tone-teal {
      --item-color: #14b8a6;
    }
  }

  .summary-value {
    font-size: 18px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
    color: var(--item-color);
  }

  .summary-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
  }

  @media (width <= 540px) {
    .visit-card {
      height: auto;
    }

    .visit-chart-wrap {
      height: 210px;
    }

    .summary-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>
