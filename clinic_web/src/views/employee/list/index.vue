<!-- 员工列表页面 -->
<template>
  <div class="employee-list-page art-full-height">
    <EmployeeSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams" />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton v-auth="'EMPLOYEE_CREATE'" type="primary" @click="showDialog('add')">
            <template #icon
              ><ElIcon><Plus /></ElIcon
            ></template>
            新增员工
          </ElButton>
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

      <EmployeeDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :user-data="currentUserData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, h, reactive } from 'vue'
  import { Plus } from '@element-plus/icons-vue'
  import { ElMessage, ElMessageBox, ElTag, ElIcon, ElAvatar } from 'element-plus'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetUserList, fetchDeleteUser } from '@/api/system-manage'
  import EmployeeSearch from './modules/employee-search.vue'
  import EmployeeDialog from './modules/employee-dialog.vue'
  import type { DialogType } from '@/types'

  defineOptions({ name: 'EmployeeList' })

  const { hasAuth } = useAuth()

  const dialogVisible = ref(false)
  const dialogType = ref<DialogType>('add')
  const currentUserData = ref<any>({})

  const searchForm = ref({
    username: undefined,
    phone: undefined,
    role_id: undefined,
    status: '1'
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
  } = useTable({
    core: {
      apiFn: fetchGetUserList,
      apiParams: {
        page: 1,
        size: 20,
        ...searchForm.value
      },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号', align: 'center' },
        {
          prop: 'real_name',
          label: '姓名',
          width: 150,
          formatter: (row: any) => {
            return h(
              'div',
              { class: 'employee-name', style: 'display: flex; align-items: center;' },
              [
                h(ElAvatar, { size: 32, src: row.avatar }, () =>
                  (row.real_name || row.username || '').charAt(0)
                ),
                h(
                  'span',
                  { class: 'ml-2', style: 'margin-left: 8px;' },
                  row.real_name || row.username
                )
              ]
            )
          }
        },
        { prop: 'username', label: '用户名', width: 120 },
        {
          prop: 'gender',
          label: '性别',
          width: 80,
          align: 'center',
          formatter: (row: any) => {
            const type = row.gender === 1 ? 'primary' : row.gender === 2 ? 'danger' : 'info'
            const text = row.gender === 1 ? '男' : row.gender === 2 ? '女' : '未知'
            return h(ElTag, { type, size: 'small' }, () => text)
          }
        },
        { prop: 'phone', label: '手机号', width: 130 },
        {
          prop: 'role',
          label: '角色',
          width: 120,
          formatter: (row: any) => {
            return h(ElTag, { type: 'warning', size: 'small' }, () => row.role?.name || '无角色')
          }
        },
        {
          prop: 'clinic',
          label: '所属诊所',
          minWidth: 140,
          formatter: (row: any) => {
            return row.clinic?.name || '无'
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 80,
          align: 'center',
          formatter: (row: any) => {
            const isWorking = Number(row.status) === 1
            return h(ElTag, { type: isWorking ? 'success' : 'danger', size: 'small' }, () =>
              isWorking ? '在职' : '离职'
            )
          }
        },
        { prop: 'created_at', label: '入职时间', width: 170 },
        {
          prop: 'operation',
          label: '操作',
          width: 200,
          fixed: 'right',
          align: 'center',
          formatter: (row: any) => {
            return h('div', [
              hasAuth('EMPLOYEE_EDIT')
                ? h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
                : null,
              hasAuth('EMPLOYEE_VIEW')
                ? h(ArtButtonTable, { type: 'view', onClick: () => showDialog('view', row) })
                : null,
              hasAuth('EMPLOYEE_DELETE')
                ? h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) })
                : null
            ])
          }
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
    currentUserData.value = row ? { ...row } : {}
    dialogVisible.value = true
  }

  const handleDelete = (row: any) => {
    ElMessageBox.confirm('确定要删除该员工吗？', '删除员工', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }).then(async () => {
      try {
        await fetchDeleteUser(row.id)
        ElMessage.success('删除成功')
        refreshData()
      } catch (error) {
        console.error('删除失败:', error)
      }
    })
  }

  const handleDialogSubmit = () => {
    dialogVisible.value = false
    refreshData()
  }
</script>

<style scoped>
  .employee-list-page {
    padding: 0;
  }
</style>
