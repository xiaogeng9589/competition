<!-- 用户管理页面 -->
<template>
  <div class="user-page art-full-height">
    <!-- 搜索栏 -->
    <UserSearch v-model="searchForm" @search="handleSearch" @reset="resetSearchParams"></UserSearch>

    <ElCard class="art-table-card" :class="{ 'card-mode': displayMode === 'card' }" shadow="never">
      <!-- 表头工具栏 -->
      <div class="user-header">
        <div class="header-left">
          <ElSpace wrap>
            <ElButton v-auth="'USER_CREATE'" @click="showDialog('add')" v-ripple>新增用户</ElButton>
          </ElSpace>
        </div>

        <div class="header-right">
          <!-- 视图切换按钮 -->
          <div class="view-toggle">
            <div
              class="toggle-btn"
              :class="{ active: displayMode === 'card' }"
              @click="displayMode = 'card'"
            >
              <ArtSvgIcon icon="ri:layout-grid-line" />
            </div>
            <div
              class="toggle-btn"
              :class="{ active: displayMode === 'table' }"
              @click="displayMode = 'table'"
            >
              <ArtSvgIcon icon="ri:list-check" />
            </div>
          </div>
        </div>
      </div>

      <!-- 表格模式 -->
      <template v-if="displayMode === 'table'">
        <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData" />
        <ArtTable
          :loading="loading"
          :data="data"
          :columns="columns"
          :pagination="pagination"
          @selection-change="handleSelectionChange"
          @pagination:size-change="handleSizeChange"
          @pagination:current-change="handleCurrentChange"
        />
      </template>

      <!-- 卡片模式 -->
      <template v-else>
        <div class="card-wrapper">
          <ElScrollbar
            v-loading="loading"
            class="card-scroll app-scrollbar"
            view-style="display: block"
          >
            <div v-if="data.length" class="card-grid">
              <UserCard
                v-for="user in data"
                :key="user.id"
                :user="user"
                @edit="(row) => showDialog('edit', row)"
                @delete="deleteUser"
              />
            </div>
            <ElEmpty v-else description="暂无用户数据" />
          </ElScrollbar>
          <!-- 分页固定底部 -->
          <div v-if="pagination.total > 0" class="card-pagination">
            <ElPagination
              :current-page="pagination.page"
              :page-size="pagination.size"
              :total="pagination.total"
              :page-sizes="[10, 20, 40, 60]"
              background
              layout="total, sizes, prev, pager, next, jumper"
              @size-change="handleSizeChange"
              @current-change="handleCurrentChange"
            />
          </div>
        </div>
      </template>

      <!-- 用户弹窗 -->
      <UserDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :user-data="currentUserData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { ACCOUNT_TABLE_DATA } from '@/mock/temp/formData'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetUserList, fetchDeleteUser } from '@/api/system-manage'
  import UserSearch from './modules/user-search.vue'
  import UserDialog from './modules/user-dialog.vue'
  import UserCard from './modules/user-card.vue'
  import { ElTag, ElMessageBox, ElImage, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'
  import { h } from 'vue'

  defineOptions({ name: 'User' })

  type UserListItem = Api.SystemManage.UserListItem

  // 权限检查
  const { hasAuth } = useAuth()

  // ========== 显示模式 ==========
  type DisplayMode = 'card' | 'table'
  const displayMode = ref<DisplayMode>('table')

  // 弹窗相关
  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentUserData = ref<Partial<UserListItem>>({})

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
      columnsFactory: () => [
        { type: 'selection' }, // 勾选列
        { type: 'index', width: 60, label: '序号' }, // 序号
        {
          prop: 'username',
          label: '用户名',
          width: 280,
          formatter: (row) => {
            return h('div', { class: 'user flex-c' }, [
              h(ElImage, {
                class: 'size-9.5 rounded-md',
                src: row.avatar,
                previewSrcList: [row.avatar],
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
          prop: 'organization_memberships',
          label: '管理身份',
          minWidth: 110,
          formatter: (row) => {
            const names = (row.organization_memberships || []).map(
              (membership) => membership.role?.name || membership.role_code
            )
            return names.length
              ? h(ElTag, { type: 'warning' }, () => names.join('、'))
              : h('span', { class: 'text-g-500' }, '—')
          }
        },
        {
          prop: 'clinics',
          label: '门店岗位',
          minWidth: 260,
          formatter: (row) =>
            h(
              'div',
              { class: 'flex flex-wrap gap-1' },
              (row.clinics || []).map((clinic) =>
                h(
                  ElTag,
                  { type: clinic.pivot.is_primary ? 'success' : 'info', size: 'small' },
                  () => `${clinic.name} · ${clinic.pivot.role_name || '未分配'}`
                )
              )
            )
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
          fixed: 'right',
          formatter: (row) => {
            const buttons = []

            if (hasAuth('USER_EDIT')) {
              buttons.push(
                h(ArtButtonTable, {
                  type: 'edit',
                  onClick: () => showDialog('edit', row)
                })
              )
            }

            if (hasAuth('USER_DELETE')) {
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
      dataTransformer: (records) => {
        if (!Array.isArray(records)) {
          console.warn('数据转换器: 期望数组类型，实际收到:', typeof records)
          return []
        }

        return records.map((item, index: number) => {
          return {
            ...item,
            clinic: item.clinic || { id: '', name: '无' },
            avatar: ACCOUNT_TABLE_DATA[index % ACCOUNT_TABLE_DATA.length].avatar
          }
        })
      }
    },
    hooks: {}
  })

  /**
   * 搜索处理
   */
  const handleSearch = () => {
    console.log(searchForm.value)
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

<style scoped lang="scss">
  @reference '@styles/core/tailwind.css';

  .user-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
  }

  .header-left {
    display: flex;
    align-items: center;
  }

  .header-right {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .view-toggle {
    display: flex;
    align-items: center;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
  }

  .toggle-btn {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #6b7280;
    transition: all 0.2s;

    &:hover {
      background: #f3f4f6;
    }

    &.active {
      background: #eff6ff;
      color: #3b82f6;
    }

    & + & {
      border-left: 1px solid #e5e7eb;
    }
  }

  .card-wrapper {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
  }

  .card-scroll {
    flex: 1;
    overflow: hidden;
    min-height: 0;
  }

  .card-grid {
    display: grid;
    gap: 16px;
    grid-template-columns: repeat(5, 1fr);
  }

  .card-pagination {
    display: flex;
    justify-content: center;
    padding: 12px 0 0;
    flex-shrink: 0;
  }

  // 卡片模式下覆盖 art-table-card 的 overflow:hidden，让 flex 布局生效
  .card-mode {
    :deep(.el-card__body) {
      overflow: hidden !important;
      display: flex !important;
      flex-direction: column !important;
    }
  }
</style>
