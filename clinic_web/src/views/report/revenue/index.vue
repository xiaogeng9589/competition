<!-- 营收报表页面 -->
<template>
  <div class="revenue-page art-full-height">
    <ElScrollbar class="report-scroll app-scrollbar">
      <div class="report-inner">
        <!-- 筛选工具栏 -->
        <section class="filter-bar art-card-sm">
          <div class="filter-left">
            <div class="quick-range" role="group" aria-label="快捷时间范围">
              <button
                v-for="preset in datePresets"
                :key="preset.key"
                type="button"
                class="preset-btn"
                :class="{ active: activePreset === preset.key }"
                @click="applyPreset(preset.key)"
              >
                {{ preset.label }}
              </button>
            </div>

            <ElDatePicker
              v-model="searchForm.dateRange"
              type="daterange"
              range-separator="至"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
              value-format="YYYY-MM-DD"
              :clearable="false"
              class="date-picker"
              @change="handleDateManualChange"
            />

            <ArtPillTabs
              v-model="searchForm.dimension"
              :items="dimensionItems"
              size="small"
              @change="loadData"
            />
          </div>

          <div class="filter-actions">
            <ElButton type="primary" :loading="loading" @click="handleSearch">
              <ArtSvgIcon icon="ri:refresh-line" class="btn-icon" />
              查询
            </ElButton>
            <ElButton :disabled="!periodRows.length" @click="handleExport">
              <ArtSvgIcon icon="ri:download-2-line" class="btn-icon" />
              导出 CSV
            </ElButton>
          </div>
        </section>

        <!-- 核心营收 KPI 卡片 -->
        <section class="kpi-grid" v-loading="loading">
          <article class="kpi-card art-card-sm is-primary">
            <div class="kpi-top">
              <span class="kpi-label">总营收</span>
              <span class="kpi-icon is-primary">
                <ArtSvgIcon icon="ri:money-cny-circle-line" />
              </span>
            </div>
            <div class="kpi-value">¥{{ formatMoney(statistics.totalRevenue) }}</div>
            <div class="kpi-foot">
              <span class="kpi-sub">
                {{ statistics.settlementCount }} 笔 · 客单 ¥{{ formatMoney(statistics.avgOrderValue) }}
              </span>
              <span
                v-if="comparison.monthOnMonth !== null"
                class="kpi-badge"
                :class="comparison.monthOnMonth >= 0 ? 'is-up' : 'is-down'"
              >
                环比 {{ comparison.monthOnMonth >= 0 ? '+' : '' }}{{ comparison.monthOnMonth }}%
              </span>
            </div>
          </article>

          <article class="kpi-card art-card-sm">
            <div class="kpi-top">
              <span class="kpi-label">药品收入</span>
              <span class="kpi-icon is-success">
                <ArtSvgIcon icon="ri:capsule-line" />
              </span>
            </div>
            <div class="kpi-value">¥{{ formatMoney(statistics.drugRevenue) }}</div>
            <div class="kpi-foot">
              <span class="kpi-sub">占总营收</span>
              <span class="kpi-share">{{ shareText(statistics.drugRevenue) }}</span>
            </div>
          </article>

          <article class="kpi-card art-card-sm">
            <div class="kpi-top">
              <span class="kpi-label">诊疗与治疗收入</span>
              <span class="kpi-icon is-info">
                <ArtSvgIcon icon="ri:stethoscope-line" />
              </span>
            </div>
            <div class="kpi-value">
              ¥{{ formatMoney(statistics.treatmentRevenue + statistics.therapyRevenue) }}
            </div>
            <div class="kpi-foot">
              <span class="kpi-sub">
                诊疗 ¥{{ formatMoney(statistics.treatmentRevenue) }} · 治疗 ¥{{ formatMoney(statistics.therapyRevenue) }}
              </span>
              <span class="kpi-share">
                {{ shareText(statistics.treatmentRevenue + statistics.therapyRevenue) }}
              </span>
            </div>
          </article>

          <article class="kpi-card art-card-sm">
            <div class="kpi-top">
              <span class="kpi-label">挂号收入</span>
              <span class="kpi-icon is-warning">
                <ArtSvgIcon icon="ri:calendar-check-line" />
              </span>
            </div>
            <div class="kpi-value">¥{{ formatMoney(statistics.registerRevenue) }}</div>
            <div class="kpi-foot">
              <span class="kpi-sub">日均总营收 ¥{{ formatMoney(statistics.dailyAvgRevenue) }}</span>
              <span class="kpi-share">{{ shareText(statistics.registerRevenue) }}</span>
            </div>
          </article>
        </section>

        <!-- 趋势与构成图表 -->
        <section class="charts-grid">
          <article class="panel-card art-card-sm">
            <header class="panel-header">
              <div>
                <h3>营收趋势</h3>
                <p>
                  {{ searchForm.dateRange[0] }} 至 {{ searchForm.dateRange[1] }} · 日均 ¥{{
                    formatMoney(statistics.dailyAvgRevenue)
                  }}
                </p>
              </div>
              <span
                v-if="comparison.monthOnMonth !== null"
                class="trend-pill"
                :class="comparison.monthOnMonth >= 0 ? 'is-up' : 'is-down'"
              >
                较上一周期 {{ comparison.monthOnMonth >= 0 ? '+' : '' }}{{ comparison.monthOnMonth }}%
              </span>
            </header>
            <ArtLineChart
              height="320px"
              :data="trendData"
              :xAxisData="trendXAxis"
              :showAreaColor="true"
              :showAxisLine="false"
              :smooth="true"
              :showTooltip="true"
              :loading="loading"
              :isEmpty="!trendXAxis.length"
            />
          </article>

          <article class="panel-card art-card-sm">
            <header class="panel-header">
              <div>
                <h3>收入构成</h3>
                <p>按已支付收费项目统计</p>
              </div>
            </header>
            <ArtRingChart
              height="240px"
              :data="pieData"
              :colors="ringPalette"
              :showLegend="false"
              :showLabel="false"
              :radius="['54%', '78%']"
              :centerText="pieCenterText"
              :loading="loading"
              :isEmpty="!pieData.length"
            />
            <div v-if="pieData.length" class="composition-list">
              <div v-for="(item, idx) in pieData" :key="item.name" class="composition-row">
                <span class="comp-dot" :style="{ background: ringPalette[idx % ringPalette.length] }" />
                <span class="comp-name">{{ item.name }}</span>
                <span class="comp-pct">{{ shareText(item.value) }}</span>
                <strong class="comp-val">¥{{ formatMoney(item.value) }}</strong>
              </div>
            </div>
          </article>
        </section>

        <!-- 支付方式与周期明细 -->
        <section class="details-grid">
          <article class="panel-card art-card-sm">
            <header class="panel-header">
              <div>
                <h3>支付方式分布</h3>
                <p>有效结算单实收口径</p>
              </div>
            </header>
            <div v-if="payTypeList.length" class="pay-list">
              <div v-for="item in payTypeList" :key="item.payType" class="pay-row">
                <div class="pay-row-head">
                  <span class="pay-name">{{ item.payType }}</span>
                  <span class="pay-meta">{{ item.count }} 笔 · {{ item.percent }}%</span>
                  <strong class="pay-amount">¥{{ formatMoney(item.amount) }}</strong>
                </div>
                <div class="pay-track">
                  <div class="pay-fill" :style="{ width: `${item.percent}%`, background: item.color }" />
                </div>
              </div>
            </div>
            <ElEmpty v-else description="所选周期暂无结算记录" :image-size="72" />
          </article>

          <article class="panel-card art-card-sm">
            <header class="panel-header">
              <div>
                <h3>周期营收明细</h3>
                <p>共 {{ periodRows.length }} 个统计周期</p>
              </div>
            </header>
            <ElTable
              v-loading="loading"
              :data="periodRows"
              max-height="280"
              empty-text="所选周期暂无营收明细"
            >
              <ElTableColumn prop="period" label="统计周期" min-width="120" />
              <ElTableColumn prop="orderCount" label="结算笔数" width="100" align="right">
                <template #default="{ row }">{{ row.orderCount }} 笔</template>
              </ElTableColumn>
              <ElTableColumn prop="revenue" label="营收金额" width="130" align="right">
                <template #default="{ row }">
                  <span class="num-strong">¥{{ formatMoney(row.revenue) }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="share" label="占比" width="90" align="right">
                <template #default="{ row }">{{ row.share }}%</template>
              </ElTableColumn>
            </ElTable>
          </article>
        </section>
      </div>
    </ElScrollbar>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetRevenueReport } from '@/api/report'
  import ArtPillTabs, { type PillTabItem } from '@/components/core/forms/art-pill-tabs/index.vue'

  defineOptions({ name: 'RevenueReport' })

  const loading = ref(false)
  const activePreset = ref<'7d' | '30d' | 'month' | '90d' | 'custom'>('30d')

  const datePresets = [
    { key: '7d' as const, label: '近7天' },
    { key: '30d' as const, label: '近30天' },
    { key: 'month' as const, label: '本月' },
    { key: '90d' as const, label: '近90天' }
  ]

  const dimensionItems: PillTabItem[] = [
    { label: '按日', value: 'day' },
    { label: '按月', value: 'month' },
    { label: '按年', value: 'year' }
  ]

  const ringPalette = ['#5D87FF', '#10B981', '#F59E0B', '#8B5CF6', '#06B6D4']
  const payColorMap: Record<string, string> = {
    微信: '#10B981',
    支付宝: '#3B82F6',
    医保: '#8B5CF6',
    现金: '#F59E0B'
  }

  const fmtDate = (d: Date) => {
    const y = d.getFullYear()
    const m = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    return `${y}-${m}-${day}`
  }

  const buildRange = (preset: '7d' | '30d' | 'month' | '90d'): [string, string] => {
    const end = new Date()
    const start = new Date()
    if (preset === '7d') start.setDate(end.getDate() - 6)
    else if (preset === '30d') start.setDate(end.getDate() - 29)
    else if (preset === 'month') start.setDate(1)
    else start.setDate(end.getDate() - 89)
    return [fmtDate(start), fmtDate(end)]
  }

  const searchForm = reactive({
    dateRange: buildRange('30d') as string[],
    dimension: 'day' as 'day' | 'month' | 'year'
  })

  const statistics = reactive({
    totalRevenue: 0,
    registerRevenue: 0,
    drugRevenue: 0,
    treatmentRevenue: 0,
    therapyRevenue: 0,
    otherRevenue: 0,
    settlementCount: 0,
    avgOrderValue: 0,
    dailyAvgRevenue: 0
  })

  const comparison = reactive<{ monthOnMonth: number | null; yearOnYear: number | null }>({
    monthOnMonth: null,
    yearOnYear: null
  })

  const trendData = ref<number[]>([])
  const trendXAxis = ref<string[]>([])
  const payTypeRaw = ref<Array<{ pay_type: string; amount: number; count: number }>>([])
  const periodRaw = ref<Array<{ period: string; total_revenue: number; order_count: number }>>([])

  const formatMoney = (value: number) =>
    Number(value || 0).toLocaleString('zh-CN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    })

  const shareText = (part: number) => {
    const base = statistics.totalRevenue
    if (!base || base <= 0) return '0.0%'
    return `${Math.min(100, Math.max(0, (part / base) * 100)).toFixed(1)}%`
  }

  const pieData = computed(() =>
    [
      { name: '药品收入', value: statistics.drugRevenue },
      { name: '诊疗收入', value: statistics.treatmentRevenue },
      { name: '挂号收入', value: statistics.registerRevenue },
      { name: '治疗收入', value: statistics.therapyRevenue },
      { name: '其他收入', value: statistics.otherRevenue }
    ].filter((item) => item.value > 0)
  )

  const pieCenterText = computed(() =>
    statistics.totalRevenue > 0 ? `¥${formatMoney(statistics.totalRevenue)}` : ''
  )

  const payTypeList = computed(() => {
    const total = payTypeRaw.value.reduce((sum, item) => sum + item.amount, 0)
    return payTypeRaw.value.map((item) => ({
      payType: item.pay_type || '其他',
      amount: item.amount,
      count: item.count,
      percent: total > 0 ? Number(((item.amount / total) * 100).toFixed(1)) : 0,
      color: payColorMap[item.pay_type] || '#5D87FF'
    }))
  })

  const periodRows = computed(() => {
    const total = statistics.totalRevenue
    return [...periodRaw.value]
      .reverse()
      .map((item) => ({
        period: item.period,
        orderCount: item.order_count || 0,
        revenue: item.total_revenue,
        share: total > 0 ? ((item.total_revenue / total) * 100).toFixed(1) : '0.0'
      }))
  })

  const loadData = async () => {
    loading.value = true
    try {
      const params: Record<string, string> = {
        type:
          searchForm.dimension === 'day'
            ? 'daily'
            : searchForm.dimension === 'month'
              ? 'monthly'
              : 'yearly'
      }
      if (searchForm.dateRange?.length === 2) {
        params.start_date = searchForm.dateRange[0]
        params.end_date = searchForm.dateRange[1]
      }
      const res = (await fetchGetRevenueReport(params)) as any

      const feeMap: Record<string, number> = {}
      if (Array.isArray(res.fee_type_data)) {
        res.fee_type_data.forEach((item: any) => {
          feeMap[item.type] = parseFloat(item.amount) || 0
        })
      }

      const totalRevenue = parseFloat(res.total_revenue) || 0
      const registerRevenue = feeMap['挂号费'] || feeMap['register'] || 0
      const drugRevenue = feeMap['药品费'] || feeMap['drug'] || 0
      const treatmentRevenue = feeMap['诊疗费'] || feeMap['treatment'] || 0
      const therapyRevenue = feeMap['治疗费'] || feeMap['therapy'] || 0
      const otherRevenue = Math.max(
        0,
        Number(
          (totalRevenue - registerRevenue - drugRevenue - treatmentRevenue - therapyRevenue).toFixed(
            2
          )
        )
      )

      Object.assign(statistics, {
        totalRevenue,
        registerRevenue,
        drugRevenue,
        treatmentRevenue,
        therapyRevenue,
        otherRevenue,
        settlementCount: Number(res.settlement_count || 0),
        avgOrderValue: parseFloat(res.avg_order_value) || 0,
        dailyAvgRevenue: parseFloat(res.daily_avg_revenue) || 0
      })

      comparison.monthOnMonth =
        res.comparison_data?.month_on_month !== undefined &&
        res.comparison_data?.month_on_month !== null
          ? Number(res.comparison_data.month_on_month)
          : null
      comparison.yearOnYear =
        res.comparison_data?.year_on_year !== undefined &&
        res.comparison_data?.year_on_year !== null
          ? Number(res.comparison_data.year_on_year)
          : null

      const revList = Array.isArray(res.revenue_data) ? res.revenue_data : []
      periodRaw.value = revList.map((item: any) => ({
        period: String(item.period),
        total_revenue: parseFloat(item.total_revenue) || 0,
        order_count: Number(item.order_count || 0)
      }))
      trendXAxis.value = periodRaw.value.map((item) => item.period)
      trendData.value = periodRaw.value.map((item) => item.total_revenue)

      payTypeRaw.value = Array.isArray(res.pay_type_data)
        ? res.pay_type_data.map((item: any) => ({
            pay_type: String(item.pay_type || '其他'),
            amount: parseFloat(item.amount) || 0,
            count: Number(item.count || 0)
          }))
        : []
    } catch (error) {
      console.error('获取营收报表失败:', error)
      ElMessage.error('获取营收报表失败，请稍后重试')
    } finally {
      loading.value = false
    }
  }

  const applyPreset = (preset: '7d' | '30d' | 'month' | '90d') => {
    activePreset.value = preset
    searchForm.dateRange = buildRange(preset)
    searchForm.dimension = preset === '90d' ? 'month' : 'day'
    loadData()
  }

  const handleDateManualChange = () => {
    activePreset.value = 'custom'
    loadData()
  }

  const handleSearch = () => loadData()

  const handleExport = () => {
    if (!periodRows.value.length) return
    const headers = ['统计周期', '结算笔数', '营收金额(元)', '占比(%)']
    const lines = [
      headers.join(','),
      ...periodRows.value.map((row) =>
        [row.period, row.orderCount, row.revenue.toFixed(2), row.share].join(',')
      )
    ]
    const blob = new Blob([`\uFEFF${lines.join('\n')}`], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `营收报表_${searchForm.dateRange[0]}_${searchForm.dateRange[1]}.csv`
    link.click()
    URL.revokeObjectURL(url)
    ElMessage.success('营收明细已导出')
  }

  onMounted(() => loadData())
</script>

<style scoped lang="scss">
  .revenue-page {
    display: flex;
    flex-direction: column;
    min-height: 0;
    background: transparent;
  }

  .report-scroll {
    flex: 1;
    min-height: 0;
  }

  .report-inner {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-bottom: 4px;
  }

  .filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
  }

  .filter-left {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
  }

  .quick-range {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    background: var(--el-fill-color-light);
    border-radius: 999px;
  }

  .preset-btn {
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition:
      background 0.16s ease,
      color 0.16s ease;

    &:hover {
      color: var(--el-text-color-primary);
    }

    &.active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 4px rgb(0 0 0 / 8%);
    }
  }

  :deep(.date-picker.el-date-editor--daterange) {
    --el-date-editor-daterange-width: 218px;

    flex: 0 0 auto;
    width: 218px;
    padding: 0 8px;

    .el-range__icon {
      margin-right: 4px;
    }

    .el-range-input {
      width: 82px;
      font-size: 13px;
      font-variant-numeric: tabular-nums;
    }

    .el-range-separator {
      flex: 0 0 auto;
      padding: 0 4px;
      font-size: 12px;
    }

    .el-range__close-icon {
      display: none;
    }
  }

  .filter-actions {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .btn-icon {
    margin-right: 4px;
    font-size: 14px;
  }

  .kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
  }

  .kpi-card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 16px 18px;
  }

  .kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .kpi-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }

  .kpi-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    font-size: 18px;
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    &.is-primary {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
    }

    &.is-success {
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 14%, transparent);
    }

    &.is-info {
      color: #38bdf8;
      background: rgb(56 189 248 / 14%);
    }

    &.is-warning {
      color: var(--el-color-warning);
      background: color-mix(in srgb, var(--el-color-warning) 14%, transparent);
    }
  }

  .kpi-value {
    font-size: 24px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
    color: var(--el-text-color-primary);
  }

  .kpi-foot {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
  }

  .kpi-sub {
    overflow: hidden;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .kpi-share {
    flex-shrink: 0;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-regular);
  }

  .kpi-badge,
  .trend-pill {
    flex-shrink: 0;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.is-up {
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 14%, transparent);
    }

    &.is-down {
      color: var(--el-color-danger);
      background: color-mix(in srgb, var(--el-color-danger) 14%, transparent);
    }
  }

  .charts-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.75fr) minmax(300px, 1fr);
    gap: 14px;
  }

  .details-grid {
    display: grid;
    grid-template-columns: minmax(280px, 1fr) minmax(0, 1.45fr);
    gap: 14px;
  }

  .panel-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    padding: 18px 20px;
  }

  .panel-header {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    justify-content: space-between;

    h3 {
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

  .composition-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 8px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .composition-row {
    display: flex;
    gap: 8px;
    align-items: center;
    font-size: 13px;
  }

  .comp-dot {
    flex-shrink: 0;
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }

  .comp-name {
    flex: 1;
    color: var(--el-text-color-regular);
  }

  .comp-pct {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .comp-val {
    min-width: 82px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
    text-align: right;
  }

  .pay-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 4px 0;
  }

  .pay-row {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .pay-row-head {
    display: flex;
    gap: 8px;
    align-items: baseline;
    font-size: 13px;
  }

  .pay-name {
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .pay-meta {
    margin-left: auto;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .pay-amount {
    min-width: 86px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
    text-align: right;
  }

  .pay-track {
    height: 8px;
    overflow: hidden;
    background: var(--el-fill-color-light);
    border-radius: 999px;
  }

  .pay-fill {
    height: 100%;
    border-radius: 999px;
    transition: width 0.35s ease;
  }

  .num-strong {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  @media (width <= 1120px) {
    .kpi-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .charts-grid,
    .details-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 640px) {
    .kpi-grid {
      grid-template-columns: 1fr;
    }

    :deep(.date-picker.el-date-editor--daterange) {
      --el-date-editor-daterange-width: 100%;

      width: 100%;

      .el-range-input {
        flex: 1;
        width: auto;
      }
    }
  }
</style>
