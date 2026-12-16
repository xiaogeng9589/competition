<!-- 科室管理页面 -->
<template>
  <div class="department-page art-full-height">
    <DepartmentSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams" />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton v-auth="'DEPARTMENT_CREATE'" @click="showDialog('add')" v-ripple>{{
            t('clinic.department.create')
          }}</ElButton>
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

      <DepartmentDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :department-data="currentData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetDepartmentList, fetchDeleteDepartment } from '@/api/clinic'
  import DepartmentSearch from './modules/department-search.vue'
  import DepartmentDialog from './modules/department-dialog.vue'
  import { ElMessageBox, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'
  import { h } from 'vue'
  import { useI18n } from 'vue-i18n'

  defineOptions({ name: 'Department' })

  const { t, locale } = useI18n()
  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Api.Clinic.DepartmentItem | Record<string, any>>({})
  const { hasAuth } = useAuth()
  const workspace = useWorkspaceStore()

  const searchForm = ref({
    clinic_id: undefined,
    name: undefined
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
    refreshData,
    resetColumns
  } = useTable<typeof fetchGetDepartmentList>({
    core: {
      apiFn: fetchGetDepartmentList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: t('table.column.index') },
        { prop: 'name', label: t('clinic.department.name'), minWidth: 150 },
        ...(workspace.type === 'clinic'
          ? []
          : [
              {
                prop: 'clinic',
                label: t('clinic.department.clinic'),
                minWidth: 150,
                formatter: (row: Api.Clinic.DepartmentItem) => row.clinic?.name || '-'
              }
            ]),
        {
          prop: 'description',
          label: t('clinic.department.description'),
          minWidth: 200
        },
        { prop: 'sort', label: t('clinic.department.sort'), width: 80 },
        ...(workspace.type === 'clinic'
          ? []
          : [{ prop: 'created_at', label: t('clinic.department.createdAt'), minWidth: 180 }]),
        {
          prop: 'operation',
          label: t('clinic.department.actions'),
          width: 126,
          fixed: workspace.type === 'clinic' ? false : 'right',
          formatter: (row: Api.Clinic.DepartmentItem) => {
            const buttons = []

            if (hasAuth('DEPARTMENT_EDIT')) {
              buttons.push(
                h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
              )
            }
            if (hasAuth('DEPARTMENT_DELETE')) {
              buttons.push(h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) }))
            }
            return h('div', buttons)
          }
        }
      ]
    }
  })

  watch(locale, () => resetColumns?.())

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showDialog = (type: DialogType, row?: Api.Clinic.DepartmentItem) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }

  const handleDelete = (row: Api.Clinic.DepartmentItem) => {
    ElMessageBox.confirm(t('clinic.department.deleteConfirm'), t('clinic.department.deleteTitle'), {
      confirmButtonText: t('common.confirm'),
      cancelButtonText: t('common.cancel'),
      type: 'error'
    }).then(async () => {
      try {
        await fetchDeleteDepartment(row.id)
        ElMessage.success(t('clinic.department.deleteSuccess'))
        refreshData()
      } catch (error) {
        console.error('删除失败:', error)
      }
    })
  }

  const handleDialogSubmit = () => {
    dialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
</script>
