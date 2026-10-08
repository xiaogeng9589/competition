<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新增领用申请' : '申请详情'"
    width="900px"
    align-center
    :close-on-click-modal="false"
  >
    <!-- 查看详情模式 -->
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div v-if="dialogType === 'view'" class="apply-detail">
        <ElDescriptions :column="2" border>
          <ElDescriptionsItem label="申请单号">{{ applyDetail.id || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="申请人">{{
            applyDetail.applicant?.real_name || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="申请时间">{{
            applyDetail.apply_time || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="状态">
            <ElTag :type="getStatusType(applyDetail.status)">{{
              getStatusText(applyDetail.status)
            }}</ElTag>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="标题" :span="2">{{
            applyDetail.title || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="备注" :span="2">{{
            applyDetail.remark || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem v-if="applyDetail.auditor" label="审核人">{{
            applyDetail.auditor?.real_name || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem v-if="applyDetail.audit_time" label="审核时间">{{
            applyDetail.audit_time || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem v-if="applyDetail.reject_reason" label="拒绝原因" :span="2">{{
            applyDetail.reject_reason || '-'
          }}</ElDescriptionsItem>
        </ElDescriptions>
        <ElDivider content-position="left">申请明细</ElDivider>
        <ElTable :data="applyDetail.items || []" border>
          <ElTableColumn type="index" label="序号" width="60" />
          <ElTableColumn prop="drug.name" label="药品名称" min-width="150" />
          <ElTableColumn prop="drug.spec" label="规格" width="120" />
          <ElTableColumn prop="apply_quantity" label="申请数量" width="100" />
          <ElTableColumn prop="actual_quantity" label="实际数量" width="100" />
          <ElTableColumn prop="purpose" label="用途" min-width="150" show-overflow-tooltip />
        </ElTable>
      </div>

      <!-- 新增模式 -->
      <div v-else class="apply-create-layout">
        <!-- 顶部表单 -->
        <ElForm ref="formRef" :model="formData" :rules="rules" label-width="60px" class="top-form">
          <div style="display: flex; gap: 16px">
            <ElFormItem label="标题" prop="title" style="flex: 1">
              <ElInput v-model="formData.title" placeholder="请输入申请标题" />
            </ElFormItem>
            <ElFormItem label="备注" style="flex: 1">
              <ElInput v-model="formData.remark" placeholder="选填" />
            </ElFormItem>
          </div>
        </ElForm>

        <!-- 药品选择区域 -->
        <div class="drug-picker-area">
          <!-- 左侧：分类 + 药品列表 -->
          <div class="picker-left">
            <div class="picker-header">
              <ElInput
                v-model="drugKeyword"
                placeholder="搜索药品名称"
                clearable
                size="small"
                @input="filterDrugs"
              >
                <template #prefix>
                  <ElIcon><Search /></ElIcon>
                </template>
              </ElInput>
            </div>
            <!-- 分类标签 -->
            <div class="category-tabs app-tab-header">
              <span
                class="cat-tag"
                :class="{ active: activeCategoryId === null }"
                @click="selectCategory(null)"
                >全部</span
              >
              <span
                v-for="cat in categoryList"
                :key="cat.id"
                class="cat-tag"
                :class="{ active: activeCategoryId === cat.id }"
                @click="selectCategory(cat.id)"
                >{{ cat.name }}</span
              >
            </div>
            <!-- 药品列表 -->
            <ElScrollbar
              class="drug-list-scroll app-scrollbar"
              v-loading="loadingDrugs"
              view-style="display: block"
            >
              <div
                v-for="drug in filteredDrugList"
                :key="drug.id"
                class="drug-row"
                :class="{ disabled: (drug.stock || 0) <= 0, selected: selectedMap.has(drug.id) }"
                @click="addDrug(drug)"
              >
                <div class="drug-main">
                  <span class="drug-name">{{ drug.name }}</span>
                  <ElTag v-if="drug.category?.name" size="small" type="info">{{
                    drug.category.name
                  }}</ElTag>
                </div>
                <div class="drug-meta">
                  <span class="drug-spec">{{ drug.spec }}</span>
                  <span
                    class="drug-stock"
                    :class="{ warn: (drug.stock || 0) <= (drug.min_stock || 0) }"
                  >
                    库存: {{ drug.stock || 0 }}{{ drug.unit }}
                  </span>
                </div>
              </div>
              <ElEmpty
                v-if="!filteredDrugList.length && !loadingDrugs"
                description="暂无药品"
                :image-size="40"
              />
            </ElScrollbar>
          </div>

          <!-- 右侧：已选清单 -->
          <div class="picker-right">
            <div class="picker-header">
              <span class="selected-title">已选药品 ({{ selectedItems.length }})</span>
              <ElButton
                v-if="selectedItems.length"
                text
                size="small"
                type="danger"
                @click="clearAll"
                >清空</ElButton
              >
            </div>
            <ElScrollbar class="selected-list-scroll app-scrollbar" view-style="display: block">
              <div v-for="(item, idx) in selectedItems" :key="item.drug_id" class="selected-item">
                <div class="item-top">
                  <span class="item-name">{{ item.name }}</span>
                  <ElButton text size="small" type="danger" @click="removeItem(idx)">
                    <ElIcon><Close /></ElIcon>
                  </ElButton>
                </div>
                <div class="item-spec">{{ item.spec }}</div>
                <div class="item-bottom">
                  <ElInputNumber
                    v-model="item.quantity"
                    :min="1"
                    :max="999"
                    size="small"
                    controls-position="right"
                    style="width: 100px"
                  />
                  <span class="item-unit">{{ item.unit }}</span>
                  <ElInput
                    v-model="item.purpose"
                    placeholder="用途"
                    size="small"
                    style="flex: 1; margin-left: 8px"
                  />
                </div>
              </div>
              <ElEmpty
                v-if="!selectedItems.length"
                description="点击左侧药品添加"
                :image-size="40"
              />
            </ElScrollbar>
          </div>
        </div> </div
    ></ElScrollbar>

    <template #footer v-if="dialogType !== 'view'">
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton
        type="primary"
        :loading="submitLoading"
        :disabled="!selectedItems.length"
        @click="handleSubmit"
      >
        提交 ({{ selectedItems.length }})
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import { Search, Close } from '@element-plus/icons-vue'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddDrugApply, fetchGetDrugApplyDetail } from '@/api/stock'
  import { fetchGetDrugList, fetchGetDrugCategories } from '@/api/drug'

  interface Props {
    visible: boolean
    type: string
    applyData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  interface SelectedDrug {
    drug_id: number
    name: string
    spec: string
    unit: string
    quantity: number
    purpose: string
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const applyDetail = ref<any>({})
  const submitLoading = ref(false)
  const loadingDrugs = ref(false)

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })
  const dialogType = computed(() => props.type)
  const formRef = ref<FormInstance>()

  const formData = reactive({ title: '', remark: '' })
  const rules: FormRules = {
    title: [{ required: true, message: '请输入申请标题', trigger: 'blur' }]
  }

  // 药品数据
  const drugList = ref<any[]>([])
  const categoryList = ref<any[]>([])
  const activeCategoryId = ref<number | null>(null)
  const drugKeyword = ref('')

  // 已选药品
  const selectedItems = ref<SelectedDrug[]>([])
  const selectedMap = computed(() => new Set(selectedItems.value.map((i) => i.drug_id)))

  const STATUS_MAP: Record<
    number,
    { text: string; type: 'warning' | 'success' | 'danger' | 'info' }
  > = {
    1: { text: '待审核', type: 'warning' },
    2: { text: '已通过', type: 'success' },
    3: { text: '已拒绝', type: 'danger' },
    4: { text: '已取消', type: 'info' }
  }
  const getStatusText = (status: number) => STATUS_MAP[status]?.text || '未知'
  const getStatusType = (status: number) => STATUS_MAP[status]?.type || 'info'

  const filteredDrugList = computed(() => {
    let list = drugList.value
    if (activeCategoryId.value !== null) {
      list = list.filter((d: any) => d.category_id === activeCategoryId.value)
    }
    if (drugKeyword.value) {
      const kw = drugKeyword.value.toLowerCase()
      list = list.filter((d: any) => d.name?.toLowerCase().includes(kw))
    }
    return list
  })

  const filterDrugs = () => {} // computed handles it

  const selectCategory = (id: number | null) => {
    activeCategoryId.value = id
  }

  const addDrug = (drug: any) => {
    if ((drug.stock || 0) <= 0) return
    if (selectedMap.value.has(drug.id)) {
      // 已选中则增加数量
      const item = selectedItems.value.find((i) => i.drug_id === drug.id)
      if (item) item.quantity++
      return
    }
    selectedItems.value.push({
      drug_id: drug.id,
      name: drug.name,
      spec: drug.spec || '',
      unit: drug.unit || '',
      quantity: 1,
      purpose: ''
    })
  }

  const removeItem = (idx: number) => {
    selectedItems.value.splice(idx, 1)
  }

  const clearAll = () => {
    selectedItems.value = []
  }

  const loadData = async () => {
    loadingDrugs.value = true
    try {
      const [drugRes, catRes] = await Promise.all([
        fetchGetDrugList({ status: 1, size: 500 }),
        fetchGetDrugCategories({ status: 1 })
      ])
      drugList.value = (drugRes as any).list || []
      // 分类可能是树形或扁平
      const cats = (catRes as any) || []
      categoryList.value = Array.isArray(cats) ? cats : cats.list || []
    } catch (e) {
      console.error('加载药品数据失败:', e)
    } finally {
      loadingDrugs.value = false
    }
  }

  const loadApplyDetail = async (id: number) => {
    try {
      const res = await fetchGetDrugApplyDetail(id)
      applyDetail.value = res || {}
    } catch (e) {
      console.error('获取申请详情失败:', e)
      ElMessage.error('获取申请详情失败')
    }
  }

  watch(
    () => [props.visible, props.type, props.applyData],
    ([visible]) => {
      if (visible) {
        if (props.type === 'view' && props.applyData?.id) {
          loadApplyDetail(props.applyData.id)
        } else if (props.type === 'add') {
          loadData()
          Object.assign(formData, { title: '', remark: '' })
          selectedItems.value = []
          activeCategoryId.value = null
          drugKeyword.value = ''
          nextTick(() => formRef.value?.clearValidate())
        }
      }
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate(async (valid) => {
      if (valid) {
        if (!selectedItems.value.length) {
          ElMessage.warning('请至少选择一个药品')
          return
        }
        try {
          submitLoading.value = true
          const submitData = {
            title: formData.title,
            remark: formData.remark || '',
            items: selectedItems.value.map((item) => ({
              drug_id: item.drug_id,
              quantity: item.quantity,
              remark: item.purpose || ''
            }))
          }
          await fetchAddDrugApply(submitData)
          ElMessage.success('领用申请提交成功')
          dialogVisible.value = false
          emit('submit')
        } catch (e) {
          console.error('提交失败:', e)
        } finally {
          submitLoading.value = false
        }
      }
    })
  }
</script>

<style scoped lang="scss">
  .apply-detail {
    :deep(.el-descriptions) {
      margin-bottom: 20px;
    }
    :deep(.el-divider) {
      margin: 20px 0;
    }
  }

  .apply-create-layout {
    .top-form {
      margin-bottom: 12px;
    }

    .drug-picker-area {
      display: flex;
      gap: 12px;
      height: 420px;
      border: 1px solid var(--el-border-color-lighter);
      border-radius: 8px;
      overflow: hidden;
    }

    .picker-left {
      flex: 1;
      display: flex;
      flex-direction: column;
      border-right: 1px solid var(--el-border-color-lighter);

      .picker-header {
        padding: 10px 12px 6px;
      }

      .category-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px 12px 8px;
        border-bottom: 1px solid var(--el-border-color-lighter);

        .cat-tag {
          padding: 2px 10px;
          font-size: 12px;
          border-radius: 12px;
          cursor: pointer;
          background: var(--el-fill-color-light);
          color: var(--el-text-color-regular);
          transition: all 0.2s;
          white-space: nowrap;

          &:hover {
            background: var(--el-color-primary-light-8);
          }
          &.active {
            background: var(--el-color-primary);
            color: #fff;
          }
        }
      }

      .drug-list-scroll {
        flex: 1;
        overflow: hidden;
        padding: 4px 0;
      }

      .drug-row {
        display: flex;
        flex-direction: column;
        padding: 8px 12px;
        cursor: pointer;
        transition: background 0.15s;

        &:hover {
          background: var(--el-fill-color-light);
        }
        &.selected {
          background: var(--el-color-primary-light-9);
        }
        &.disabled {
          opacity: 0.4;
          cursor: not-allowed;
        }

        .drug-main {
          display: flex;
          align-items: center;
          gap: 6px;
          .drug-name {
            font-size: 13px;
            font-weight: 500;
          }
        }
        .drug-meta {
          display: flex;
          justify-content: space-between;
          margin-top: 2px;
          font-size: 12px;
          color: var(--el-text-color-secondary);
          .drug-stock.warn {
            color: var(--el-color-warning);
          }
        }
      }
    }

    .picker-right {
      width: 320px;
      display: flex;
      flex-direction: column;

      .picker-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 12px 6px;
        .selected-title {
          font-size: 13px;
          font-weight: 500;
        }
      }

      .selected-list-scroll {
        flex: 1;
        overflow: hidden;
        padding: 4px 12px;
      }

      .selected-item {
        padding: 8px;
        margin-bottom: 8px;
        border-radius: 6px;
        background: var(--el-fill-color-lighter);

        .item-top {
          display: flex;
          justify-content: space-between;
          align-items: center;
          .item-name {
            font-size: 13px;
            font-weight: 500;
          }
        }
        .item-spec {
          font-size: 12px;
          color: var(--el-text-color-secondary);
          margin: 2px 0 6px;
        }
        .item-bottom {
          display: flex;
          align-items: center;
          .item-unit {
            font-size: 12px;
            color: var(--el-text-color-secondary);
            margin-left: 4px;
          }
        }
      }
    }
  }
</style>
