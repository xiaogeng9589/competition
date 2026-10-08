<!-- 药品档案页面 -->
<template>
  <div class="drug-page art-full-height" style="display: flex; flex-direction: row; gap: 10px">
    <!-- 左侧分类树 -->
    <div :class="['category-sidebar', { 'is-collapsed': !showCategoryTree }]">
      <div class="sidebar-header flex-cb">
        <div class="header-title" v-show="showCategoryTree">
          <ArtSvgIcon icon="ri:function-line" class="title-icon" />
          <span>药品分类</span>
        </div>
        <div
          :class="['collapse-btn cursor-pointer', { 'mx-auto': !showCategoryTree }]"
          @click="showCategoryTree = !showCategoryTree"
          :title="showCategoryTree ? '收起分类' : '展开分类'"
        >
          <ArtSvgIcon :icon="showCategoryTree ? 'ri:indent-decrease' : 'ri:indent-increase'" />
        </div>
      </div>

      <ElScrollbar class="sidebar-content app-scrollbar" view-style="display: block">
        <ElTree
          ref="treeRef"
          :data="categoryTreeData"
          :props="{ label: 'name', children: 'children' }"
          node-key="id"
          highlight-current
          default-expand-all
          :expand-on-click-node="false"
          @node-click="handleNodeClick"
          class="custom-category-tree"
        >
          <template #default="{ node, data }">
            <ElTooltip
              :content="node.label"
              placement="right"
              :disabled="showCategoryTree"
              :show-after="200"
            >
              <div class="tree-node-custom">
                <ArtSvgIcon :icon="getCategoryIcon(data)" class="node-icon" />
                <span class="node-label" v-show="showCategoryTree">{{ node.label }}</span>
                <span
                  v-if="data.children && data.children.length"
                  v-show="showCategoryTree"
                  class="node-count"
                  >{{ data.children.length }}</span
                >
              </div>
            </ElTooltip>
          </template>
        </ElTree>
      </ElScrollbar>
    </div>

    <div style="flex: 1; display: flex; flex-direction: column; overflow: hidden">
      <!-- 顶部胶囊状态切换 -->
      <div class="drug-view-tabs flex-cb mb-3 app-tab-header">
        <ArtPillTabs
          v-model="viewMode"
          :items="viewModeItems"
          size="default"
          @change="handleViewChange"
        />
      </div>

      <ArtSearchBar
        ref="searchBarRef"
        v-model="searchForm"
        :items="searchItems"
        @reset="resetSearchParams"
        @search="handleSearch"
      />

      <ElCard class="art-table-card custom-main-card" shadow="never">
        <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
          <template #left>
            <ElDropdown v-auth="'DRUG_CREATE'" @command="handleAddCommand">
              <ElButton type="primary" v-ripple>
                <ArtSvgIcon icon="ri:add-line" class="mr-1" /> 新增药品
                <ElIcon class="el-icon--right"><ArrowDown /></ElIcon>
              </ElButton>
              <template #dropdown>
                <ElDropdownMenu>
                  <ElDropdownItem command="manual">
                    <ArtSvgIcon
                      icon="ri:keyboard-box-line"
                      class="mr-1"
                      style="vertical-align: middle"
                    />
                    <span style="vertical-align: middle">手工录入</span>
                  </ElDropdownItem>
                  <ElDropdownItem command="batch">
                    <ArtSvgIcon
                      icon="ri:file-list-3-line"
                      class="mr-1"
                      style="vertical-align: middle"
                    />
                    <span style="vertical-align: middle">批量录入</span>
                  </ElDropdownItem>
                  <ElDropdownItem command="photo">
                    <ArtSvgIcon
                      icon="ri:camera-3-line"
                      class="mr-1"
                      style="vertical-align: middle"
                    />
                    <span style="vertical-align: middle">拍照录入</span>
                  </ElDropdownItem>
                </ElDropdownMenu>
              </template>
            </ElDropdown>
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

        <DrugViewDialog
          v-model:visible="dialogVisible"
          :type="dialogType"
          :drug-data="currentData"
          @submit="handleDialogSubmit"
        />
      </ElCard>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick } from 'vue'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import ArtPillTabs from '@/components/core/forms/art-pill-tabs/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetDrugList, fetchDeleteDrug } from '@/api/drug'
  import DrugViewDialog from './modules/drug-view-dialog.vue'
  import {
    ElTag,
    ElMessageBox,
    ElMessage,
    ElTooltip,
    ElDropdown,
    ElDropdownMenu,
    ElDropdownItem,
    ElIcon
  } from 'element-plus'
  import { ArrowDown } from '@element-plus/icons-vue'
  import { DialogType } from '@/types'
  import { h } from 'vue'

  defineOptions({ name: 'DrugList' })

  const { hasAuth } = useAuth()

  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})
  const showCategoryTree = ref(true)

  // 顶部胶囊视图切换
  type ViewMode = 'clinic' | 'library' | 'unmapped'
  const viewMode = ref<ViewMode>('clinic')
  const unmappedCount = ref<number>(0)

  const viewModeItems = computed(() => [
    {
      label: '本店药品',
      value: 'clinic',
      icon: 'ri:capsule-line'
    },
    {
      label: '国家药品库',
      value: 'library',
      icon: 'ri:database-2-line'
    },
    {
      label: '待对码',
      value: 'unmapped',
      icon: 'ri:link-unlink',
      badge: unmappedCount.value || null,
      badgeType: 'warning' as const
    }
  ])

  const handleViewChange = (val: string | number) => {
    // 切换视图时重置搜索条件 + 拉新数据
    resetSearchParams()
    if (val === 'clinic') {
      Object.assign(searchParams, { medicare_code_status: undefined })
    } else if (val === 'unmapped') {
      // 仅显示未对码（medicare_code 为空）的本店药品
      Object.assign(searchParams, { medicare_code_status: 'unmapped' })
    } else if (val === 'library') {
      // TODO: 切到国家药品库 API 后续接入
    }
    getDataByPage()
  }

  const searchForm = ref({
    name: undefined,
    status: undefined,
    category_id: undefined,
    sort_by: undefined,
    sort_order: undefined
  })

  // 药品分类树数据
  const categoryTreeData = ref<any[]>([])

  const loadCategories = async () => {
    try {
      const { fetchGetDrugCategories } = await import('@/api/drug')
      const res = await fetchGetDrugCategories()
      // 添加"全部"节点
      categoryTreeData.value = [{ id: '', name: '全部分类', children: res || [] }]
    } catch (e) {
      console.error('加载分类失败:', e)
    }
  }
  loadCategories()

  // 根据分类名称获取对应的图标
  const getCategoryIcon = (data: any) => {
    if (data.id === '') return 'ri:apps-2-line' // 全部分类

    const name = data.name || ''

    // 匹配特定分类名称返回对应图标
    if (name.includes('西药')) return 'ri:capsule-fill'
    if (name.includes('中成药')) return 'ri:medicine-bottle-line'
    if (name.includes('中草药') || name.includes('中药')) return 'ri:leaf-line'
    if (name.includes('注射')) return 'ri:syringe-line'
    if (name.includes('输液')) return 'ri:drop-fill'
    if (name.includes('外用')) return 'ri:drop-line'
    if (name.includes('疫苗')) return 'ri:shield-cross-line'
    if (name.includes('耗材') || name.includes('器械')) return 'ri:stethoscope-line'
    if (name.includes('消毒')) return 'ri:flask-line'
    if (name.includes('保健')) return 'ri:heart-pulse-line'

    // 默认根据是否有子节点返回图标
    return data.children && data.children.length ? 'ri:folder-2-line' : 'ri:capsule-line'
  }

  const handleNodeClick = (data: any) => {
    searchForm.value.category_id = data.id || undefined
    handleSearch()
  }

  const searchItems = computed(() => [
    {
      label: '药品名称',
      key: 'name',
      type: 'input',
      placeholder: '请输入药品名称',
      clearable: true
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        clearable: true,
        options: [
          { label: '上架', value: '1' },
          { label: '下架', value: '0' }
        ]
      }
    },
    {
      label: '排序',
      key: 'sort_by',
      type: 'select',
      props: {
        placeholder: '默认排序',
        clearable: true,
        options: [
          { label: '库存升序', value: 'stock_asc' },
          { label: '库存降序', value: 'stock_desc' },
          { label: '售价升序', value: 'sell_price_asc' },
          { label: '售价降序', value: 'sell_price_desc' },
          { label: '名称排序', value: 'name_asc' }
        ]
      }
    }
  ])

  const {
    columns,
    columnChecks,
    data,
    loading,
    pagination,
    getDataByPage,
    searchParams,
    resetSearchParams,
    handleSizeChange,
    handleCurrentChange,
    refreshData
  } = useTable({
    core: {
      apiFn: fetchGetDrugList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'code', label: '药品编码', width: 160 },
        { prop: 'medicare_code', label: '医保编码', width: 140 },
        {
          prop: 'medicare_type',
          label: '医保类别',
          width: 90,
          formatter: (row: any) => {
            const t = row.medicare_type
            if (t === 'A') return h(ElTag, { type: 'success', size: 'small' }, () => '甲类')
            if (t === 'B') return h(ElTag, { type: 'warning', size: 'small' }, () => '乙类')
            if (t === 'C') return h(ElTag, { type: 'info', size: 'small' }, () => '丙类')
            return '-'
          }
        },
        { prop: 'name', label: '药品名称', minWidth: 150 },
        { prop: 'generic_name', label: '通用名', minWidth: 150 },
        {
          prop: 'category_name',
          label: '分类',
          width: 120,
          formatter: (row: any) => row?.category?.name || '-'
        },
        { prop: 'spec', label: '规格', width: 120 },
        { prop: 'manufacturer', label: '厂家', minWidth: 150 },
        {
          prop: 'trace_code',
          label: '追溯码',
          width: 100,
          formatter: (row: any) => {
            const flag = row?.medicine?.trace_code_flag
            if (flag === 1) return h(ElTag, { type: 'success', size: 'small' }, () => '有码')
            return h(ElTag, { type: 'info', size: 'small' }, () => '无码')
          }
        },
        {
          prop: 'stock',
          label: '库存',
          width: 100,
          formatter: (row: any) => {
            const stock = parseFloat(row.stock) || 0
            const warning = parseFloat(row.warning_stock) || 0
            if (stock <= warning && warning > 0) {
              return h(
                'span',
                { style: 'color: var(--el-color-danger); font-weight: 600' },
                stock.toString()
              )
            }
            return stock.toString()
          }
        },
        { prop: 'purchase_price', label: '进货价', width: 100 },
        { prop: 'sell_price', label: '销售价', width: 100 },
        {
          prop: 'allow_split_sale',
          label: '拆售',
          width: 100,
          formatter: (row: any) => {
            if (row.allow_split_sale === 1) {
              return h(ElTag, { type: 'success', size: 'small' }, () => '可拆售')
            }
            return h(ElTag, { type: 'info', size: 'small' }, () => '整售')
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 100,
          formatter: (row) =>
            h(ElTag, { type: row.status === 1 ? 'success' : 'danger' }, () =>
              row.status === 1 ? '上架' : '下架'
            )
        },
        { prop: 'created_at', label: '创建时间', minWidth: 180 },
        {
          prop: 'operation',
          label: '操作',
          width: 200,
          fixed: 'right',
          formatter: (row) => {
            const buttons = []

            if (hasAuth('DRUG_VIEW')) {
              buttons.push(
                h(ArtButtonTable, { type: 'view', onClick: () => showDialog('view', row) })
              )
            }
            if (hasAuth('DRUG_EDIT')) {
              buttons.push(
                h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
              )
            }
            if (hasAuth('DRUG_DELETE')) {
              buttons.push(h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) }))
            }

            return h('div', buttons)
          }
        }
      ]
    }
  })

  const handleSearch = () => {
    const params = { ...searchForm.value } as any
    // 解析排序字段（如 stock_asc -> sort_by=stock, sort_order=asc）
    if (params.sort_by) {
      const val = params.sort_by as string
      const lastIdx = val.lastIndexOf('_')
      params.sort_order = val.substring(lastIdx + 1)
      params.sort_by = val.substring(0, lastIdx)
    } else {
      params.sort_by = undefined
      params.sort_order = undefined
    }
    Object.assign(searchParams, params)
    getDataByPage()
  }

  const handleAddCommand = (command: string) => {
    if (command === 'manual') {
      showDialog('add')
    } else if (command === 'batch') {
      ElMessage.info('批量录入功能开发中...')
    } else if (command === 'photo') {
      ElMessage.info('拍照录入功能开发中...')
    }
  }

  const showDialog = (type: DialogType, row?: Record<string, any>) => {
    currentData.value = row || {}
    dialogType.value = type
    nextTick(() => (dialogVisible.value = true))
  }

  const handleDelete = (row: Record<string, any>) => {
    ElMessageBox.confirm('确定要删除该药品吗？', '删除药品', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'error'
    }).then(async () => {
      try {
        await fetchDeleteDrug(row.id)
        ElMessage.success('删除成功')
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

<style lang="scss" scoped>
  .drug-page {
    .category-sidebar {
      width: 260px;
      flex-shrink: 0;
      display: flex;
      flex-direction: column;
      background-color: var(--el-bg-color);
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
      border: 1px solid var(--el-border-color-lighter);
      overflow: hidden;
      transition: all 0.3s ease;

      .sidebar-header {
        padding: 18px 20px;
        border-bottom: 1px solid var(--el-border-color-lighter);
        background: linear-gradient(145deg, rgba(var(--el-color-primary-rgb), 0.04), transparent);

        .header-title {
          display: flex;
          align-items: center;
          gap: 8px;
          font-size: 16px;
          font-weight: 600;
          color: var(--el-text-color-primary);

          .title-icon {
            font-size: 20px;
            color: var(--el-color-primary);
          }
        }

        .collapse-btn {
          display: flex;
          align-items: center;
          justify-content: center;
          width: 28px;
          height: 28px;
          border-radius: 6px;
          color: var(--el-text-color-secondary);
          transition: all 0.2s;

          &:hover {
            background-color: var(--el-fill-color-light);
            color: var(--el-color-primary);
          }

          svg {
            font-size: 18px;
          }
        }
      }

      &.is-collapsed {
        width: 68px;

        .sidebar-header {
          padding: 18px 0;
          justify-content: center;
        }

        .sidebar-content {
          padding: 12px 6px;

          :deep(.custom-category-tree) {
            .el-tree-node__content {
              padding-left: 0 !important;
              justify-content: center;

              .el-tree-node__expand-icon {
                display: none;
              }
            }
            .tree-node-custom {
              justify-content: center;
              padding-right: 0;
              width: auto;

              .node-icon {
                margin-right: 0;
                font-size: 20px;
              }
            }
          }
        }
      }

      .sidebar-content {
        flex: 1;
        overflow: hidden;
        padding: 12px;

        /* 自定义 Element Plus 树形控件样式 */
        :deep(.custom-category-tree) {
          background: transparent;

          .el-tree-node__content {
            height: 42px;
            border-radius: 8px;
            margin-bottom: 4px;
            transition: all 0.2s ease;

            &:hover {
              background-color: var(--el-fill-color-light);
            }
          }

          .el-tree-node.is-current > .el-tree-node__content {
            background-color: var(--el-color-primary-light-9);
            color: var(--el-color-primary);
            font-weight: 600;

            .node-icon {
              color: var(--el-color-primary);
            }

            .node-count {
              background-color: white;
              color: var(--el-color-primary);
              box-shadow: 0 2px 6px rgba(var(--el-color-primary-rgb), 0.15);
            }
          }

          .tree-node-custom {
            display: flex;
            align-items: center;
            width: 100%;
            padding-right: 8px;

            .node-icon {
              font-size: 18px;
              margin-right: 10px;
              color: var(--el-text-color-secondary);
              transition: color 0.2s ease;
            }

            .node-label {
              flex: 1;
              font-size: 14px;
              overflow: hidden;
              text-overflow: ellipsis;
              white-space: nowrap;
            }

            .node-count {
              font-size: 12px;
              background-color: var(--el-fill-color);
              color: var(--el-text-color-secondary);
              padding: 2px 8px;
              border-radius: 12px;
              transition: all 0.2s ease;
              font-weight: 500;
              margin-left: 6px;
            }
          }

          /* 移除默认的焦点轮廓 */
          .el-tree-node:focus > .el-tree-node__content {
            background-color: transparent;
          }
          .el-tree-node.is-current:focus > .el-tree-node__content {
            background-color: var(--el-color-primary-light-9);
          }
        }
      }
    }

    /* 右侧展开按钮样式 */
    .collapse-btn-expand {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 6px;
      color: var(--el-text-color-regular);
      background-color: var(--el-fill-color-light);
      border: 1px solid var(--el-border-color-lighter);
      transition: all 0.2s ease;

      &:hover {
        background-color: var(--el-color-primary-light-9);
        color: var(--el-color-primary);
        border-color: var(--el-color-primary-light-7);
      }

      svg {
        font-size: 18px;
      }
    }

    /* 卡片圆角统一 */
    .custom-main-card {
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
      border: 1px solid var(--el-border-color-lighter);
      transition: all 0.3s ease;
    }

    /* 顶部胶囊切换栏 */
    .drug-view-tabs {
      flex-shrink: 0;
      padding: 4px 0 8px;
    }
  }
</style>
