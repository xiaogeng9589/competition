<!-- 药品管理页面 -->
<!-- art-full-height 自动计算出页面剩余高度 -->
<!-- art-table-card 一个符合系统样式的 class，同时自动撑满剩余高度 -->
<template>
  <div class="drug-page art-full-height">
    <!-- 搜索栏 -->
    <DrugSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams"></DrugSearch>

    <ElCard class="art-table-card" shadow="never">
      <!-- 表格头部 -->
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElSpace wrap>
            <ElButton v-auth="'drug.list.add'" @click="showDialog('add')" v-ripple
              >新增药品</ElButton
            >
          </ElSpace>
        </template>
      </ArtTableHeader>

      <!-- 表格 -->
      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @selection-change="handleSelectionChange"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      >
      </ArtTable>

      <!-- 药品弹窗 -->
      <DrugDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :drug-data="currentDrugData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import DrugSearch from './modules/drug-search.vue'
  import DrugDialog from './modules/drug-dialog.vue'
  import { ElTag, ElMessageBox, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'
  import { h } from 'vue'
  import { fetchGetDrugList, fetchDeleteDrug, fetchOfflineDrug, fetchOnlineDrug } from '@/api/drug'

  defineOptions({ name: 'Drug' })

  interface DrugListItem {
    id: number
    name: string
    spec: string
    manufacturer: string
    batch_no: string
    expiry_date: string
    purchase_price: number
    sell_price: number
    stock: number
    type: string
    warning_stock: number
    clinic_id?: number
    clinic?: { id: number; name: string }
    status: number
  }

  // 弹窗相关
  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentDrugData = ref<Partial<DrugListItem>>({})

  // 选中行
  const selectedRows = ref<DrugListItem[]>([])

  // 搜索表单
  const searchForm = ref({
    name: undefined,
    status: undefined
  })

  // 药品状态配置
  const DRUG_STATUS_CONFIG = {
    '1': { type: 'success' as const, text: '上架' },
    '0': { type: 'danger' as const, text: '下架' }
  } as const

  /**
   * 获取药品状态配置
   */
  const getDrugStatusConfig = (status: number) => {
    const key = String(status) as '1' | '0'
    return (
      DRUG_STATUS_CONFIG[key] || {
        type: 'info' as const,
        text: '未知'
      }
    )
  }

  const {
    columns,
    columnChecks,
    data,
    loading,
    pagination,
    getData,
    searchParams,
    resetSearchParams,
    handleSizeChange,
    handleCurrentChange,
    refreshData
  } = useTable<typeof fetchGetDrugList>({
    // 核心配置
    core: {
      apiFn: async (params) => {
        // 调用真实 API 获取药品列表
        const response: any = await fetchGetDrugList({
          name: params.name,
          status: params.status,
          per_page: params.size,
          page: params.current
        })

        // 转换响应格式以适配表格组件
        return {
          list: response?.list || [],
          total: response?.total || 0,
          current: params.current,
          size: params.size,
          page: params.current
        }
      },
      apiParams: {
        current: 1,
        size: 20,
        ...searchForm.value
      },
      columnsFactory: () => [
        { type: 'selection' as const }, // 勾选列
        {
          prop: 'name',
          label: '药品名称',
          width: 200
        },
        {
          prop: 'spec',
          label: '规格',
          width: 150
        },
        {
          prop: 'manufacturer',
          label: '生产厂家',
          width: 180
        },
        {
          prop: 'batch_no',
          label: '批号',
          width: 120
        },
        {
          prop: 'expiry_date',
          label: '有效期',
          width: 120
        },
        {
          prop: 'purchase_price',
          label: '进价',
          width: 100,
          formatter: (row: any) => `¥${row.purchase_price}`
        },
        {
          prop: 'sell_price',
          label: '售价',
          width: 100,
          formatter: (row: any) => `¥${row.sell_price}`
        },
        {
          prop: 'stock',
          label: '库存',
          width: 100
        },
        {
          prop: 'type',
          label: '药品类型',
          width: 120
        },
        {
          prop: 'warning_stock',
          label: '预警库存',
          width: 120
        },
        {
          prop: 'clinic',
          label: '所属诊所',
          width: 150,
          formatter: (row: any) => {
            if (row.clinic && typeof row.clinic === 'object') {
              return row.clinic.name
            } else if (row.clinic_id) {
              return `诊所ID: ${row.clinic_id}`
            }
            return '无'
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 100,
          formatter: (row: any) => {
            const statusConfig = getDrugStatusConfig(row.status)
            return h(ElTag, { type: statusConfig.type }, () => statusConfig.text)
          }
        },
        {
          prop: 'operation',
          label: '操作',
          width: 160,
          fixed: 'right' as const, // 固定列
          formatter: (row: any) =>
            h('div', [
              h(ArtButtonTable, {
                type: 'edit',
                onClick: () => showDialog('edit', row)
              }),
              h(ArtButtonTable, {
                type: 'delete',
                onClick: () => deleteDrug(row)
              }),
              h(ArtButtonTable, {
                type: 'edit',
                text: row.status === 1 ? '下架' : '上架',
                onClick: () => toggleStatus(row)
              })
            ])
        }
      ]
    }
  })

  /**
   * 搜索处理
   */
  const handleSearch = () => {
    console.log(searchForm.value)
    // 搜索参数赋值
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  /**
   * 显示药品弹窗
   */
  const showDialog = (type: DialogType, row?: DrugListItem): void => {
    console.log('打开弹窗:', { type, row })
    dialogType.value = type
    currentDrugData.value = row || {}
    nextTick(() => {
      dialogVisible.value = true
    })
  }

  /**
   * 删除药品
   */
  const deleteDrug = async (row: DrugListItem): Promise<void> => {
    console.log('删除药品:', row)
    try {
      await ElMessageBox.confirm(`确定要删除该药品吗？`, '删除药品', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'error'
      })

      // 调用删除 API
      await fetchDeleteDrug(row.id)
      ElMessage.success('删除成功')
      refreshData()
    } catch (error) {
      if (error !== 'cancel') {
        console.error('删除失败:', error)
        ElMessage.error('删除失败')
      }
    }
  }

  /**
   * 切换药品状态
   */
  const toggleStatus = async (row: DrugListItem): Promise<void> => {
    console.log('切换药品状态:', row)
    const action = row.status === 1 ? '下架' : '上架'
    try {
      await ElMessageBox.confirm(`确定要${action}该药品吗？`, `${action}药品`, {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })

      // 调用相应的 API
      if (action === '下架') {
        await fetchOfflineDrug(row.id)
      } else {
        await fetchOnlineDrug(row.id)
      }

      ElMessage.success(`${action}成功`)
      refreshData()
    } catch (error) {
      if (error !== 'cancel') {
        console.error(`${action}失败:`, error)
        ElMessage.error(`${action}失败`)
      }
    }
  }

  /**
   * 处理弹窗提交事件
   */
  const handleDialogSubmit = async () => {
    try {
      dialogVisible.value = false
      currentDrugData.value = {}
      // 刷新页面数据
      refreshData()
    } catch (error) {
      console.error('提交失败:', error)
    }
  }

  /**
   * 处理表格行选择变化
   */
  const handleSelectionChange = (selection: DrugListItem[]): void => {
    selectedRows.value = selection
    console.log('选中行数据:', selectedRows.value)
  }
</script>

<style scoped>
  .drug-page {
    padding: 16px;
  }
</style>
