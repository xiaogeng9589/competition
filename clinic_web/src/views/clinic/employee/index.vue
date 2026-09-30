<!-- 用户管理页面 -->
<!-- art-full-height 自动计算出页面剩余高度 -->
<!-- art-table-card 一个符合系统样式的 class，同时自动撑满剩余高度 -->
<!-- 更多 useTable 使用示例请移步至 功能示例 下面的高级表格示例或者查看官方文档 -->
<!-- useTable 文档：https://www.artd.pro/docs/zh/guide/hooks/use-table.html -->
<template>
  <div class="user-page art-full-height">
    <!-- 搜索栏 -->
    <EmployeeSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams" />

    <ElCard class="art-table-card" shadow="never">
      <!-- 表格头部 -->
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElSpace wrap>
            <ElButton v-auth="'CLINIC_EMP_CREATE'" @click="showDialog('add')" v-ripple>新增用户</ElButton>
          </ElSpace>
        </template>
      </ArtTableHeader>

      <!-- 表格 -->
      <ArtTable :loading="loading" :data="data" :columns="columns" :pagination="pagination"
        @selection-change="handleSelectionChange" @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange">
      </ArtTable>

      <!-- 员工弹窗 -->
      <EmployeeDialog v-model:visible="dialogVisible" :type="dialogType" :user-data="currentUserData"
        @submit="handleDialogSubmit" />

      <!-- 排班弹窗 -->
      <ScheduleDialog v-model:visible="scheduleVisible" :employee-data="currentEmployeeData" />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
import { ACCOUNT_TABLE_DATA } from '@/mock/temp/formData'
import { useTable } from '@/hooks/core/useTable'
import { useAuth } from '@/hooks/core/useAuth'
import { fetchGetUserList, fetchDeleteUser } from '@/api/system-manage'
import EmployeeSearch from './modules/employee-search.vue'
import EmployeeDialog from './modules/employee-dialog.vue'
import ScheduleDialog from './modules/schedule-dialog.vue'
import { ElTag, ElMessageBox, ElImage, ElMessage, ElButton } from 'element-plus'
import { DialogType } from '@/types'
import { h, ref, nextTick } from 'vue'

defineOptions({ name: 'ClinicEmployee' })

type UserListItem = Api.SystemManage.UserListItem

// 权限检查
const { hasAuth } = useAuth()

// 弹窗相关
const dialogType = ref<DialogType>('add')
const dialogVisible = ref(false)
const currentUserData = ref<Partial<UserListItem>>({})

const scheduleVisible = ref(false)
const currentEmployeeData = ref<Partial<UserListItem>>({})

// 选中行
const selectedRows = ref<UserListItem[]>([])

// 搜索表单
const searchForm = ref({
  username: undefined,
  gender: undefined,
  phone: undefined,
  status: '1'
})

// 用户状态配置
const USER_STATUS_CONFIG = {
  '1': { type: 'success' as const, text: '在线' },
  '2': { type: 'info' as const, text: '离线' },
  '3': { type: 'warning' as const, text: '异常' },
  '4': { type: 'danger' as const, text: '注销' }
} as const

/**
 * 获取用户状态配置
 */
