<template>
  <div class="revenue-card art-card">
    <div class="revenue-header">
      <div class="revenue-title">
        <h4>诊所营收趋势</h4>
        <p>
          {{ rangeSummaryLabel }}累计实收
          <strong
            >¥{{
              revenueChart.total_revenue.toLocaleString('zh-CN', { minimumFractionDigits: 2 })
            }}</strong
          >
          <span class="revenue-change" :class="changeClass">{{ changeText }}</span>
        </p>
      </div>
      <div class="range-pills" role="tablist" aria-label="营收统计周期">
        <button
          v-for="opt in rangeOptions"
          :key="opt.value"
          type="button"
          role="tab"
          :aria-selected="range === opt.value"
          class="range-pill"
          :class="{ 'is-active': range === opt.value }"
          @click="$emit('update:range', opt.value)"
        >
          {{ opt.label }}
        </button>
      </div>
    </div>

    <div class="revenue-chart-body">
      <ArtLineChart
        height="100%"
        :data="revenueChart.data"
        :xAxisData="revenueChart.labels"
        :showAreaColor="true"
        :showAxisLine="false"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import type { DashboardRevenueChart, DashboardRevenueRange } from '@/api/dashboard'

  const props = defineProps<{
    revenueChart: DashboardRevenueChart
    range: DashboardRevenueRange
  }>()

  defineEmits<{
    'update:range': [value: DashboardRevenueRange]
  }>()

  const rangeOptions: Array<{ value: DashboardRevenueRange; label: string }> = [
    { value: '7d', label: '近 7 天' },
    { value: '30d', label: '近 30 天' },
    { value: 'year', label: '本年' }
  ]

  const rangeSummaryLabel = computed(() =>
    props.range === 'year' ? '本年' : props.range === '30d' ? '近 30 天' : '近 7 天'
  )

  const changeText = computed(() => {
    const pct = props.revenueChart.change_pct
    if (pct === 0) return '较上期持平'
    return `较上期 ${pct > 0 ? '+' : ''}${pct}%`
  })

  const changeClass = computed(() => {
    const pct = props.revenueChart.change_pct
    if (pct > 0) return 'is-up'
    if (pct < 0) return 'is-down'
    return 'is-muted'
  })
</script>

<style scoped lang="scss">
  .revenue-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    height: 400px;
    padding: 18px 20px;
    margin-bottom: 16px;
  }

  .revenue-header {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 14px;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .revenue-title {
    min-width: 0;

    h4 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      align-items: baseline;
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);

      strong {
        font-size: 15px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--el-text-color-primary);
      }
    }
  }

  .revenue-change {
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.is-up {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }

    &.is-down {
      color: #dc2626;
      background: rgb(239 68 68 / 10%);
    }

    &.is-muted {
      padding: 0;
      font-weight: 500;
      color: var(--el-text-color-regular);
      background: transparent;
    }
  }

  .range-pills {
    display: inline-flex;
    gap: 2px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .range-pill {
    padding: 4px 11px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition:
      background-color 0.18s ease,
      color 0.18s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
      box-shadow: 0 1px 3px color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    }
  }

  .revenue-chart-body {
    flex: 1;
    min-height: 0;
  }
</style>
