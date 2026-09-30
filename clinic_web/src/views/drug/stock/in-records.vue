<!-- 入库记录页面 -->
<template>
  <div class="in-records-page">
    <ElCard class="art-table-card" shadow="never">
      <template #header>
        <div class="card-header">
          <span>入库记录</span>
          <ElButton type="primary" @click="handleAdd" v-ripple>
            <template #icon>
              <i class="i-ep-plus" />
            </template>
            药品入库
          </ElButton>
        </div>
      </template>

      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData" />

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />
    </ElCard>

    <!-- 入库弹窗 -->
    <InDialog v-model:visible="dialogVisible" @success="handleSuccess" />
  </div>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetInStockList } from '@/api/drug'
  import InDialog from './modules/in-dialog.vue'

  defineOptions({ name: 'StockInRecords' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const dialogVisible = ref(false)

  // 使用 useTable hook 管理入库记录
  const {
    columns,
    columnChecks,
    data,
    loading,
    pagination,
    handleSizeChange,
    handleCurrentChange,
    refreshData
  } = useTable({
    core: {
      apiFn: fetchGetInStockList,
      apiParams: { clinic_id: clinicId.value, page: 1, page_size: 20 },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'clinic.name',
          width: 160,
          label: '诊所',
          formatter: (row: any) => row?.clinic?.name || '-'
        },
        {
          prop: 'drug.name',
          label: '药品名称',
          minWidth: 150,
          formatter: (row: any) => row?.drug?.name || '-'
        },
        {
          prop: 'drug.spec',
          label: '规格',
          width: 120,
          formatter: (row: any) => row?.drug?.spec || '-'
        },
        {
          prop: 'quantity',
          label: '数量',
          width: 80,
          formatter: (row: any) => `${row.quantity || 0} ${row.drug?.unit || ''}`
        },
        {
          prop: 'purchase_price',
          label: '采购单价',
          width: 100,
          formatter: (row: any) => `¥${row.purchase_price || 0}`
        },
        {
          prop: 'sell_price',
          label: '销售单价',
          width: 100,
          formatter: (row: any) => `¥${row.sell_price || 0}`
        },
        { prop: 'batch_no', label: '批次号', width: 120 },
        {
          prop: 'production_date',
          label: '生产日期',
          width: 120
        },
        { prop: 'expiry_date', label: '有效期', width: 120 },
        { prop: 'manufacturer', label: '生产厂家', width: 150 },
        { prop: 'supplier', label: '供应商', width: 120 },
        {
          prop: 'operator.real_name',
          label: '操作人',
          width: 100,
          formatter: (row: any) => row.operator?.real_name || '-'
        },
        { prop: 'in_time', label: '入库时间', minWidth: 180 }
      ]
    }
  })

  // 打开入库弹窗
  const handleAdd = () => {
    dialogVisible.value = true
  }

  // 入库成功
  const handleSuccess = () => {
    refreshData()
  }
</script>

<style scoped lang="scss">
  .in-records-page {
    height: 100%;
    display: flex;
    flex-direction: column;

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    :deep(.art-table-card) {
      flex: 1;
      margin-top: 0;
    }
  }
</style>
