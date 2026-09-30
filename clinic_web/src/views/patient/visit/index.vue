<!-- 就诊记录页面 -->
<template>
  <div class="visit-page art-full-height">
    <VisitSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams" />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton @click="showDialog('add')" v-ripple>新增就诊记录</ElButton>
        </template>
      </ArtTableHeader>

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />

      <VisitDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :visit-data="currentData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { fetchGetVisitRecordList } from '@/api/patient'
  import VisitSearch from './modules/visit-search.vue'
  import VisitDialog from './modules/visit-dialog.vue'
  import { ElTag } from 'element-plus'
  import { DialogType } from '@/types'
  import { h } from 'vue'

  defineOptions({ name: 'VisitRecord' })

  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})

  const searchForm = ref({
    patient_name: undefined,
    doctor_name: undefined,
    visit_date: undefined
  })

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
  } = useTable<typeof fetchGetVisitRecordList>({
    core: {
      apiFn: fetchGetVisitRecordList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'patient',
          label: '患者姓名',
          // width: 100,
          formatter: (row: any) => row.patient?.name || '-'
        },
        {
          prop: 'doctor',
          label: '医生',
          // width: 100,
          formatter: (row: any) => row.doctor?.real_name || '-'
        },
        { prop: 'complaint', label: '主诉', minWidth: 200 },
        { prop: 'diagnosis', label: '诊断结果', minWidth: 200 },
        {
          prop: 'status',
          label: '状态',
          // width: 100,
          formatter: (row: any) => {
            const statusMap: Record<
              number,
              { text: string; type: 'success' | 'warning' | 'info' }
            > = {
              1: { text: '就诊中', type: 'info' },
              2: { text: '已完成', type: 'success' }
            }
            const config = statusMap[row.status] || { text: '未知', type: 'warning' as const }
            return h(ElTag, { type: config.type }, () => config.text)
          }
        },
        {
          prop: 'created_at',
          label: '就诊时间',
          minWidth: 180
        },
        {
          prop: 'operation',
          label: '操作',
          width: 160,
          fixed: 'right',
          formatter: (row: any) =>
            h('div', [
              h(ArtButtonTable, {
                type: 'view',
                onClick: () => showDialog('view' as DialogType, row)
              })
            ])
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showDialog = (type: DialogType, row?: Record<string, any>) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }

  const handleDialogSubmit = () => {
    dialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
</script>
