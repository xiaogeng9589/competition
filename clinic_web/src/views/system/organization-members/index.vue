<template>
  <div class="org-members-page">
    <ElCard shadow="never">
      <template #header>
        <div class="org-members-page__toolbar">
          <div>
            <h2>总部管理员</h2>
            <p>总部负责人唯一，管理员可增设或停用；系统始终保留至少一个有效管理账号。</p>
          </div>
          <ElButton type="primary" @click="openAddDialog">添加管理员</ElButton>
        </div>
      </template>

      <ElTable v-loading="loading" :data="members" row-key="id">
        <ElTableColumn label="姓名" min-width="150">
          <template #default="{ row }">{{ row.user?.real_name || row.user?.username }}</template>
        </ElTableColumn>
        <ElTableColumn label="账号" prop="user.username" min-width="140" />
        <ElTableColumn label="手机号" prop="user.phone" min-width="140" />
        <ElTableColumn label="总部身份" min-width="130">
          <template #default="{ row }">
            <ElTag :type="row.role_code === 'ORG_OWNER' ? 'warning' : 'primary'">
              {{ row.role_code === 'ORG_OWNER' ? '总部负责人' : '总部管理员' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn label="状态" width="120">
          <template #default="{ row }">
            <ElSwitch
              :model-value="row.status === 1"
              :disabled="row.role_code === 'ORG_OWNER' || updatingId === row.id"
              @change="(value) => changeStatus(row, Boolean(value))"
            />
          </template>
        </ElTableColumn>
        <ElTableColumn v-if="isOwner" label="操作" width="130">
          <template #default="{ row }">
            <ElButton
              v-if="row.role_code === 'ORG_ADMIN' && row.status === 1"
              type="warning"
              link
              @click="transferOwner(row)"
            >
              转为负责人
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>
    </ElCard>

    <ElDialog v-model="dialogVisible" title="添加总部管理员" width="460px" destroy-on-close>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-position="top">
          <ElFormItem label="选择诊所员工">
            <ElSelect
              v-model="selectedUserId"
              filterable
              placeholder="请选择账号"
              style="width: 100%"
            >
              <ElOption
                v-for="user in availableUsers"
                :key="user.id"
                :label="`${user.real_name || user.username}（${user.username}）`"
                :value="user.id"
              />
            </ElSelect>
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton
          type="primary"
          :loading="submitting"
          :disabled="!selectedUserId"
          @click="submitMember"
        >
          确认添加
        </ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { fetchGetUserList } from '@/api/system-manage'
  import {
    fetchAddOrganizationMember,
    fetchOrganizationMembers,
    fetchTransferOrganizationOwner,
    fetchUpdateOrganizationMemberStatus,
    type OrganizationMemberItem
  } from '@/api/workspace'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'OrganizationMembers' })

  const loading = ref(false)
  const submitting = ref(false)
  const updatingId = ref<number | null>(null)
  const dialogVisible = ref(false)
  const selectedUserId = ref<number | null>(null)
  const members = ref<OrganizationMemberItem[]>([])
  const users = ref<Api.SystemManage.UserListItem[]>([])
  const workspaceStore = useWorkspaceStore()
  const isOwner = computed(() => workspaceStore.role?.code === 'ORG_OWNER')

  const availableUsers = computed(() => {
    const memberIds = new Set(members.value.map((member) => member.user_id))
    return users.value.filter((user) => !memberIds.has(user.id) && String(user.status) !== '0')
  })

  async function loadMembers(): Promise<void> {
    loading.value = true
    try {
      const result = await fetchOrganizationMembers()
      members.value = result.list || []
    } finally {
      loading.value = false
    }
  }

  async function openAddDialog(): Promise<void> {
    const result = await fetchGetUserList({ page: 1, size: 200 })
    users.value = result.list || []
    selectedUserId.value = null
    dialogVisible.value = true
  }

  async function submitMember(): Promise<void> {
    if (!selectedUserId.value) return
    submitting.value = true
    try {
      await fetchAddOrganizationMember(selectedUserId.value)
      ElMessage.success('总部管理员已添加')
      dialogVisible.value = false
      await loadMembers()
    } finally {
      submitting.value = false
    }
  }

  async function changeStatus(member: OrganizationMemberItem, enabled: boolean): Promise<void> {
    try {
      if (!enabled) {
        await ElMessageBox.confirm(
          '停用后该账号将不能进入总部工作空间，是否继续？',
          '停用总部管理员',
          {
            type: 'warning'
          }
        )
      }
      updatingId.value = member.id
      await fetchUpdateOrganizationMemberStatus(member.id, enabled ? 1 : 0)
      await loadMembers()
    } catch {
      // 取消操作或接口错误时保留原状态。
    } finally {
      updatingId.value = null
    }
  }

  async function transferOwner(member: OrganizationMemberItem): Promise<void> {
    await ElMessageBox.confirm(
      `确定将负责人身份转移给“${member.user?.real_name || member.user?.username}”吗？转移后您将成为管理员。`,
      '转移负责人',
      { type: 'warning' }
    )
    await fetchTransferOrganizationOwner(member.user_id)
    ElMessage.success('负责人身份已转移，请重新进入诊所管理空间以刷新身份')
    await loadMembers()
  }

  onMounted(loadMembers)
</script>

<style scoped lang="scss">
  .org-members-page {
    padding: 20px;

    &__toolbar {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 20px;

      h2 {
        margin: 0 0 6px;
        font-size: 18px;
      }
      p {
        margin: 0;
        color: var(--art-text-gray-500);
      }
    }
  }
</style>
