<!-- 操作日志页面 -->
<template>
  <div class="log-page art-full-height">
    <ElCard shadow="never">
      <ElForm :inline="true" :model="searchForm" style="margin-bottom: -18px">
        <ElFormItem label="时间范围">
          <ElDatePicker
            v-model="searchForm.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
          />
        </ElFormItem>
        <ElFormItem v-if="activeTab !== 'login'" label="操作类型">
          <ElSelect v-model="searchForm.type" placeholder="全部" clearable style="width: 120px">
            <ElOption label="查询" value="get" />
            <ElOption label="新增" value="post" />
            <ElOption label="修改" value="put" />
            <ElOption label="删除" value="delete" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem v-if="activeTab === 'login'" label="用户">
          <ElInput
            v-model="searchForm.username"
            placeholder="用户名/姓名"
            clearable
            style="width: 160px"
          />
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="handleSearch">查询</ElButton>
          <ElButton @click="handleReset">重置</ElButton>
        </ElFormItem>
      </ElForm>
    </ElCard>
    <ElCard class="art-table-card mt-3" shadow="never">
      <ElTabs v-model="activeTab" @tab-change="handleTabChange">
        <ElTabPane label="登录日志" name="login">
          <ElTable :data="loginData" v-loading="loginLoading" stripe>
            <ElTableColumn type="index" label="序号" width="60"></ElTableColumn>
            <ElTableColumn prop="username" label="用户名"></ElTableColumn>
            <ElTableColumn prop="real_name" label="姓名"></ElTableColumn>
            <ElTableColumn prop="role" label="角色">
              <template #default="{ row }">
                <ElTag type="info" size="small">{{ row.role }}</ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn prop="clinic" label="所属诊所" min-width="140"></ElTableColumn>
            <ElTableColumn prop="login_time" label="登录时间" width="180" sortable></ElTableColumn>
            <ElTableColumn prop="last_used_at" label="最后活跃" width="180"></ElTableColumn>
            <ElTableColumn prop="expired" label="状态" width="80" align="center">
              <template #default="{ row }">
                <ElTag :type="row.expired ? 'danger' : 'success'" size="small">{{
                  row.expired ? '已过期' : '有效'
                }}</ElTag>
              </template>
            </ElTableColumn>
          </ElTable>
          <div class="flex justify-end mt-4">
            <ElPagination
              v-model:current-page="loginPagination.page"
              v-model:page-size="loginPagination.size"
              :total="loginPagination.total"
              :page-sizes="[10, 20, 50]"
              layout="total, sizes, prev, pager, next"
              @current-change="loadLoginLogs"
              @size-change="onLoginSizeChange"
            />
          </div>
        </ElTabPane>
        <ElTabPane label="操作日志" name="operation">
          <ElTable :data="operationData" v-loading="operationLoading" stripe>
            <ElTableColumn type="index" label="序号" width="60"></ElTableColumn>
            <ElTableColumn prop="user" label="操作人" width="120">
              <template #default="{ row }">{{
                row.user?.real_name || row.user?.username || '未知'
              }}</template>
            </ElTableColumn>
            <ElTableColumn prop="type" label="类型" width="80" align="center">
              <template #default="{ row }">
                <ElTag :type="getTagType(row.type)" size="small">{{
                  typeTextMap[row.type] || row.type
                }}</ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn prop="perm_code" label="权限编码" width="160"></ElTableColumn>
            <ElTableColumn
              prop="description"
              label="操作描述"
              min-width="200"
              show-overflow-tooltip
            ></ElTableColumn>
            <ElTableColumn prop="ip" label="IP地址" width="140"></ElTableColumn>
            <ElTableColumn prop="clinic" label="诊所" width="140">
              <template #default="{ row }">{{ row.clinic?.name || '-' }}</template>
            </ElTableColumn>
            <ElTableColumn
              prop="operation_time"
              label="操作时间"
              width="180"
              sortable
            ></ElTableColumn>
          </ElTable>
          <div class="flex justify-end mt-4">
            <ElPagination
              v-model:current-page="operationPagination.page"
              v-model:page-size="operationPagination.size"
              :total="operationPagination.total"
              :page-sizes="[10, 20, 50]"
              layout="total, sizes, prev, pager, next"
              @current-change="loadOperationLogs"
              @size-change="onOperationSizeChange"
            />
          </div>
        </ElTabPane>
        <ElTabPane label="敏感操作审计" name="sensitive">
          <ElTable :data="sensitiveData" v-loading="sensitiveLoading" stripe>
            <ElTableColumn type="index" label="序号" width="60"></ElTableColumn>
            <ElTableColumn prop="user" label="操作人" width="120">
              <template #default="{ row }">{{
                row.user?.real_name || row.user?.username || '未知'
              }}</template>
            </ElTableColumn>
            <ElTableColumn prop="type" label="类型" width="80" align="center">
              <template #default="{ row }">
                <ElTag type="danger" size="small">{{ typeTextMap[row.type] || row.type }}</ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn prop="perm_code" label="权限编码" width="160"></ElTableColumn>
            <ElTableColumn
              prop="description"
              label="操作描述"
              min-width="200"
              show-overflow-tooltip
            ></ElTableColumn>
            <ElTableColumn prop="ip" label="IP地址" width="140"></ElTableColumn>
            <ElTableColumn prop="clinic" label="诊所" width="140">
              <template #default="{ row }">{{ row.clinic?.name || '-' }}</template>
            </ElTableColumn>
            <ElTableColumn
              prop="operation_time"
              label="操作时间"
              width="180"
              sortable
            ></ElTableColumn>
          </ElTable>
          <div class="flex justify-end mt-4">
            <ElPagination
              v-model:current-page="sensitivePagination.page"
              v-model:page-size="sensitivePagination.size"
              :total="sensitivePagination.total"
              :page-sizes="[10, 20, 50]"
              layout="total, sizes, prev, pager, next"
              @current-change="loadSensitiveLogs"
              @size-change="onSensitiveSizeChange"
            />
          </div>
        </ElTabPane>
      </ElTabs>
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, onMounted } from 'vue'
  import { fetchGetOperationLogs, fetchGetLoginLogs, fetchGetSensitiveLogs } from '@/api/log'

  defineOptions({ name: 'OperationLog' })

  type TagType = 'success' | 'primary' | 'warning' | 'danger' | 'info'

  const activeTab = ref('login')
  const searchForm = reactive({ dateRange: null as string[] | null, type: '', username: '' })

  const typeTagMap: Record<string, TagType> = {
    get: 'success',
    post: 'primary',
    put: 'warning',
    delete: 'danger'
  }
  const typeTextMap: Record<string, string> = {
    get: '查询',
    post: '新增',
    put: '修改',
    delete: '删除'
  }
  const getTagType = (type: string): TagType => typeTagMap[type] || 'info'

  const loginData = ref<any[]>([])
  const loginLoading = ref(false)
  const loginPagination = reactive({ page: 1, size: 20, total: 0 })
  const operationData = ref<any[]>([])
  const operationLoading = ref(false)
  const operationPagination = reactive({ page: 1, size: 20, total: 0 })
  const sensitiveData = ref<any[]>([])
  const sensitiveLoading = ref(false)
  const sensitivePagination = reactive({ page: 1, size: 20, total: 0 })

  const buildParams = (pagination: { page: number; size: number }) => {
    const params: Record<string, any> = { page: pagination.page, size: pagination.size }
    if (searchForm.dateRange?.length === 2) {
      params.start_time = searchForm.dateRange[0]
      params.end_time = searchForm.dateRange[1]
    }
    if (searchForm.type) params.type = searchForm.type
    if (searchForm.username) params.username = searchForm.username
    return params
  }

  const loadLoginLogs = async () => {
    loginLoading.value = true
    try {
      const res: any = await fetchGetLoginLogs(buildParams(loginPagination))
      loginData.value = res.list || []
      loginPagination.total = res.total || 0
    } catch (e) {
      console.error('获取登录日志失败:', e)
    } finally {
      loginLoading.value = false
    }
  }
  const loadOperationLogs = async () => {
    operationLoading.value = true
    try {
      const res: any = await fetchGetOperationLogs(buildParams(operationPagination))
      operationData.value = res.list || []
      operationPagination.total = res.total || 0
    } catch (e) {
      console.error('获取操作日志失败:', e)
    } finally {
      operationLoading.value = false
    }
  }
  const loadSensitiveLogs = async () => {
    sensitiveLoading.value = true
    try {
      const res: any = await fetchGetSensitiveLogs(buildParams(sensitivePagination))
      sensitiveData.value = res.list || []
      sensitivePagination.total = res.total || 0
    } catch (e) {
      console.error('获取敏感操作审计失败:', e)
    } finally {
      sensitiveLoading.value = false
    }
  }

  const handleTabChange = (tab: string | number) => {
    if (tab === 'login') loadLoginLogs()
    else if (tab === 'operation') loadOperationLogs()
    else if (tab === 'sensitive') loadSensitiveLogs()
  }
  const handleSearch = () => {
    if (activeTab.value === 'login') {
      loginPagination.page = 1
      loadLoginLogs()
    } else if (activeTab.value === 'operation') {
      operationPagination.page = 1
      loadOperationLogs()
    } else {
      sensitivePagination.page = 1
      loadSensitiveLogs()
    }
  }
  const handleReset = () => {
    searchForm.dateRange = null
    searchForm.type = ''
    searchForm.username = ''
    handleSearch()
  }

  const onLoginSizeChange = () => {
    loginPagination.page = 1
    loadLoginLogs()
  }
  const onOperationSizeChange = () => {
    operationPagination.page = 1
    loadOperationLogs()
  }
  const onSensitiveSizeChange = () => {
    sensitivePagination.page = 1
    loadSensitiveLogs()
  }

  onMounted(() => {
    loadLoginLogs()
  })
</script>
