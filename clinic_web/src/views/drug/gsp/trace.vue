<template>
  <div class="gsp-sub-page">
    <div class="search-bar">
      <ElForm :inline="true" :model="searchForm">
        <ElFormItem label="药品名称">
          <ElInput
            v-model="searchForm.drug_name"
            placeholder="请输入药品名称"
            clearable
            @clear="refreshData"
          />
        </ElFormItem>
        <ElFormItem label="追溯类型">
          <ElSelect
            v-model="searchForm.trace_type"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="入库" value="in" />
            <ElOption label="出库" value="out" />
            <ElOption label="盘点" value="check" />
            <ElOption label="养护" value="maintenance" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="批次号">
          <ElInput
            v-model="searchForm.batch_no"
            placeholder="请输入批次号"
            clearable
            @clear="refreshData"
          />
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="refreshData">查询</ElButton>
        </ElFormItem>
      </ElForm>
    </div>

    <ElCard class="art-table-card" shadow="never">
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
  </div>
</template>

<script setup lang="ts">
  import { computed, ref, h } from 'vue'
  import { ElTag } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetTraceList } from '@/api/drug-gsp'

  defineOptions({ name: 'GspTrace' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const searchForm = ref({
    drug_name: '',
    trace_type: '',
    batch_no: ''
  })

  const traceTypeMap: Record<string, { text: string; type: string }> = {
    in: { text: '入库', type: 'success' },
    out: { text: '出库', type: 'warning' },
    check: { text: '盘点', type: 'info' },
    maintenance: { text: '养护', type: '' }
  }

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
      apiFn: fetchGetTraceList,
      apiParams: { clinic_id: clinicId.value, page: 1, page_size: 20 },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'drug.name',
          label: '药品名称',
          minWidth: 140,
          formatter: (row: any) => row?.drug?.name || '-'
        },
        {
          prop: 'batch.batch_no',
          label: '批次号',
          width: 120,
          formatter: (row: any) => row?.batch?.batch_no || '-'
        },
        {
          prop: 'trace_type',
          label: '操作类型',
          width: 90,
          formatter: (row: any) => {
            const info = traceTypeMap[row.trace_type] || { text: row.trace_type, type: 'info' }
            return h(ElTag, { type: info.type as any, size: 'small' }, () => info.text)
          }
        },
        {
          prop: 'quantity',
          label: '数量',
          width: 80,
          formatter: (row: any) => row.quantity || 0
        },
        {
          prop: 'balance',
          label: '结余',
          width: 80,
          formatter: (row: any) => row.balance || 0
        },
        { prop: 'remark', label: '备注', minWidth: 180 },
        {
          prop: 'operator',
          label: '操作人',
          width: 90,
          formatter: (row: any) => row?.operator?.real_name || '-'
        },
        { prop: 'operate_time', label: '操作时间', width: 170 }
      ]
    }
  })
</script>

<style scoped lang="scss">
  .gsp-sub-page {
    height: 100%;
    display: flex;
    flex-direction: column;

    .search-bar {
      flex-shrink: 0;
      margin-bottom: 12px;
    }

    :deep(.art-table-card) {
      flex: 1;
      margin-top: 0;
    }
  }
</style>
