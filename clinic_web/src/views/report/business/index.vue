<!-- 业务报表页面 -->
<template>
  <div class="business-page art-full-height">
    <ElScrollbar class="report-scroll app-scrollbar">
      <div class="report-inner">
        <!-- 顶部切换与时间筛选 -->
        <section class="filter-bar art-card-sm">
          <ArtPillTabs v-model="activeTab" :items="tabItems" size="default" @change="loadCurrentTab" />

          <div class="filter-right">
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
            <ElButton type="primary" :loading="loading" @click="loadCurrentTab">
              <ArtSvgIcon icon="ri:refresh-line" class="btn-icon" />
              查询
            </ElButton>
          </div>
        </section>

        <!-- 药品销售报表 -->
        <template v-if="activeTab === 'drug'">
          <section class="kpi-grid" v-loading="loading">
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">药品总销售额</span>
                <span class="kpi-icon is-primary"><ArtSvgIcon icon="ri:money-cny-circle-line" /></span>
              </div>
              <div class="kpi-value">¥{{ formatMoney(drugStats.totalSales) }}</div>
              <span class="kpi-sub">处方已开药品累计金额</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">累计销售数量</span>
                <span class="kpi-icon is-success"><ArtSvgIcon icon="ri:capsule-line" /></span>
              </div>
              <div class="kpi-value">{{ formatNumber(drugStats.totalQuantity) }} <small>件</small></div>
              <span class="kpi-sub">所选周期内药品发药总量</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">动销药品品种</span>
                <span class="kpi-icon is-warning"><ArtSvgIcon icon="ri:medicine-bottle-line" /></span>
              </div>
              <div class="kpi-value">{{ drugStats.totalDrugs }} <small>种</small></div>
              <span class="kpi-sub">产生有效处方消耗的品规数</span>
            </article>
          </section>

          <section class="content-grid">
            <article class="panel-card art-card-sm">
              <header class="panel-header">
                <div>
                  <h3>热销药品排行（Top 10）</h3>
                  <p>按销售额（元）降序展示</p>
                </div>
              </header>
              <ArtHBarChart
                height="360px"
                :data="drugChartValues"
                :xAxisData="drugChartLabels"
                :showTooltip="true"
                :showAxisLine="false"
                :loading="loading"
                :isEmpty="!drugRanking.length"
              />
            </article>

            <article class="panel-card art-card-sm">
              <header class="panel-header">
                <div>
                  <h3>销售明细排行</h3>
                  <p>前 10 位动销药品</p>
                </div>
              </header>
              <ElTable
                v-loading="loading"
                :data="drugRanking"
                max-height="360"
                empty-text="所选周期暂无药品销售数据"
              >
                <ElTableColumn label="#" width="48" align="center">
                  <template #default="{ $index }">
                    <span class="rank-badge" :class="`is-rank-${$index + 1}`">{{ $index + 1 }}</span>
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="name" label="药品名称" min-width="140" show-overflow-tooltip>
                  <template #default="{ row }">
                    <div class="cell-title">{{ row.name }}</div>
                    <div v-if="row.spec" class="cell-sub">{{ row.spec }}</div>
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="quantity" label="销量" width="84" align="right">
                  <template #default="{ row }">
                    {{ formatNumber(row.quantity) }}{{ row.unit || '' }}
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="sales" label="销售额" width="106" align="right">
                  <template #default="{ row }">
                    <span class="num-strong">¥{{ formatMoney(row.sales) }}</span>
                  </template>
                </ElTableColumn>
              </ElTable>
            </article>
          </section>
        </template>

        <!-- 医生接诊量报表 -->
        <template v-else-if="activeTab === 'doctor'">
          <section class="kpi-grid" v-loading="loading">
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">总接诊人次</span>
                <span class="kpi-icon is-primary"><ArtSvgIcon icon="ri:stethoscope-line" /></span>
              </div>
              <div class="kpi-value">{{ doctorStats.totalVisits }} <small>人次</small></div>
              <span class="kpi-sub">所选周期诊所门诊总接诊量</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">在诊医师数</span>
                <span class="kpi-icon is-info"><ArtSvgIcon icon="ri:user-star-line" /></span>
              </div>
              <div class="kpi-value">{{ doctorStats.doctorCount }} <small>人</small></div>
              <span class="kpi-sub">周期内产生有效接诊的医师</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">人均接诊量</span>
                <span class="kpi-icon is-success"><ArtSvgIcon icon="ri:bar-chart-2-line" /></span>
              </div>
              <div class="kpi-value">{{ doctorStats.avgVisits }} <small>人次/人</small></div>
              <span class="kpi-sub">单名医师平均接诊工作量</span>
            </article>
          </section>

          <section class="content-grid">
            <article class="panel-card art-card-sm">
              <header class="panel-header">
                <div>
                  <h3>医生接诊量对比</h3>
                  <p>按有效门诊接诊人次统计</p>
                </div>
              </header>
              <ArtBarChart
                height="340px"
                :data="doctorChartValues"
                :xAxisData="doctorChartLabels"
                :showTooltip="true"
                :showAxisLine="false"
                :loading="loading"
                :isEmpty="!doctorRanking.length"
              />
            </article>

            <article class="panel-card art-card-sm">
              <header class="panel-header">
                <div>
                  <h3>医师接诊明细</h3>
                  <p>接诊、开方与审方通过概览</p>
                </div>
              </header>
              <ElTable
                v-loading="loading"
                :data="doctorRows"
                max-height="340"
                empty-text="所选周期暂无接诊记录"
              >
                <ElTableColumn prop="name" label="医师" min-width="110" />
                <ElTableColumn prop="visits" label="接诊量" width="90" align="right">
                  <template #default="{ row }">
                    <span class="num-strong">{{ row.visits }}</span> 人次
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="prescriptions" label="开方数" width="84" align="right">
                  <template #default="{ row }">{{ row.prescriptions }} 单</template>
                </ElTableColumn>
                <ElTableColumn prop="passRate" label="审方通过率" width="110" align="right">
                  <template #default="{ row }">
                    <ElTag size="small" type="success" effect="light">{{ row.passRate }}%</ElTag>
                  </template>
                </ElTableColumn>
              </ElTable>
            </article>
          </section>
        </template>

        <!-- 患者增长报表 -->
        <template v-else>
          <section class="kpi-grid kpi-grid--four" v-loading="loading">
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">周期新增患者</span>
                <span class="kpi-icon is-primary"><ArtSvgIcon icon="ri:user-add-line" /></span>
              </div>
              <div class="kpi-value">{{ patientStats.totalPatients }} <small>人</small></div>
              <span class="kpi-sub">所选周期新建档案患者数</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">本月新增患者</span>
                <span class="kpi-icon is-success"><ArtSvgIcon icon="ri:calendar-event-line" /></span>
              </div>
              <div class="kpi-value">{{ patientStats.monthlyNew }} <small>人</small></div>
              <span class="kpi-sub">自然月累计新增建档患者</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">周期总就诊</span>
                <span class="kpi-icon is-info"><ArtSvgIcon icon="ri:heart-pulse-line" /></span>
              </div>
              <div class="kpi-value">{{ patientStats.totalVisits }} <small>人次</small></div>
              <span class="kpi-sub">含初诊与复诊全部门诊记录</span>
            </article>
            <article class="kpi-card art-card-sm">
              <div class="kpi-top">
                <span class="kpi-label">患者复诊率</span>
                <span class="kpi-icon is-warning"><ArtSvgIcon icon="ri:repeat-line" /></span>
              </div>
              <div class="kpi-value">{{ patientStats.returnRate }}<small>%</small></div>
              <span class="kpi-sub">多次就诊患者 {{ patientStats.returningPatients }} 人</span>
            </article>
          </section>

          <article class="panel-card art-card-sm">
            <header class="panel-header">
              <div>
                <h3>新增患者趋势</h3>
                <p>{{ searchForm.dateRange[0] }} 至 {{ searchForm.dateRange[1] }} 每日新增建档变化</p>
              </div>
            </header>
            <ArtLineChart
              height="360px"
              :data="patientChartValues"
              :xAxisData="patientChartLabels"
              :showAreaColor="true"
              :showAxisLine="false"
              :smooth="true"
              :showTooltip="true"
              :loading="loading"
              :isEmpty="!patientChartLabels.length"
            />
          </article>
        </template>
      </div>
    </ElScrollbar>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import {
    fetchGetDrugSalesReport,
    fetchGetDoctorVisitReport,
    fetchGetPatientGrowthReport
  } from '@/api/report'
  import ArtPillTabs, { type PillTabItem } from '@/components/core/forms/art-pill-tabs/index.vue'

  defineOptions({ name: 'BusinessReport' })

  const activeTab = ref<'drug' | 'doctor' | 'patient'>('drug')
  const loading = ref(false)
  const activePreset = ref<'7d' | '30d' | '90d' | 'custom'>('30d')

  const tabItems: PillTabItem[] = [
    { label: '药品销售', value: 'drug', icon: 'ri:capsule-line' },
    { label: '医生接诊', value: 'doctor', icon: 'ri:stethoscope-line' },
    { label: '患者增长', value: 'patient', icon: 'ri:user-heart-line' }
  ]

  const datePresets = [
    { key: '7d' as const, label: '近7天' },
    { key: '30d' as const, label: '近30天' },
    { key: '90d' as const, label: '近90天' }
  ]

  const fmtDate = (d: Date) => {
    const y = d.getFullYear()
    const m = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    return `${y}-${m}-${day}`
  }

  const buildRange = (preset: '7d' | '30d' | '90d'): [string, string] => {
    const end = new Date()
    const start = new Date()
    if (preset === '7d') start.setDate(end.getDate() - 6)
    else if (preset === '30d') start.setDate(end.getDate() - 29)
    else start.setDate(end.getDate() - 89)
    return [fmtDate(start), fmtDate(end)]
  }

  const searchForm = reactive({
    dateRange: buildRange('30d') as string[]
  })

  const drugStats = reactive({ totalSales: 0, totalQuantity: 0, totalDrugs: 0 })
  const drugRanking = ref<
    Array<{ name: string; spec: string; unit: string; sales: number; quantity: number }>
  >([])

  const doctorStats = reactive({ totalVisits: 0, avgVisits: 0, doctorCount: 0 })
  const doctorRanking = ref<Array<{ name: string; visits: number }>>([])
  const doctorRows = ref<
    Array<{ name: string; visits: number; prescriptions: number; passRate: number }>
  >([])

  const patientStats = reactive({
    totalPatients: 0,
    monthlyNew: 0,
    totalVisits: 0,
    returningPatients: 0,
    returnRate: 0
  })
  const patientTrend = ref<Array<{ date: string; count: number }>>([])

  const formatMoney = (value: number) =>
    Number(value || 0).toLocaleString('zh-CN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    })

  const formatNumber = (value: number) =>
    Number(value || 0).toLocaleString('zh-CN', { maximumFractionDigits: 2 })

  const drugChartLabels = computed(() => [...drugRanking.value].reverse().map((item) => item.name))
  const drugChartValues = computed(() => [...drugRanking.value].reverse().map((item) => item.sales))

  const doctorChartLabels = computed(() => doctorRanking.value.map((item) => item.name))
  const doctorChartValues = computed(() => doctorRanking.value.map((item) => item.visits))

  const patientChartLabels = computed(() => patientTrend.value.map((item) => item.date))
  const patientChartValues = computed(() => patientTrend.value.map((item) => item.count))

  const dateParams = () => {
    const params: Record<string, string> = {}
    if (searchForm.dateRange?.length === 2) {
      params.start_date = searchForm.dateRange[0]
      params.end_date = searchForm.dateRange[1]
    }
    return params
  }

  const loadDrugData = async () => {
    loading.value = true
    try {
      const res = (await fetchGetDrugSalesReport(dateParams())) as any
      Object.assign(drugStats, {
        totalSales: Number(res.total_sales || 0),
        totalQuantity: Number(res.total_quantity || 0),
        totalDrugs: Number(res.total_drugs || 0)
      })
      drugRanking.value = Array.isArray(res.ranking)
        ? res.ranking.map((item: any) => ({
            name: String(item.name || '未知药品'),
            spec: String(item.spec || ''),
            unit: String(item.unit || ''),
            sales: Number(item.sales || 0),
            quantity: Number(item.quantity || 0)
          }))
        : []
    } catch (error) {
      console.error('获取药品销售报表失败:', error)
      ElMessage.error('获取药品销售报表失败')
    } finally {
      loading.value = false
    }
  }

  const loadDoctorData = async () => {
    loading.value = true
    try {
      const res = (await fetchGetDoctorVisitReport(dateParams())) as any
      Object.assign(doctorStats, {
        totalVisits: Number(res.total_visits || 0),
        avgVisits: Number(res.avg_visits || 0),
        doctorCount: Number(res.doctor_count || 0)
      })
      doctorRanking.value = Array.isArray(res.ranking)
        ? res.ranking.map((item: any) => ({
            name: String(item.name || '未知医师'),
            visits: Number(item.visits || 0)
          }))
        : []
      doctorRows.value = Array.isArray(res.doctor_data)
        ? res.doctor_data.map((item: any) => ({
            name: String(item.doctor?.real_name || item.doctor?.username || '未知医师'),
            visits: Number(item.visit_count || 0),
            prescriptions: Number(item.prescription_count || 0),
            passRate: Number(item.prescription_pass_rate || 0)
          }))
        : []
    } catch (error) {
      console.error('获取医生接诊量报表失败:', error)
      ElMessage.error('获取医生接诊量报表失败')
    } finally {
      loading.value = false
    }
  }

  const loadPatientData = async () => {
    loading.value = true
    try {
      const res = (await fetchGetPatientGrowthReport({ ...dateParams(), type: 'daily' })) as any
      Object.assign(patientStats, {
        totalPatients: Number(res.total_patients || 0),
        monthlyNew: Number(res.monthly_new || 0),
        totalVisits: Number(res.total_visits || 0),
        returningPatients: Number(res.returning_patients || 0),
        returnRate: Number(res.return_rate || 0)
      })
      patientTrend.value = Array.isArray(res.trend)
        ? res.trend.map((item: any) => ({
            date: String(item.date),
            count: Number(item.count || 0)
          }))
        : []
    } catch (error) {
      console.error('获取患者增长报表失败:', error)
      ElMessage.error('获取患者增长报表失败')
    } finally {
      loading.value = false
    }
  }

  const loadCurrentTab = () => {
    if (activeTab.value === 'drug') loadDrugData()
    else if (activeTab.value === 'doctor') loadDoctorData()
    else loadPatientData()
  }

  const applyPreset = (preset: '7d' | '30d' | '90d') => {
    activePreset.value = preset
    searchForm.dateRange = buildRange(preset)
    loadCurrentTab()
  }

  const handleDateManualChange = () => {
    activePreset.value = 'custom'
    loadCurrentTab()
  }

  onMounted(() => loadCurrentTab())
</script>

<style scoped lang="scss">
  .business-page {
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

  .filter-right {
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

  .btn-icon {
    margin-right: 4px;
    font-size: 14px;
  }

  .kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;

    &.kpi-grid--four {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  .kpi-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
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

    small {
      font-size: 13px;
      font-weight: 500;
      color: var(--el-text-color-secondary);
    }
  }

  .kpi-sub {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(320px, 1fr);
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

  .rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border-radius: 50%;

    &.is-rank-1 {
      color: #fff;
      background: #f59e0b;
    }

    &.is-rank-2 {
      color: #fff;
      background: #64748b;
    }

    &.is-rank-3 {
      color: #fff;
      background: #b45309;
    }
  }

  .cell-title {
    overflow: hidden;
    font-weight: 500;
    color: var(--el-text-color-primary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .cell-sub {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .num-strong {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  @media (width <= 1120px) {
    .kpi-grid,
    .kpi-grid.kpi-grid--four {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .content-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 640px) {
    .kpi-grid,
    .kpi-grid.kpi-grid--four {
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