const getUserStatusConfig = (status: string) => {
  return (
    USER_STATUS_CONFIG[status as keyof typeof USER_STATUS_CONFIG] || {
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
} = useTable({
  // 核心配置
  core: {
    apiFn: fetchGetUserList,
    apiParams: {
      page: 1,
      size: 20,
      ...searchForm.value
    },
    // 自定义分页字段映射，未设置时将使用全局配置 tableConfig.ts 中的 paginationKey
    // paginationKey: {
    //   current: 'pageNum',
    //   size: 'pageSize'
    // },
    columnsFactory: () => [
      { type: 'selection' }, // 勾选列
      { type: 'index', width: 60, label: '序号' }, // 序号
      {
        prop: 'username',
        label: '用户名',
        width: 280,
        // visible: false, // 默认是否显示列
        formatter: (row) => {
          return h('div', { class: 'user flex-c' }, [
            h(ElImage, {
              class: 'size-9.5 rounded-md',
              src: row.avatar,
              previewSrcList: [row.avatar],
              // 图片预览是否插入至 body 元素上，用于解决表格内部图片预览样式异常
              previewTeleported: true
            }),
            h('div', { class: 'ml-2' }, [
              h('p', { class: 'user-name' }, row.username),
              h('p', { class: 'real-name' }, row.real_name)
            ])
          ])
        }
      },
      {
        prop: 'gender',
        label: '性别',
        sortable: true,
        formatter: (row) => {
          // 处理数字类型的 gender，使用 if-else 替代映射对象
          const genderValue = Number(row.gender) || 0
          if (genderValue === 1) {
            return h(ElTag, { type: 'primary', effect: 'light' }, () => '男')
          }
          if (genderValue === 2) {
            return h(ElTag, { type: 'danger', effect: 'light' }, () => '女')
          }
          return h(ElTag, { type: 'info', effect: 'light' }, () => '未知')
        }
      },
      { prop: 'phone', label: '手机号' },
      {
        prop: 'status',
        label: '状态',
        formatter: (row) => {
          const statusConfig = getUserStatusConfig(row.status)
          return h(ElTag, { type: statusConfig.type }, () => statusConfig.text)
        }
      },
      {
        prop: 'role',
        label: '角色',
        sortable: true,
        formatter: (row) => {
          // 处理对象类型的 role
          const roleName = typeof row.role === 'object' ? row.role.name : String(row.role)
          return h(ElTag, { type: 'info' }, () => roleName)
        }
      },
      {
        prop: 'clinic',
        label: '所属诊所',
        sortable: true,
        formatter: (row) => {
          // 处理对象类型的 clinic
          const clinicName = typeof row.clinic === 'object' ? row.clinic.name : String(row.clinic)
          return h(ElTag, { type: 'success' }, () => clinicName)
        }
      },
      {
        prop: 'created_at',
        label: '创建日期',
        width: 180,
        sortable: true
      },
      {
        prop: 'operation',
        label: '操作',
        width: 160,
        fixed: 'right', // 固定列
        formatter: (row) => {
          const buttons = []

          if (hasAuth('CLINIC_EMP_EDIT')) {
            buttons.push(
              h(ArtButtonTable, {
                type: 'edit',
                onClick: () => showDialog('edit', row)
              })
            )
          }

          buttons.push(
            h(
              ElButton,
              {
                type: 'primary',
                link: true,
                size: 'small',
                onClick: () => openSchedule(row)
              },
              () => '排班'
            )
          )

          if (hasAuth('CLINIC_EMP_DELETE')) {
            buttons.push(
              h(ArtButtonTable, {
                type: 'delete',
                onClick: () => deleteUser(row)
              })
            )
          }

          return h('div', buttons)
        }
      }
    ]
  },
  // 数据处理
  transform: {
    // 数据转换器 - 替换头像
    dataTransformer: (records) => {
      // 类型守卫检查
      if (!Array.isArray(records)) {
        console.warn('数据转换器: 期望数组类型，实际收到:', typeof records)
        return []
      }

      // 使用本地头像替换接口返回的头像
      return records.map((item, index: number) => {
        return {
          ...item,
          clinic: item.clinic || { id: '', name: '无' }, // 确保 clinic 是对象类型
          avatar: ACCOUNT_TABLE_DATA[index % ACCOUNT_TABLE_DATA.length].avatar
        }
      })
    }
  },
  // 钩子函数
  hooks: {}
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
 * 显示用户弹窗
 */
const showDialog = (type: DialogType, row?: UserListItem): void => {
  console.log('打开弹窗:', { type, row })
  dialogType.value = type
  currentUserData.value = row || {}
  nextTick(() => {
    dialogVisible.value = true
  })
}

const openSchedule = (row: UserListItem): void => {
  currentEmployeeData.value = row
  scheduleVisible.value = true
}

/**
 * 删除用户
 */
const deleteUser = (row: UserListItem): void => {
  console.log('删除用户:', row)
  ElMessageBox.confirm(`确定要删除该用户吗？`, '删除用户', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'error'
  }).then(async () => {
    try {
      await fetchDeleteUser(row.id)
      ElMessage.success('删除成功')
      refreshData()
    } catch (error) {
      console.error('删除失败:', error)
      ElMessage.error('删除失败')
    }
  })
}

/**
 * 处理弹窗提交事件
 */
const handleDialogSubmit = async () => {
  try {
    dialogVisible.value = false
    currentUserData.value = {}
    // 刷新页面数据
    refreshData()
  } catch (error) {
    console.error('提交失败:', error)
  }
}

/**
 * 处理表格行选择变化
 */
const handleSelectionChange = (selection: UserListItem[]): void => {
  selectedRows.value = selection
  console.log('选中行数据:', selectedRows.value)
}
</script>
