<!-- 诊所列表页面 -->
<template>
  <div class="clinic-page art-full-height">
    <ClinicSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams" />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
      </ArtTableHeader>

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />

      <ClinicDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :clinic-data="currentData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetClinicList, fetchDeleteClinic } from '@/api/clinic'
  import ClinicSearch from './modules/clinic-search.vue'
  import ClinicDialog from './modules/clinic-dialog.vue'
  import { ElTag, ElMessageBox, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'
  import { h } from 'vue'

  defineOptions({ name: 'ClinicList' })

  const { hasAuth } = useAuth()

  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})

  const searchForm = ref({
    name: undefined,
    clinic_type: undefined,
    status: undefined
  })

  // 诊所类型映射
  const clinicTypeMap: Record<number, string> = {
    1: '综合诊所',
    2: '中医诊所',
    3: '中西医结合',
    4: '口腔诊所',
    5: '美容诊所',
    6: '社区卫生服务站',
    7: '其他'
  }

  // 状态 Tag 颜色映射
  const statusTagMap: Record<number, { type: string; text: string }> = {
    0: { type: 'info', text: '待提交' },
    1: { type: 'warning', text: '待审核' },
    2: { type: 'warning', text: '审核中' },
    3: { type: 'success', text: '已通过' },
    4: { type: 'danger', text: '已驳回' },
    5: { type: 'info', text: '已停用' },
    6: { type: 'info', text: '已注销' }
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
  } = useTable<typeof fetchGetClinicList>({
    core: {
      apiFn: fetchGetClinicList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'clinic_code', label: '编码', width: 140 },
        { prop: 'name', label: '诊所名称', minWidth: 140 },
        {
          prop: 'clinic_type',
          label: '诊所类型',
          width: 120,
          formatter: (row: any) =>
            h(
              ElTag,
              { size: 'small' },
              () => row.clinic_type_text || clinicTypeMap[row.clinic_type] || '-'
            )
        },
        {
          prop: 'address',
          label: '地址',
          showOverflowTooltip: true,
          minWidth: 180,
          formatter: (row: any) => {
            const addr = [row.province, row.city, row.district, row.address]
              .filter(Boolean)
              .join(' ')
            return addr || row.address || '-'
          }
        },
        { prop: 'phone', label: '联系电话', width: 130 },
        {
          prop: 'principal',
          label: '负责人',
          minWidth: 120,
          formatter: (row: any) => {
            const name = row.principal_name || row.principal?.real_name
            if (!name) return '-'
            return h('div', { style: 'line-height: 1.5' }, [
              h('div', name),
              row.principal?.username
                ? h(
                    ElTag,
                    {
                      type: 'success',
                      size: 'small',
                      style: 'margin-top: 4px'
                    },
                    () => row.principal!.username
                  )
                : null
            ])
          }
        },
        {
          prop: 'hours',
          label: '营业时间',
          width: 140,
          formatter: (row: any) => {
            if (!row.hours) return '-'
            const match = row.hours.match(
              /(周[一二三四五六日]至周[一二三四五六日])\s*(\d{2}:\d{2}-\d{2}:\d{2})/
            )
            if (match) {
              return h('div', { style: 'line-height: 1.5' }, [
                h('div', match[1]),
                h('div', { style: 'color: #909399; font-size: 12px' }, match[2])
              ])
            }
            return row.hours
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 90,
          formatter: (row: any) => {
            const info = statusTagMap[row.status] || { type: 'info', text: '未知' }
            return h(
              ElTag,
              { type: info.type as any, size: 'small' },
              () => row.status_text || info.text
            )
          }
        },
        { prop: 'created_at', label: '创建时间', minWidth: 100 },
        {
          prop: 'operation',
          label: '操作',
          width: 160,
          fixed: 'right',
          formatter: (row: any) =>
            h('div', [
              hasAuth('CLINIC_VIEW')
                ? h(ArtButtonTable, {
                    type: 'view',
                    onClick: () => showDialog('view' as DialogType, row)
                  })
                : null,
              hasAuth('CLINIC_EDIT')
                ? h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
                : null,
              hasAuth('CLINIC_DELETE')
                ? h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) })
                : null
            ])
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showDialog = (type: DialogType, row?: any) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }

  const handleDelete = (row: any) => {
    ElMessageBox.confirm('确定要删除该诊所吗？', '删除诊所', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'error'
    }).then(async () => {
      try {
        await fetchDeleteClinic(row.id)
        ElMessage.success('删除成功')
        refreshData()
      } catch (error) {
        console.error('删除失败:', error)
      }
    })
  }

  const handleDialogSubmit = () => {
    console.log('对话框提交完成，准备刷新列表')
    dialogVisible.value = false
    currentData.value = {}
    nextTick(() => {
      refreshData()
      console.log('列表刷新完成')
    })
  }
</script>
