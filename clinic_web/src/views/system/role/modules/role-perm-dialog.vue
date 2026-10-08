<template>
  <ElDialog
    v-model="visible"
    :title="`操作权限 - ${roleData?.name || ''}`"
    width="620px"
    align-center
    :close-on-click-modal="false"
    class="el-dialog-border"
    @close="handleClose"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElSkeleton :rows="8" animated :loading="isLoading" />
      <div v-show="!isLoading">
        <!-- 搜索框 -->
        <ElInput
          v-model="filterText"
          placeholder="搜索权限名称..."
          clearable
          style="margin-bottom: 12px"
          :prefix-icon="Search"
        />
        <!-- 权限模板选择 -->
        <div style="margin-bottom: 12px; display: flex; gap: 8px; align-items: center">
          <ElSelect
            v-model="selectedTemplateId"
            placeholder="从权限模板中选择"
            clearable
            style="flex: 1"
          >
            <ElOption
              v-for="tmpl in templateList"
              :key="tmpl.id"
              :label="tmpl.name"
              :value="tmpl.id"
            />
          </ElSelect>
          <ElButton
            type="primary"
            plain
            size="small"
            @click="applyTemplatePermissions"
            :disabled="!selectedTemplateId || isSaving"
          >
            应用模板
          </ElButton>
        </div>
        <ElScrollbar height="60vh">
          <ElTree
            ref="treeRef"
            :data="permissionTree"
            show-checkbox
            node-key="id"
            :default-expand-all="isExpandAll"
            :props="treeProps"
            :check-strictly="false"
            :filter-node-method="filterNode"
            @check="handleTreeCheck"
          >
            <template #default="{ data }">
              <div class="perm-node">
                <span>{{ data.label }}</span>
                <ElTag v-if="data.type === 1" size="small" type="primary" style="margin-left: 6px">
                  菜单
                </ElTag>
                <ElTag
                  v-else-if="data.type === 2"
                  size="small"
                  type="warning"
                  style="margin-left: 6px"
                >
                  按钮
                </ElTag>
                <ElTag v-if="data.locked" size="small" type="info" style="margin-left: 6px">
                  升级后可用
                </ElTag>
              </div>
            </template>
          </ElTree>
        </ElScrollbar>
      </div></ElScrollbar
    >
    <template #footer>
      <div style="display: flex; justify-content: space-between; align-items: center">
        <div>
          <ElButton @click="toggleExpandAll" :disabled="isSaving" size="small">
            {{ isExpandAll ? '全部收起' : '全部展开' }}
          </ElButton>
          <ElButton @click="toggleSelectAll" :disabled="isSaving" size="small">
            {{ isSelectAll ? '取消全选' : '全部选择' }}
          </ElButton>
          <span style="margin-left: 12px; color: #909399; font-size: 12px">
            已选 {{ checkedCount }} 项
          </span>
        </div>
        <div>
          <ElButton @click="handleClose">取消</ElButton>
          <ElButton type="primary" @click="savePermission" :loading="isSaving"> 保存 </ElButton>
        </div>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { nextTick, ref, computed, watch } from 'vue'
  import { Search } from '@element-plus/icons-vue'
  import {
    fetchGetPermissionTree,
    fetchGetRolePermissions,
    fetchBindPermissions,
    fetchGetPermissionTemplateList,
    fetchGetPermissionTemplatePermissions
  } from '@/api/role'
  import { ElMessage } from 'element-plus'
  import { routeModules } from '@/router/modules'

  type RoleListItem = Api.SystemManage.RoleListItem

  interface Props {
    modelValue: boolean
    roleData?: RoleListItem
  }

  interface Emits {
    (e: 'update:modelValue', value: boolean): void
    (e: 'success'): void
  }

  const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
    roleData: undefined
  })

  const emit = defineEmits<Emits>()

  const treeProps = {
    children: 'children',
    label: 'label'
  }

  const treeRef = ref()
  const isExpandAll = ref(false)
  const isSelectAll = ref(false)
  const isSaving = ref(false)
  const isLoading = ref(false)
  const permissionTree = ref<any[]>([])
  const filterText = ref('')
  const checkedCount = ref(0)
  const templateList = ref<any[]>([])
  const selectedTemplateId = ref<number | null>(null)

  const visible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
  })

  const collectSuperVisibleMenuPermissions = (routes: any[]): Set<string> => {
    const permissions = new Set<string>()

    const traverse = (nodes: any[]) => {
      nodes.forEach((node) => {
        if (node?.meta?.hideForSuperAdmin) {
          return
        }

        const permissionCode = node?.meta?.permission
        if (permissionCode) {
          permissions.add(permissionCode)
        }

        if (node?.children?.length) {
          traverse(node.children)
        }
      })
    }

    traverse(routes)
    return permissions
  }

  const superVisibleMenuCodes = computed(() =>
    collectSuperVisibleMenuPermissions(routeModules as any[])
  )

  const filterPermissionTreeForSuperAdmin = (
    nodes: any[],
    visibleMenuCodes: Set<string>,
    parentVisibleMenu = false
  ): any[] => {
    return nodes.reduce((acc: any[], node: any) => {
      const isMenu = node?.type === 1
      const isVisibleMenu = isMenu && visibleMenuCodes.has(String(node?.code || ''))
      const hasVisibleParent = parentVisibleMenu || isVisibleMenu

      const children = node?.children?.length
        ? filterPermissionTreeForSuperAdmin(node.children, visibleMenuCodes, hasVisibleParent)
        : []

      const shouldKeep = isMenu ? isVisibleMenu || children.length > 0 : parentVisibleMenu

      if (!shouldKeep) {
        return acc
      }

      const nextNode = { ...node }
      if (children.length > 0) {
        nextNode.children = children
      } else {
        delete nextNode.children
      }
      acc.push(nextNode)

      return acc
    }, [])
  }

  // 搜索过滤
  watch(filterText, (val) => {
    treeRef.value?.filter(val)
  })

  const filterNode = (value: string, data: any) => {
    if (!value) return true
    return data.label?.toLowerCase().includes(value.toLowerCase())
  }

  watch(
    () => props.modelValue,
    async (newVal) => {
      if (newVal && props.roleData) {
        await loadData()
      }
    }
  )

  const loadData = async () => {
    if (!props.roleData?.id) return
    isLoading.value = true
    try {
      const [treeRes, permRes, templateRes] = await Promise.all([
        fetchGetPermissionTree(),
        fetchGetRolePermissions(props.roleData.id),
        fetchGetPermissionTemplateList()
      ])

      permissionTree.value = treeRes || []
      templateList.value = (templateRes as any)?.list || templateRes || []

      const isSuperRole = props.roleData.code === 'SUPER'

      if (isSuperRole) {
        permissionTree.value = filterPermissionTreeForSuperAdmin(
          permissionTree.value,
          superVisibleMenuCodes.value
        )
        const allLeafIds = getAllLeafKeys(permissionTree.value).filter((k) => typeof k === 'number')

        nextTick(() => {
          treeRef.value?.setCheckedKeys(allLeafIds)
          updateCheckedCount()
          isSelectAll.value = allLeafIds.length > 0
        })
        return
      }

      // 获取角色已有的 perm_ids
      const permIds: number[] = permRes?.perm_ids || []

      // 需要只勾选叶子节点，避免父节点自动全选子节点
      const leafIds = getLeafCheckedIds(permissionTree.value, permIds)

      nextTick(() => {
        treeRef.value?.setCheckedKeys(leafIds)
        updateCheckedCount()
      })
    } catch (error) {
      console.error('加载权限数据失败:', error)
    } finally {
      isLoading.value = false
    }
  }

  // 仅勾选叶子节点（非模块节点），让父节点状态由子节点自动计算
  const getLeafCheckedIds = (treeData: any[], permIds: number[]): (number | string)[] => {
    const leafIds: (number | string)[] = []
    const traverse = (nodes: any[]) => {
      nodes.forEach((node) => {
        if (node.children && node.children.length > 0) {
          traverse(node.children)
        } else {
          // 叶子节点，检查是否在 permIds 中
          if (typeof node.id === 'number' && permIds.includes(node.id)) {
            leafIds.push(node.id)
          }
        }
      })
    }
    traverse(treeData)
    return leafIds
  }

  const handleClose = () => {
    visible.value = false
    permissionTree.value = []
    filterText.value = ''
    treeRef.value?.setCheckedKeys([])
    checkedCount.value = 0
    templateList.value = []
    selectedTemplateId.value = null
  }

  const applyTemplatePermissions = async () => {
    if (!selectedTemplateId.value) {
      ElMessage.warning('请先选择权限模板')
      return
    }
    try {
      const res = await fetchGetPermissionTemplatePermissions(selectedTemplateId.value)
      const permIds: number[] = res?.perm_ids || []
      const leafIds = getLeafCheckedIds(permissionTree.value, permIds)
      treeRef.value?.setCheckedKeys(leafIds)
      updateCheckedCount()
      ElMessage.success('已应用模板权限')
    } catch (error) {
      console.error('应用模板权限失败:', error)
      ElMessage.error('应用模板权限失败')
    }
  }

  const updateCheckedCount = () => {
    const tree = treeRef.value
    if (!tree) return
    const checked = tree.getCheckedKeys().filter((k: any) => typeof k === 'number')
    checkedCount.value = checked.length
  }

  const savePermission = async () => {
    if (!props.roleData?.id || isSaving.value) return

    // 禁止修改超级管理员权限
    if (props.roleData.code === 'SUPER') {
      ElMessage.warning('超级管理员权限不可修改')
      return
    }

    isSaving.value = true
    try {
      // 获取所有勾选的 + 半选的节点
      const checkedKeys = treeRef.value?.getCheckedKeys() || []
      const halfCheckedKeys = treeRef.value?.getHalfCheckedKeys() || []

      // 只取数字类型的 id（排除模块的 module_ 前缀 id）
      const lockedIds = collectLockedIds(permissionTree.value)
      const permIds: number[] = [...checkedKeys, ...halfCheckedKeys].filter(
        (key: any) => typeof key === 'number' && !lockedIds.has(key)
      )

      await fetchBindPermissions(props.roleData.id, { perm_ids: permIds })

      ElMessage.success('权限保存成功')
      emit('success')
      handleClose()
    } catch (error: any) {
      console.error('保存权限失败:', error)
    } finally {
      isSaving.value = false
    }
  }

  const toggleExpandAll = () => {
    const tree = treeRef.value
    if (!tree) return
    const nodes = tree.store.nodesMap
    Object.values(nodes).forEach((node: any) => {
      node.expanded = !isExpandAll.value
    })
    isExpandAll.value = !isExpandAll.value
  }

  const toggleSelectAll = () => {
    const tree = treeRef.value
    if (!tree) return
    if (!isSelectAll.value) {
      const allKeys = getAllLeafKeys(permissionTree.value)
      tree.setCheckedKeys(allKeys)
    } else {
      tree.setCheckedKeys([])
    }
    isSelectAll.value = !isSelectAll.value
    updateCheckedCount()
  }

  const getAllLeafKeys = (nodes: any[]): (number | string)[] => {
    const keys: (number | string)[] = []
    const traverse = (nodeList: any[]): void => {
      nodeList.forEach((node) => {
        if (node.children?.length) {
          traverse(node.children)
        } else if (node.id !== undefined) {
          keys.push(node.id)
        }
      })
    }
    traverse(nodes)
    return keys
  }

  const collectLockedIds = (nodes: any[]): Set<number> => {
    const ids = new Set<number>()
    const traverse = (nodeList: any[]) => {
      nodeList.forEach((node) => {
        if (node.locked && typeof node.id === 'number') ids.add(node.id)
        if (node.children?.length) traverse(node.children)
      })
    }
    traverse(nodes)
    return ids
  }

  const handleTreeCheck = () => {
    updateCheckedCount()
    const tree = treeRef.value
    if (!tree) return
    const checkedKeys = tree.getCheckedKeys().filter((k: any) => typeof k === 'number')
    const allLeafKeys = getAllLeafKeys(permissionTree.value).filter((k) => typeof k === 'number')
    isSelectAll.value = checkedKeys.length === allLeafKeys.length && allLeafKeys.length > 0
  }
</script>

<style scoped lang="scss">
  .perm-node {
    display: flex;
    align-items: center;
    font-size: 13px;
  }
</style>
