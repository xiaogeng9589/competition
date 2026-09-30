<!-- 营收报表页面 -->
<template>
  <div class="revenue-page art-full-height">
    <ElCard shadow="never" class="mb-4">
      <ElForm :inline="true" :model="searchForm">
        <ElFormItem label="时间范围">
          <ElDatePicker
            v-model="searchForm.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
          />
        </ElFormItem>
        <ElFormItem label="统计维度">
          <ElSelect v-model="searchForm.dimension" placeholder="请选择">
            <ElOption label="按日" value="day" />
            <ElOption label="按月" value="month" />
            <ElOption label="按年" value="year" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="handleSearch">查询</ElButton>
          <ElButton @click="handleExport">导出</ElButton>
        </ElFormItem>
      </ElForm>
    </ElCard>

    <ElRow :gutter="20" class="mb-4">
      <ElCol :span="6">
        <ElCard shadow="never">
          <ElStatistic title="总营收" :value="statistics.totalRevenue" prefix="¥" />
        </ElCard>
      </ElCol>
      <ElCol :span="6">
        <ElCard shadow="never">
          <ElStatistic title="挂号收入" :value="statistics.registerRevenue" prefix="¥" />
        </ElCard>
      </ElCol>
      <ElCol :span="6">
        <ElCard shadow="never">
          <ElStatistic title="药品收入" :value="statistics.drugRevenue" prefix="¥" />
        </ElCard>
      </ElCol>
      <ElCol :span="6">
        <ElCard shadow="never">
          <ElStatistic title="诊疗收入" :value="statistics.treatmentRevenue" prefix="¥" />
        </ElCard>
      </ElCol>
    </ElRow>

    <ElRow :gutter="20">
      <ElCol :span="16">
        <div class="art-card p-5">
          <div class="art-card-header mb-2">
            <div class="title">
              <h4>营收趋势</h4>
              <p v-if="trendGrowth !== null">
                同比<span :class="trendGrowth >= 0 ? 'text-success' : 'text-danger'">
                  {{ trendGrowth >= 0 ? '+' : '' }}{{ trendGrowth }}%
                </span>
              </p>
            </div>
          </div>
          <ArtLineChart
            height="360px"
            :data="trendData"
            :xAxisData="trendXAxis"
            :showAreaColor="true"
            :showAxisLine="false"
            :smooth="true"
            :showTooltip="true"
            :loading="loading"
          />
        </div>
      </ElCol>
      <ElCol :span="8">
        <div class="art-card p-5">
          <div class="art-card-header mb-2">
            <div class="title">
              <h4>收入构成</h4>
            </div>
          </div>
          <ArtRingChart
            height="360px"
            :data="pieData"
            :showLegend="true"
            legendPosition="bottom"
            :showLabel="true"
            :radius="['40%', '70%']"
            :loading="loading"
          />
        </div>
      </ElCol>
    </ElRow>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, onMounted } from 'vue'
  import { fetchGetRevenueReport } from '@/api/report'
  import { ElMessage } from 'element-plus'

  defineOptions({ name: 'RevenueReport' })

  const loading = ref(false)

  const getDefaultDateRange = (): string[] => {
    const end = new Date()
    const start = new Date()
    start.setDate(start.getDate() - 30)
    const fmt = (d: Date) => d.toISOString().slice(0, 10)
    return [fmt(start), fmt(end)]
  }

  const searchForm = reactive({
    dateRange: getDefaultDateRange(),
    dimension: 'day'
  })

  const statistics = reactive({
    totalRevenue: 0,
    registerRevenue: 0,
    drugRevenue: 0,
    treatmentRevenue: 0
  })

  const trendData = ref<number[]>([0])
  const trendXAxis = ref<string[]>([])
  const trendGrowth = ref<number | null>(null)

  const pieData = ref<{ value: number; name: string }[]>([
    { value: 0, name: '挂号收入' },
    { value: 0, name: '药品收入' },
    { value: 0, name: '诊疗收入' },
    { value: 0, name: '其他收入' }
  ])

  const loadData = async () => {
    loading.value = true
    try {
      const params: any = {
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

      // 从 fee_type_data 中提取各类收入
      const feeMap: Record<string, number> = {}
      if (res.fee_type_data) {
        res.fee_type_data.forEach((item: any) => {
          feeMap[item.type] = parseFloat(item.amount) || 0
        })
      }

      Object.assign(statistics, {
        totalRevenue: parseFloat(res.total_revenue) || 0,
        registerRevenue: feeMap['挂号费'] || feeMap['register'] || 0,
        drugRevenue: feeMap['药品费'] || feeMap['drug'] || 0,
        treatmentRevenue: feeMap['诊疗费'] || feeMap['treatment'] || 0
      })

      // 更新趋势折线图
      if (res.revenue_data?.length) {
        trendXAxis.value = res.revenue_data.map((item: any) => item.period)
        trendData.value = res.revenue_data.map((item: any) => parseFloat(item.total_revenue) || 0)
      } else {
        trendXAxis.value = []
        trendData.value = [0]
      }

      // 同比增长
      if (res.comparison_data?.year_on_year !== undefined) {
        trendGrowth.value = res.comparison_data.year_on_year
      }

      // 更新饼图
      pieData.value = [
        { value: statistics.registerRevenue, name: '挂号收入' },
        { value: statistics.drugRevenue, name: '药品收入' },
        { value: statistics.treatmentRevenue, name: '诊疗收入' },
        {
          value:
            (parseFloat(res.total_revenue) || 0) -
            statistics.registerRevenue -
            statistics.drugRevenue -
            statistics.treatmentRevenue,
          name: '其他收入'
        }
      ]
    } catch (error) {
      console.error('获取报表数据失败:', error)
    } finally {
      loading.value = false
    }
  }

  const handleSearch = () => loadData()

  const handleExport = () => {
    ElMessage.info('导出功能开发中')
  }

  onMounted(() => loadData())
</script>
