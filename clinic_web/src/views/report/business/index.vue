<!-- 业务报表页面 -->
<template>
  <div class="business-page art-full-height">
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
        <ElFormItem>
          <ElButton type="primary" @click="handleSearch">查询</ElButton>
        </ElFormItem>
      </ElForm>
    </ElCard>

    <ElTabs v-model="activeTab" type="border-card">
      <!-- 药品销售报表 -->
      <ElTabPane label="药品销售" name="drug">
        <ElRow :gutter="20">
          <ElCol :span="16">
            <ElCard shadow="never" header="药品销售排行">
              <div ref="drugChartRef" style="height: 400px"></div>
            </ElCard>
          </ElCol>
          <ElCol :span="8">
            <ElCard shadow="never" header="销售统计">
              <ElStatistic title="总销售额" :value="drugStats.totalSales" prefix="¥" class="mb-4" />
              <ElStatistic title="销售数量" :value="drugStats.totalQuantity" suffix="件" />
            </ElCard>
          </ElCol>
        </ElRow>
      </ElTabPane>

      <!-- 医生接诊量报表 -->
      <ElTabPane label="医生接诊量" name="doctor">
        <ElRow :gutter="20">
          <ElCol :span="16">
            <ElCard shadow="never" header="医生接诊量排行">
              <div ref="doctorChartRef" style="height: 400px"></div>
            </ElCard>
          </ElCol>
          <ElCol :span="8">
            <ElCard shadow="never" header="接诊统计">
              <ElStatistic
                title="总接诊量"
                :value="doctorStats.totalVisits"
                suffix="人次"
                class="mb-4"
              />
              <ElStatistic title="平均接诊量" :value="doctorStats.avgVisits" suffix="人次/医生" />
            </ElCard>
          </ElCol>
        </ElRow>
      </ElTabPane>

      <!-- 患者增长报表 -->
      <ElTabPane label="患者增长" name="patient">
        <ElRow :gutter="20">
          <ElCol :span="16">
            <ElCard shadow="never" header="患者增长趋势">
              <div ref="patientChartRef" style="height: 400px"></div>
            </ElCard>
          </ElCol>
          <ElCol :span="8">
            <ElCard shadow="never" header="患者统计">
              <ElStatistic
                title="总患者数"
                :value="patientStats.totalPatients"
                suffix="人"
                class="mb-4"
              />
              <ElStatistic title="本月新增" :value="patientStats.monthlyNew" suffix="人" />
            </ElCard>
          </ElCol>
        </ElRow>
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, onMounted, onUnmounted, watch } from 'vue'
  import {
    fetchGetDrugSalesReport,
    fetchGetDoctorVisitReport,
    fetchGetPatientGrowthReport
  } from '@/api/report'
  import * as echarts from 'echarts'

  defineOptions({ name: 'BusinessReport' })

  const activeTab = ref('drug')
  const drugChartRef = ref<HTMLElement>()
  const doctorChartRef = ref<HTMLElement>()
  const patientChartRef = ref<HTMLElement>()
  let drugChart: echarts.ECharts | null = null
  let doctorChart: echarts.ECharts | null = null
  let patientChart: echarts.ECharts | null = null

  // 默认查询最近30天
  const getDefaultDateRange = (): string[] => {
    const end = new Date()
    const start = new Date()
    start.setDate(start.getDate() - 30)
    const fmt = (d: Date) => d.toISOString().slice(0, 10)
    return [fmt(start), fmt(end)]
  }

  const searchForm = reactive({
    dateRange: getDefaultDateRange()
  })

  const drugStats = reactive({ totalSales: 0, totalQuantity: 0 })
  const doctorStats = reactive({ totalVisits: 0, avgVisits: 0 })
  const patientStats = reactive({ totalPatients: 0, monthlyNew: 0 })

  const initDrugChart = () => {
    if (drugChartRef.value && !drugChart) {
      drugChart = echarts.init(drugChartRef.value)
      drugChart.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        xAxis: { type: 'value' },
        yAxis: { type: 'category', data: [] },
        series: [{ name: '销售额', type: 'bar', data: [] }]
      })
    }
  }

  const initDoctorChart = () => {
    if (doctorChartRef.value && !doctorChart) {
      doctorChart = echarts.init(doctorChartRef.value)
      doctorChart.setOption({
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        xAxis: { type: 'value' },
        yAxis: { type: 'category', data: [] },
        series: [{ name: '接诊量', type: 'bar', data: [] }]
      })
    }
  }

  const initPatientChart = () => {
    if (patientChartRef.value && !patientChart) {
      patientChart = echarts.init(patientChartRef.value)
      patientChart.setOption({
        tooltip: { trigger: 'axis' },
        xAxis: { type: 'category', data: [] },
        yAxis: { type: 'value' },
        series: [{ name: '新增患者', type: 'line', data: [], smooth: true, areaStyle: {} }]
      })
    }
  }

  const loadDrugData = async () => {
    try {
      const params: any = {}
      if (searchForm.dateRange?.length === 2) {
        params.start_date = searchForm.dateRange[0]
        params.end_date = searchForm.dateRange[1]
      }
      const res = (await fetchGetDrugSalesReport(params)) as any
      Object.assign(drugStats, {
        totalSales: res.total_sales || 0,
        totalQuantity: res.total_quantity || 0
      })
      if (drugChart && res.ranking) {
        drugChart.setOption({
          yAxis: { data: res.ranking.map((item: any) => item.name) },
          series: [{ data: res.ranking.map((item: any) => item.sales) }]
        })
      }
    } catch (error) {
      console.error('获取药品销售报表失败:', error)
    }
  }

  const loadDoctorData = async () => {
    try {
      const params: any = {}
      if (searchForm.dateRange?.length === 2) {
        params.start_date = searchForm.dateRange[0]
        params.end_date = searchForm.dateRange[1]
      }
      const res = (await fetchGetDoctorVisitReport(params)) as any
      Object.assign(doctorStats, {
        totalVisits: res.total_visits || 0,
        avgVisits: res.avg_visits || 0
      })
      if (doctorChart && res.ranking) {
        doctorChart.setOption({
          yAxis: { data: res.ranking.map((item: any) => item.name) },
          series: [{ data: res.ranking.map((item: any) => item.visits) }]
        })
      }
    } catch (error) {
      console.error('获取医生接诊量报表失败:', error)
    }
  }

  const loadPatientData = async () => {
    try {
      const params: any = { type: 'daily' }
      if (searchForm.dateRange?.length === 2) {
        params.start_date = searchForm.dateRange[0]
        params.end_date = searchForm.dateRange[1]
      }
      const res = (await fetchGetPatientGrowthReport(params)) as any
      Object.assign(patientStats, {
        totalPatients: res.total_patients || 0,
        monthlyNew: res.monthly_new || 0
      })
      if (patientChart && res.trend) {
        patientChart.setOption({
          xAxis: { data: res.trend.map((item: any) => item.date) },
          series: [{ data: res.trend.map((item: any) => item.count) }]
        })
      }
    } catch (error) {
      console.error('获取患者增长报表失败:', error)
    }
  }

  const handleSearch = () => {
    if (activeTab.value === 'drug') loadDrugData()
    else if (activeTab.value === 'doctor') loadDoctorData()
    else if (activeTab.value === 'patient') loadPatientData()
  }

  watch(activeTab, (val) => {
    nextTick(() => {
      if (val === 'drug') {
        initDrugChart()
        loadDrugData()
      } else if (val === 'doctor') {
        initDoctorChart()
        loadDoctorData()
      } else if (val === 'patient') {
        initPatientChart()
        loadPatientData()
      }
    })
  })

  const handleResize = () => {
    drugChart?.resize()
    doctorChart?.resize()
    patientChart?.resize()
  }

  onMounted(() => {
    initDrugChart()
    loadDrugData()
    window.addEventListener('resize', handleResize)
  })

  onUnmounted(() => {
    window.removeEventListener('resize', handleResize)
    drugChart?.dispose()
    doctorChart?.dispose()
    patientChart?.dispose()
  })
</script>
