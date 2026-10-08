<!-- 员工权限管理页面 -->
<template>
  <div class="employee-permission-page art-full-height">
    <ElCard shadow="never" class="mb-3">
      <ElForm :model="searchForm" inline>
        <ElFormItem label="员工">
          <ElInput
            v-model="searchForm.keyword"
            placeholder="搜索员工姓名/用户名"
            clearable
            style="width: 220px"
          />
        </ElFormItem>
        <ElFormItem label="角色">
          <ElSelect
            v-model="searchForm.role_id"
            placeholder="全部角色"
            clearable
            style="width: 160px"
          >
            <ElOption
              v-for="role in roleOptions"
              :key="role.id"
              :label="role.name"
              :value="role.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="handleSearch">
            <template #icon
              ><el-icon><Search /></el-icon
            ></template>
            搜索
          </ElButton>
          <ElButton @click="resetSearch">重置</ElButton>
        </ElFormItem>
      </ElForm>
    </ElCard>

    <ElCard class="art-table-card" shadow="never">
      <ElTable :data="tableData" v-loading="loading" stripe border style="width: 100%">
        <ElTableColumn type="index" width="60" label="序号" align="center" />
        <ElTableColumn prop="real_name" label="员工姓名" width="140">
          <template #default="{ row }">
            <div class="flex items-center">
              <ElAvatar :size="28">{{ (row.real_name || row.username || '').charAt(0) }}</ElAvatar>
              <span class="ml-2">{{ row.real_name || row.username }}</span>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="username" label="用户名" width="120" />
        <ElTableColumn prop="role" label="当前角色" width="140">
          <template #default="{ row }">
            <ElTag type="warning">{{ row.role?.name || '无角色' }}</ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="权限概览" min-width="300">
          <template #default="{ row }">
            <div class="permission-tags" v-if="row.permissionCodes?.length">
              <ElTag
                v-for="code in row.permissionCodes.slice(0, 6)"
                :key="code"
                size="small"
                type="info"
                class="mr-1 mb-1"
              >
                {{ getPermissionName(code) }}
              </ElTag>
              <ElTag
                v-if="row.permissionCodes.length > 6"
                size="small"
                type="info"
                class="mr-1 mb-1"
              >
                +{{ row.permissionCodes.length - 6 }} 项
              </ElTag>
            </div>
            <span v-else class="text-gray-400">暂无权限</span>
          </template>
        </ElTableColumn>
        <ElTableColumn label="操作" width="200" fixed="right" align="center">
          <template #default="{ row }">
            <ElButton type="primary" link size="small" @click="viewPermissions(row)"
              >查看权限</ElButton
            >
            <ElButton type="warning" link size="small" @click="changeRole(row)">修改角色</ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="pagination-wrapper">
        <ElPagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.size"
          :total="pagination.total"
          :page-sizes="[10, 20, 50]"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </ElCard>

    <!-- 权限详情弹窗 -->
    <ElDialog v-model="permDialogVisible" title="员工权限详情" width="600px" align-center>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><div v-if="currentEmployee">
          <ElDescriptions :column="2" border>
            <ElDescriptionsItem label="员工姓名">{{
              currentEmployee.real_name || currentEmployee.username
            }}</ElDescriptionsItem>
            <ElDescriptionsItem label="当前角色">
              <ElTag type="warning">{{ currentEmployee.role?.name || '无' }}</ElTag>
            </ElDescriptionsItem>
          </ElDescriptions>
          <ElDivider content-position="left">权限列表</ElDivider>
          <div class="permission-list">
            <ElTag
              v-for="code in currentEmployee.permissionCodes || []"
              :key="code"
              size="default"
              class="mr-2 mb-2"
            >
              {{ getPermissionName(code) }}
            </ElTag>
            <ElEmpty
              v-if="!currentEmployee.permissionCodes?.length"
              description="该员工暂无权限"
              :image-size="80"
            />
          </div> </div
      ></ElScrollbar>
    </ElDialog>

    <!-- 修改角色弹窗 -->
    <ElDialog v-model="roleDialogVisible" title="修改员工角色" width="450px" align-center>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="80px">
          <ElFormItem label="员工">
            <span>{{ currentEmployee?.real_name || currentEmployee?.username }}</span>
          </ElFormItem>
          <ElFormItem label="当前角色">
            <ElTag type="info">{{ currentEmployee?.role?.name || '无' }}</ElTag>
          </ElFormItem>
          <ElFormItem label="新角色">
            <ElSelect v-model="newRoleId" placeholder="选择角色" style="width: 100%">
              <ElOption
                v-for="role in roleOptions"
                :key="role.id"
                :label="role.name"
                :value="role.id"
              />
            </ElSelect>
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="roleDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="saveRole">保存</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, onMounted } from 'vue'
  import { Search } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetUserList } from '@/api/system-manage'
  import { fetchGetRoleList } from '@/api/role'
  import request from '@/utils/http'

  defineOptions({ name: 'EmployeePermission' })

  const loading = ref(false)
  const saving = ref(false)
  const tableData = ref<any[]>([])
  const roleOptions = ref<any[]>([])
  const permDialogVisible = ref(false)
  const roleDialogVisible = ref(false)
  const currentEmployee = ref<any>(null)
  const newRoleId = ref<number | undefined>()

  const searchForm = reactive({
    keyword: '',
    role_id: undefined as number | undefined
  })

  const pagination = reactive({
    page: 1,
    size: 20,
    total: 0
  })

  // 权限名称映射
  const permissionNameMap: Record<string, string> = {
    DASHBOARD_VIEW: '工作台查看',
    PATIENT_LIST: '患者列表',
    PATIENT_CREATE: '新增患者',
    PATIENT_EDIT: '编辑患者',
    REGISTER_LIST: '挂号列表',
    REGISTER_CREATE: '创建挂号',
    OUTPATIENT_MANAGE: '门诊管理',
    VISIT_LIST: '就诊记录列表',
    VISIT_VIEW: '就诊详情',
    PRESCRIPTION_LIST: '处方列表',
    PRESCRIPTION_CREATE: '开处方',
    DRUG_LIST: '药品列表',
    FEE_LIST: '费用列表',
    EMPLOYEE_MANAGE: '员工管理',
    EMPLOYEE_LIST: '员工列表',
    CLINIC_MANAGE: '诊所管理',
    ROLE_LIST: '角色列表'
  }

  const getPermissionName = (code: string) => {
    return permissionNameMap[code] || code
  }

  onMounted(() => {
    loadData()
    loadRoles()
  })

  const loadData = async () => {
    loading.value = true
    try {
      const params: any = { page: pagination.page, size: pagination.size }
      if (searchForm.keyword) params.username = searchForm.keyword
      if (searchForm.role_id) params.role_id = searchForm.role_id

      const res = (await fetchGetUserList(params)) as any
      const records = res?.records || res?.data || res || []

      // Load permission codes for each user
      tableData.value = records.map((user: any) => ({
        ...user,
        permissionCodes: user.permission_codes || user.permissions || []
      }))
      pagination.total = res?.total || 0
    } catch (error) {
      console.error('加载员工列表失败:', error)
    } finally {
      loading.value = false
    }
  }

  const loadRoles = async () => {
    try {
      const res = (await fetchGetRoleList()) as any
      roleOptions.value = res?.records || res?.data || res || []
    } catch (error) {
      console.error('加载角色列表失败:', error)
    }
  }

  const handleSearch = () => {
    pagination.page = 1
    loadData()
  }
  const resetSearch = () => {
    searchForm.keyword = ''
    searchForm.role_id = undefined
    pagination.page = 1
    loadData()
  }
  const handleSizeChange = (size: number) => {
    pagination.size = size
    pagination.page = 1
    loadData()
  }
  const handleCurrentChange = (page: number) => {
    pagination.page = page
    loadData()
  }

  const viewPermissions = (row: any) => {
    currentEmployee.value = row
    permDialogVisible.value = true
  }

  const changeRole = (row: any) => {
    currentEmployee.value = row
    newRoleId.value = row.role_id
    roleDialogVisible.value = true
  }

  const saveRole = async () => {
    if (!currentEmployee.value || !newRoleId.value) {
      ElMessage.warning('请选择角色')
      return
    }
    saving.value = true
    try {
      await request.put({
        url: `/api/clinic-permissions/staff/${currentEmployee.value.id}/role`,
        data: { role_id: newRoleId.value }
      })
      ElMessage.success('角色修改成功')
      roleDialogVisible.value = false
      loadData()
    } catch (error) {
      ElMessage.error('角色修改失败')
    } finally {
      saving.value = false
    }
  }
</script>

<style scoped>
  .permission-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 2px;
  }
  .permission-list {
    display: flex;
    flex-wrap: wrap;
    min-height: 80px;
  }
  .pagination-wrapper {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
    padding: 8px 0;
  }
</style>
