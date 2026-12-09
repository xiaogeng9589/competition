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

  @media (width <= 540px) {
    .visit-card {
      height: auto;
    }

    .visit-chart-wrap {
      height: 210px;
    }
  }
</style>
