<!-- 库存预警页面 -->
<template>
  <div class="stock-alert-page">
    <ElTabs v-model="activeTab" @tab-change="handleTabChange">
      <!-- 效期预警 -->
      <ElTabPane label="效期预警" name="expiry">
        <ElCard class="art-table-card" shadow="never">
          <ArtTableHeader
            v-model:columns="expiryColumnChecks"
            :loading="expiryLoading"
            @refresh="loadExpiryAlerts"
          >
            <template #left>
              <ElRadioGroup v-model="expiryDays" @change="loadExpiryAlerts">
                <ElRadioButton v-for="days in expiryDayOptions" :key="days" :label="days">
                  {{ days }}天内{{ days === defaultExpiryDays ? ' · 默认' : '' }}
                </ElRadioButton>
              </ElRadioGroup>
            </template>
          </ArtTableHeader>

          <ArtTable
            :loading="expiryLoading"
            :data="expiryData"
            :columns="expiryColumns"
            :pagination="expiryPagination"
            @pagination:size-change="handleExpiryPageChange"
            @pagination:current-change="handleExpiryCurrentChange"
          />
        </ElCard>
      </ElTabPane>

      <!-- 库存预警 -->
      <ElTabPane label="库存预警" name="stock">
        <ElCard class="art-table-card" shadow="never">
          <ArtTableHeader
            v-model:columns="stockColumnChecks"
            :loading="stockLoading"
            @refresh="loadStockAlerts"
          />

          <ArtTable
            :loading="stockLoading"
            :data="stockData"
            :columns="stockColumns"
            :pagination="stockPagination"
            @pagination:size-change="handleStockPageChange"
            @pagination:current-change="handleStockCurrentChange"
          />
        </ElCard>
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, onMounted, h } from 'vue'
  import { ElMessage, ElTag } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetExpiryAlerts, fetchGetStockAlerts } from '@/api/drug'
  import { fetchClinicSettings } from '@/api/clinic-settings'

  interface ColumnOption {
    type?: 'index' | 'selection' | 'expand' | 'globalIndex'
    prop?: string
    label?: string
    width?: number
    minWidth?: number
    formatter?: (row: any) => any
    fixed?: 'left' | 'right' | boolean
  }

  defineOptions({ name: 'StockAlert' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  // Tab 切换
  const activeTab = ref('expiry')

  // 效期预警天数
  const expiryDays = ref(30)
  const defaultExpiryDays = ref(30)
  const expiryDayOptions = computed(() =>
    [...new Set([30, 60, 90, defaultExpiryDays.value])].sort((a, b) => a - b)
  )

  // ========== 效期预警 ==========
  const expiryLoading = ref(false)
  const expiryData = ref<any[]>([])
  const expiryPagination = ref({
    page: 1,
    size: 15,
    total: 0
  })

  const expiryColumnChecks = ref<ColumnOption[]>([])

  const expiryColumns = computed<ColumnOption[]>(() => [
    { type: 'index' as const, width: 60, label: '序号' },
    { prop: 'drug_name', label: '药品名称', minWidth: 150 },
    { prop: 'spec', label: '规格', width: 120 },
    { prop: 'batch_no', label: '批次号', width: 150 },
    {
      prop: 'stock',
      label: '库存数量',
      width: 100,
      formatter: (row: any) => `${row.stock} ${row.unit || ''}`
    },
    { prop: 'expiry_date', label: '有效期至', width: 120 },
    {
      prop: 'days_to_expiry',
      label: '剩余天数',
      width: 120,
      formatter: (row: any) => {
        const days = row.days_to_expiry
        let type: 'danger' | 'warning' | 'success' = 'success'

        if (days <= 0) {
          type = 'danger'
        } else if (days <= 7) {
          type = 'danger'
        } else if (days <= 30) {
          type = 'warning'
        }

        return h(ElTag, { type }, () => `${days} 天`)
      }
    },
    {
      prop: 'status',
      label: '状态',
      width: 100,
      formatter: (row: any) => {
        const days = row.days_to_expiry
        let text = '正常'
        let type: 'danger' | 'warning' | 'success' = 'success'

        if (days <= 0) {
          text = '已过期'
          type = 'danger'
        } else if (days <= 7) {
          text = '紧急'
          type = 'danger'
        } else if (days <= 30) {
          text = '警告'
          type = 'warning'
        }

        return h(ElTag, { type }, () => text)
      }
    },
    { prop: 'manufacturer', label: '生产厂家', minWidth: 150 }
  ])

  // 加载效期预警
  const loadExpiryAlerts = async () => {
    expiryLoading.value = true
    try {
      const alerts = await fetchGetExpiryAlerts({
        clinic_id: clinicId.value,
        warning_days: expiryDays.value
      })

      // 分页处理
      const start = (expiryPagination.value.page - 1) * expiryPagination.value.size
      const end = start + expiryPagination.value.size
      expiryData.value = (alerts || []).slice(start, end)
      expiryPagination.value.total = (alerts || []).length
    } catch (error) {
      console.error('获取效期预警失败:', error)
      ElMessage.error('获取效期预警失败')
    } finally {
      expiryLoading.value = false
    }
  }

  const handleExpiryPageChange = (size: number) => {
    expiryPagination.value.size = size
    loadExpiryAlerts()
  }

  const handleExpiryCurrentChange = (page: number) => {
    expiryPagination.value.page = page
    loadExpiryAlerts()
  }

  // ========== 库存预警 ==========
  const stockLoading = ref(false)
  const stockData = ref<any[]>([])
  const stockPagination = ref({
    page: 1,
    size: 15,
    total: 0
  })

  const stockColumnChecks = ref<ColumnOption[]>([])

  const stockColumns = computed<ColumnOption[]>(() => [
    { type: 'index' as const, width: 60, label: '序号' },
    { prop: 'drug_name', label: '药品名称', minWidth: 150 },
    { prop: 'spec', label: '规格', width: 120 },
    {
      prop: 'current_stock',
      label: '当前库存',
      width: 120,
      formatter: (row: any) => {
        const stock = row.current_stock || 0
        const minStock = row.min_stock || 0
        const type = stock <= minStock ? 'danger' : 'success'

        return h(ElTag, { type }, () => `${stock} ${row.unit || ''}`)
      }
    },
    {
      prop: 'min_stock',
      label: '最小库存',
      width: 100,
      formatter: (row: any) => `${row.min_stock || 0} ${row.unit || ''}`
    },
    {
      prop: 'max_stock',
      label: '最大库存',
      width: 100,
      formatter: (row: any) => `${row.max_stock || 0} ${row.unit || ''}`
    },
    {
      prop: 'alert_type',
      label: '预警类型',
      width: 120,
      formatter: (row: any) => {
        const currentStock = row.current_stock || 0
        const minStock = row.min_stock || 0
        const maxStock = row.max_stock || 0

        let text = '正常'
        let type: 'danger' | 'warning' | 'success' = 'success'

        if (currentStock <= 0) {
          text = '缺货'
          type = 'danger'
        } else if (currentStock <= minStock) {
          text = '库存不足'
          type = 'danger'
        } else if (maxStock > 0 && currentStock >= maxStock) {
          text = '库存过量'
          type = 'warning'
        }

        return h(ElTag, { type }, () => text)
      }
    },
    { prop: 'manufacturer', label: '生产厂家', minWidth: 150 },
    {
      prop: 'purchase_price',
      label: '采购价',
      width: 100,
      formatter: (row: any) => `¥${row.purchase_price || 0}`
    }
  ])

  // 加载库存预警
  const loadStockAlerts = async () => {
    stockLoading.value = true
    try {
      const alerts = await fetchGetStockAlerts({
        clinic_id: clinicId.value
      })

      // 分页处理
      const start = (stockPagination.value.page - 1) * stockPagination.value.size
      const end = start + stockPagination.value.size
      stockData.value = (alerts || []).slice(start, end)
      stockPagination.value.total = (alerts || []).length
    } catch (error) {
      console.error('获取库存预警失败:', error)
      ElMessage.error('获取库存预警失败')
    } finally {
      stockLoading.value = false
    }
  }

  const handleStockPageChange = (size: number) => {
    stockPagination.value.size = size
    loadStockAlerts()
  }

  const handleStockCurrentChange = (page: number) => {
    stockPagination.value.page = page
    loadStockAlerts()
  }

  // Tab 切换
  const handleTabChange = (tabName: string | number) => {
    if (tabName === 'expiry') {
      loadExpiryAlerts()
    } else if (tabName === 'stock') {
      loadStockAlerts()
    }
  }

  onMounted(async () => {
    try {
      const settings = await fetchClinicSettings()
      defaultExpiryDays.value = settings.inventory.expiry_warning_days
      expiryDays.value = defaultExpiryDays.value
    } catch {
      // 设置读取失败时沿用 30 天默认值，预警列表仍可使用。
    }
    await loadExpiryAlerts()
  })
</script>

<style scoped lang="scss">
  .stock-alert-page {
    height: 100%;
    display: flex;
    flex-direction: column;

    :deep(.el-tabs) {
      flex: 1;
      display: flex;
      flex-direction: column;

      .el-tabs__content {
        flex: 1;
        overflow: hidden;
        display: flex;
        flex-direction: column;

        .el-tab-pane {
          height: 100%;
          display: flex;
          flex-direction: column;
        }
      }
    }

    :deep(.art-table-card) {
      flex: 1;
      margin-top: 0;
    }
  }
</style>
