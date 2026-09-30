<template>
  <div class="art-full-height">
    <ElAlert
      :title="t('identity.pageHint')"
      type="info"
      :closable="false"
      show-icon
      class="page-hint"
    />
    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader
        v-model:columns="columnChecks"
        :loading="loading"
        :show-search-bar="false"
        @refresh="refreshData"
      >
        <template #left>
          <ElButton v-auth="'ROLE_CREATE'" @click="showDialog('add')" v-ripple>
            {{ t('identity.add') }}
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
    </ElCard>

    <RoleEditDialog
      v-model="dialogVisible"
      :dialog-type="dialogType"
      :role-data="currentRoleData"
      @success="refreshData"
    />
    <RolePermDialog v-model="permDialog" :role-data="currentRoleData" @success="refreshData" />
  </div>
</template>

<script setup lang="ts">
  import type { ButtonMoreItem } from '@/components/core/forms/art-button-more/index.vue'
  import { useI18n } from 'vue-i18n'
  import { ElMessage, ElMessageBox, ElTag } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetRoleList } from '@/api/system-manage'
  import { fetchDeleteRole } from '@/api/role'
  import ArtButtonMore from '@/components/core/forms/art-button-more/index.vue'
  import RoleEditDialog from './modules/role-edit-dialog.vue'
  import RolePermDialog from './modules/role-perm-dialog.vue'

  defineOptions({ name: 'Role' })
  type RoleListItem = Api.SystemManage.RoleListItem

  const { t } = useI18n()
  const { hasAuth } = useAuth()
  const dialogVisible = ref(false)
  const permDialog = ref(false)
  const dialogType = ref<'add' | 'edit'>('add')
  const currentRoleData = ref<RoleListItem>()

  const isCustomIdentity = (row: RoleListItem) => !row.is_system && Boolean(row.clinic_id)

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
      apiFn: fetchGetRoleList,
      apiParams: { current: 1, size: 20 },
      columnsFactory: () => [
        {
          prop: 'name',
          label: t('identity.name'),
          minWidth: 140
        },
        {
          prop: 'kind',
          label: t('identity.kind'),
          width: 120,
          formatter: (row: RoleListItem) =>
            h(ElTag, { type: row.is_system ? 'info' : 'primary', size: 'small' }, () =>
              t(row.is_system ? 'identity.defaultKind' : 'identity.customKind')
            )
        },
        {
          prop: 'clinic.name',
          label: t('identity.clinic'),
          minWidth: 160,
          formatter: (row: RoleListItem) => row.clinic?.name || t('identity.allClinics')
        },
        {
          prop: 'description',
          label: t('identity.description'),
          minWidth: 200,
          showOverflowTooltip: true
        },
        {
          prop: 'operation',
          label: t('identity.operation'),
          width: 100,
          fixed: 'right',
          formatter: (row: RoleListItem) => {
            if (!isCustomIdentity(row)) {
              return h('span', { class: 'default-note' }, t('identity.defaultReadonly'))
            }
            const actions = [
              hasAuth('ROLE_ASSIGN_PERMISSION')
                ? { key: 'perm', label: t('identity.permissions'), icon: 'ri:shield-keyhole-line' }
                : null,
              hasAuth('ROLE_EDIT')
                ? { key: 'edit', label: t('identity.edit'), icon: 'ri:edit-2-line' }
                : null,
              hasAuth('ROLE_DELETE')
                ? {
                    key: 'delete',
                    label: t('identity.delete'),
                    icon: 'ri:delete-bin-4-line',
                    color: '#f56c6c'
                  }
                : null
            ].filter(Boolean) as ButtonMoreItem[]
            return h(ArtButtonMore, {
              list: actions,
              onClick: (item: ButtonMoreItem) => buttonMoreClick(item, row)
            })
          }
        }
      ]
    }
  })

  const showDialog = (type: 'add' | 'edit', row?: RoleListItem) => {
    dialogType.value = type
    currentRoleData.value = row
    dialogVisible.value = true
  }

  const buttonMoreClick = (item: ButtonMoreItem, row: RoleListItem) => {
    currentRoleData.value = row
    if (item.key === 'perm') permDialog.value = true
    if (item.key === 'edit') showDialog('edit', row)
    if (item.key === 'delete') deleteRole(row)
  }

  const deleteRole = async (row: RoleListItem) => {
    await ElMessageBox.confirm(
      t('identity.deleteConfirm', { name: row.name }),
      t('identity.deleteTitle'),
      { type: 'warning' }
    )
    await fetchDeleteRole(row.id)
    ElMessage.success(t('identity.deleteSuccess'))
    refreshData()
  }
</script>

<style scoped>
  .page-hint {
    margin-bottom: 12px;
  }

  :deep(.default-note) {
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
</style>
