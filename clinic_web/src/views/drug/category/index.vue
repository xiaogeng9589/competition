<!-- 药品分类管理页面 -->
<template>
  <div class="drug-category-page art-full-height">
    <ArtSearchBar
      v-model="searchForm"
      :items="searchItems"
      @reset="resetSearchParams"
      @search="handleSearch"
    />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton v-auth="'DRUG_CATEGORY_CREATE'" @click="showDialog('add')" v-ripple
            >新增分类</ElButton
          >
        </template>
      </ArtTableHeader>

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        row-key="id"
        :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />
    </ElCard>

    <!-- 新增/编辑弹窗 -->
    <ElDialog
      v-model="dialogVisible"
      :title="dialogTitle"
      width="500px"
      align-center
      :close-on-click-modal="false"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm ref="formRef" :model="formData" :rules="formRules" label-width="100px">
          <ElFormItem label="分类名称" prop="name">
            <ElInput v-model="formData.name" placeholder="请输入分类名称" />
          </ElFormItem>
          <ElFormItem label="分类编码" prop="code">
            <ElInput v-model="formData.code" placeholder="请输入分类编码" />
          </ElFormItem>
          <ElFormItem label="父级分类" prop="parent_id">
            <ElTreeSelect
              v-model="formData.parent_id"
              :data="categoryOptions"
              placeholder="请选择父级分类（可选）"
              clearable
              style="width: 100%"
              :props="{ label: 'name', value: 'id', children: 'children', disabled: 'disabled' }"
              check-strictly
              node-key="id"
            >
              <template #default="{ node, data }">
                <span>{{ data.name }}</span>
              </template>
            </ElTreeSelect>
          </ElFormItem>
          <ElFormItem label="排序" prop="sort">
            <ElInputNumber
              v-model="formData.sort"
              :min="0"
              placeholder="数字越小越靠前"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="状态" prop="status">
            <ElRadioGroup v-model="formData.status">
              <ElRadio :label="1">启用</ElRadio>
              <ElRadio :label="0">禁用</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="描述" prop="description">
            <ElInput
              v-model="formData.description"
              type="textarea"
              :rows="3"
              placeholder="请输入分类描述"
            />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmit">提交</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, h } from 'vue'
  import { ElMessage, ElMessageBox, ElTag, type FormInstance, type FormRules } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import {
    fetchGetDrugCategories,
    fetchAddDrugCategory,
    fetchUpdateDrugCategory,
    fetchDeleteDrugCategory
  } from '@/api/drug'
  import type { DialogType } from '@/types'

  defineOptions({ name: 'DrugCategory' })

  const { hasAuth } = useAuth()
  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  // 搜索表单
  const searchForm = ref({
    name: undefined,
    status: undefined
  })

  const searchItems = computed(() => [
    {
      label: '分类名称',
      key: 'name',
      type: 'input',
      placeholder: '请输入分类名称',
      clearable: true
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        options: [
          { label: '启用', value: 1 },
          { label: '禁用', value: 0 }
        ]
      }
    }
  ])

  // 分类选项（用于父级分类选择）
  interface CategoryItem {
    id: number
    name: string
    status?: number
    [key: string]: any
  }
  const categoryOptions = ref<any[]>([])

  // 使用 useTable hook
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
      apiFn: fetchGetDrugCategories,
      apiParams: { page: 1, size: 15, clinic_id: clinicId.value, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'name', label: '分类名称', minWidth: 150 },
        { prop: 'code', label: '分类编码', width: 120 },
        {
          prop: 'parent',
          label: '父级分类',
          width: 150,
          formatter: (row: any) => row.parent?.name || '-'
        },
        { prop: 'sort', label: '排序', width: 80 },
        {
          prop: 'status',
          label: '状态',
          width: 100,
          formatter: (row: CategoryItem) =>
            h(ElTag, { type: row.status === 1 ? 'success' : 'danger' }, () =>
              row.status === 1 ? '启用' : '禁用'
            )
        },
        { prop: 'description', label: '描述', minWidth: 200 },
        { prop: 'created_at', label: '创建时间', minWidth: 180 },
        {
          prop: 'operation',
          label: '操作',
          width: 160,
          fixed: 'right',
          formatter: (row) => {
            const buttons = []

            if (hasAuth('DRUG_CATEGORY_EDIT')) {
              buttons.push(
                h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
              )
            }

            if (hasAuth('DRUG_CATEGORY_DELETE')) {
              buttons.push(h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) }))
            }

            return h('div', buttons)
          }
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, { clinic_id: clinicId.value, ...searchForm.value })
    getData()
  }

  // 弹窗相关
  const dialogVisible = ref(false)
  const dialogTitle = ref('新增分类')
  const dialogType = ref<DialogType>('add')
  const formRef = ref<FormInstance>()
  const submitLoading = ref(false)
  const formData = ref({
    id: undefined as number | undefined,
    name: '',
    code: '',
    parent_id: 0,
    sort: 0,
    status: 1,
    description: ''
  })

  // 计算需要禁用的分类ID（自身及其子孙节点）
  const disabledCategoryIds = computed(() => {
    if (!formData.value.id) return []
    const ids = new Set([formData.value.id])

    const findChildren = (parentId: number) => {
      categoryOptions.value.forEach((item) => {
        if (item.parent_id === parentId) {
          ids.add(item.id)
          findChildren(item.id)
        }
      })
    }

    findChildren(formData.value.id)
    return Array.from(ids)
  })

  const formRules: FormRules = {
    name: [{ required: true, message: '请输入分类名称', trigger: 'blur' }],
    code: [{ required: true, message: '请输入分类编码', trigger: 'blur' }]
  }

  // 加载分类选项
  const loadCategoryOptions = async () => {
    try {
      const res = (await fetchGetDrugCategories({
        clinic_id: clinicId.value,
        status: 1,
        scope: 'options'
      })) as any

      // 添加"无（顶级分类）"选项
      const options = res.list || res || []

      // 处理禁用状态（如果是编辑模式）
      if (formData.value.id) {
        const disableChildren = (items: any[]) => {
          items.forEach((item) => {
            if (item.id === formData.value.id) {
              item.disabled = true
              // 禁用子节点
              if (item.children) {
                const markDisabled = (nodes: any[]) => {
                  nodes.forEach((node) => {
                    node.disabled = true
                    if (node.children) markDisabled(node.children)
                  })
                }
                markDisabled(item.children)
              }
            } else if (item.children) {
              disableChildren(item.children)
            }
          })
        }
        disableChildren(options)
      }

      categoryOptions.value = [{ id: 0, name: '无（顶级分类）', children: [] }, ...options]
    } catch (error) {
      console.error('获取分类列表失败:', error)
    }
  }

  const showDialog = async (type: DialogType, row?: Record<string, any>) => {
    dialogType.value = type
    dialogTitle.value = type === 'add' ? '新增分类' : '编辑分类'

    // 加载分类选项
    // await loadCategoryOptions()

    if (type === 'add') {
      formData.value = {
        id: undefined,
        name: '',
        code: '',
        parent_id: 0,
        sort: 0,
        status: 1,
        description: ''
      }
    } else {
      formData.value = {
        id: row?.id,
        name: row?.name || '',
        code: row?.code || '',
        parent_id: row?.parent_id || 0,
        sort: row?.sort || 0,
        status: row?.status ?? 1,
        description: row?.description || ''
      }
    }

    // 加载分类选项（需要在 formData 赋值后，以便正确计算禁用状态）
    await loadCategoryOptions()

    dialogVisible.value = true
  }

  const handleSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid) => {
      if (!valid) return

      submitLoading.value = true
      try {
        const data = {
          ...formData.value,
          clinic_id: clinicId.value
        }

        if (formData.value.id) {
          await fetchUpdateDrugCategory(formData.value.id, data)
          ElMessage.success('更新成功')
        } else {
          await fetchAddDrugCategory(data)
          ElMessage.success('新增成功')
        }

        dialogVisible.value = false
        refreshData()
      } catch (error: any) {
        console.error('提交失败:', error)
        ElMessage.error(error.response?.data?.msg || '操作失败')
      } finally {
        submitLoading.value = false
      }
    })
  }

  const handleDelete = (row: Record<string, any>) => {
    ElMessageBox.confirm('确定要删除该分类吗？删除后不可恢复！', '删除分类', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'error'
    }).then(async () => {
      try {
        await fetchDeleteDrugCategory(row.id)
        ElMessage.success('删除成功')
        refreshData()
      } catch (error) {
        console.error('删除失败:', error)
      }
    })
  }
</script>

<style scoped lang="scss">
  .drug-category-page {
    padding: 20px;
  }
</style>
