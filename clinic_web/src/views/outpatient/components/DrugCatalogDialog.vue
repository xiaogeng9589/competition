<template>
  <ElDialog
    v-model="visible"
    title="药品目录"
    width="min(1100px, 96vw)"
    top="4vh"
    append-to-body
    destroy-on-close
    class="drug-catalog-dialog"
    :close-on-click-modal="false"
    :close-on-press-escape="!adding"
    :show-close="!adding"
  >
    <div class="catalog-search">
      <ElInput
        v-model="keyword"
        placeholder="请输入药品名称搜索"
        aria-label="药品目录搜索"
        clearable
        maxlength="100"
        :disabled="adding"
        @input="scheduleSearch"
        @keydown.enter.prevent="searchNow"
      >
        <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
      </ElInput>
    </div>
    <div class="catalog-body">
      <aside class="catalog-types" aria-label="药品类型">
        <button
          v-for="type in ['西药', '中成药']"
          :key="type"
          type="button"
          :class="{ active: drugType === type }"
          :aria-pressed="drugType === type"
          :disabled="adding"
          @click="changeType(type)"
          >{{ type }}</button
        >
      </aside>
      <aside class="catalog-categories" aria-label="药品分类">
        <ElScrollbar height="100%">
          <button
            v-for="category in categoryOptions"
            :key="category.id"
            type="button"
            :class="{ active: categoryId === category.id }"
            :aria-pressed="categoryId === category.id"
            :title="category.name"
            :disabled="adding"
            @click="changeCategory(category.id)"
            >{{ category.name }}</button
          >
          <div v-if="categoryError" class="category-error">
            分类加载失败
            <ElButton link type="primary" @click="loadCategories">重试</ElButton>
          </div>
        </ElScrollbar>
      </aside>
      <main v-loading="loading" class="catalog-results">
        <div v-if="error" class="catalog-error">
          <span>{{ error }}</span
          ><ElButton type="primary" plain @click="loadDrugs">重试</ElButton>
        </div>
        <ElTable
          v-else
          ref="table"
          :data="rows"
          row-key="id"
          height="100%"
          border
          @selection-change="selectionChanged"
        >
          <ElTableColumn type="selection" width="46" :selectable="selectable" />
          <ElTableColumn label="名称" min-width="235" show-overflow-tooltip>
            <template #default="{ row }">
              <span>{{ row.name }}</span
              ><small class="catalog-spec"> {{ row.spec }}</small>
              <ElTag v-if="existingIds.has(row.id)" size="small" type="info">已添加</ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn label="医保码" min-width="130" show-overflow-tooltip>
            <template #default="{ row }">{{
              row.medicare_code || row.medicine?.medical_insurance_code || '—'
            }}</template>
          </ElTableColumn>
          <ElTableColumn prop="manufacturer" label="厂家" min-width="175" show-overflow-tooltip>
            <template #default="{ row }">{{ row.manufacturer || '—' }}</template>
          </ElTableColumn>
          <ElTableColumn label="库存" width="100">
            <template #default="{ row }"
              ><span :class="{ 'no-stock': Number(row.stock || 0) <= 0 }"
                >{{ Number(row.stock || 0) }}{{ row.unit }}</span
              ></template
            >
          </ElTableColumn>
          <ElTableColumn label="价格" width="90" align="right">
            <template #default="{ row }">{{ Number(row.sell_price || 0).toFixed(2) }}</template>
          </ElTableColumn>
          <template #empty>{{ loading ? '正在加载药品…' : '暂无符合条件的药品' }}</template>
        </ElTable>
        <ElPagination
          :current-page="page"
          :page-size="pageSize"
          :total="total"
          :disabled="loading || adding"
          layout="total, prev, pager, next"
          small
          @current-change="changePage"
        />
      </main>
    </div>
    <template #footer>
      <div class="catalog-footer">
        <div class="catalog-selected"
          >已选：<strong>{{ selected.size }}</strong>
          <ElButton v-if="selected.size" link :disabled="adding" @click="clearSelection"
            >清空</ElButton
          >
        </div>
        <div
          ><ElButton :disabled="adding" @click="visible = false">取消</ElButton>
          <ElButton
            type="primary"
            :disabled="!selected.size || loading"
            :loading="adding"
            @click="confirmSelection"
            >添加至处方</ElButton
          >
        </div>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
  import { ElMessage, type TableInstance } from 'element-plus'
  import { fetchGetDrugCategories, fetchGetDrugDetail, fetchGetDrugList } from '@/api/drug'
  import type { DrugResult } from './prescriptionTypes'

  const visible = defineModel<boolean>({ required: true })
  const props = defineProps<{ existingDrugIds: number[] }>()
  const emit = defineEmits<{ add: [drugs: DrugResult[]] }>()
  const existingIds = computed(() => new Set(props.existingDrugIds))
  const keyword = ref('')
  const drugType = ref('西药')
  const categoryId = ref<number>()
  const categories = ref<Api.Drug.CategoryItem[]>([])
  const categoryError = ref(false)
  const rows = ref<DrugResult[]>([])
  const selected = ref(new Map<number, DrugResult>())
  const table = ref<TableInstance>()
  const page = ref(1)
  const total = ref(0)
  const pageSize = 20
  const loading = ref(false)
  const adding = ref(false)
  const error = ref('')
  let requestId = 0
  let categoryRequestId = 0
  let syncingSelection = false
  let timer: ReturnType<typeof setTimeout> | undefined

  const categoryOptions = computed(() => {
    const root = categories.value.find((category) => category.name === drugType.value)
    const source = root?.children?.length
      ? root.children
      : drugType.value === '中成药'
        ? categories.value.filter((category) => category.name.includes('中成药'))
        : categories.value
    const flatten = (entries: Api.Drug.CategoryItem[]): Api.Drug.CategoryItem[] =>
      entries.flatMap((entry) => [entry, ...flatten(entry.children || [])])
    const applicable = (entries: Api.Drug.CategoryItem[]): Api.Drug.CategoryItem[] =>
      entries
        .filter(
          (entry) =>
            !['中药', '中草药', '中药饮片', '中药颗粒'].includes(entry.name) &&
            (drugType.value !== '西药' || entry.name !== '中成药')
        )
        .map((entry) => ({ ...entry, children: applicable(entry.children || []) }))
    return flatten(applicable(source))
  })

  function selectable(drug: DrugResult) {
    return !adding.value && Number(drug.stock || 0) > 0 && !existingIds.value.has(drug.id)
  }
  async function syncSelection() {
    syncingSelection = true
    try {
      await nextTick()
      table.value?.clearSelection()
      for (const row of rows.value) {
        if (selected.value.has(row.id)) table.value?.toggleRowSelection(row, true)
      }
    } finally {
      syncingSelection = false
    }
  }
  function selectionChanged(selection: DrugResult[]) {
    if (syncingSelection || loading.value || adding.value) return
    const next = new Map(selected.value)
    for (const row of rows.value) next.delete(row.id)
    for (const row of selection) if (selectable(row)) next.set(row.id, row)
    selected.value = next
  }
  function clearSelection() {
    selected.value = new Map()
    void syncSelection()
  }
  async function loadCategories() {
    const id = ++categoryRequestId
    categoryError.value = false
    try {
      const response = await fetchGetDrugCategories({ scope: 'options', status: 1 })
      if (id === categoryRequestId && visible.value) categories.value = response
    } catch {
      if (id === categoryRequestId && visible.value) categoryError.value = true
    }
  }
  async function loadDrugs() {
    clearTimeout(timer)
    const id = ++requestId
    loading.value = true
    error.value = ''
    try {
      const response = await fetchGetDrugList({
        page: page.value,
        size: pageSize,
        status: 1,
        keyword: keyword.value.trim() || undefined,
        type: drugType.value,
        category_id: categoryId.value,
        prescription_kind: 'catalog',
        sort_by: 'stock',
        sort_order: 'desc'
      })
      if (id !== requestId || !visible.value) return
      rows.value = response.list as DrugResult[]
      total.value = response.total || 0
      await syncSelection()
    } catch (cause) {
      if (id === requestId && visible.value)
        error.value =
          cause instanceof Error ? `药品加载失败：${cause.message}` : '药品加载失败，请重试'
    } finally {
      if (id === requestId) loading.value = false
    }
  }
  function searchNow() {
    page.value = 1
    void loadDrugs()
  }
  function scheduleSearch() {
    clearTimeout(timer)
    requestId++
    loading.value = true
    timer = setTimeout(searchNow, 300)
  }
  function changeType(type: string) {
    drugType.value = type
    categoryId.value = undefined
    searchNow()
  }
  function changeCategory(id: number) {
    categoryId.value = id
    searchNow()
  }
  function changePage(value: number) {
    page.value = value
    void loadDrugs()
  }
  async function confirmSelection() {
    if (adding.value || !selected.value.size) return
    adding.value = true
    try {
      const drugs = await Promise.all(
        [...selected.value.values()].map(async (row) => {
          const fresh = (await fetchGetDrugDetail(row.id)) as DrugResult & { status: number }
          if (Number(fresh.status) !== 1 || Number(fresh.stock || 0) <= 0)
            throw new Error(`${row.name}已下架或无库存，请重新选择`)
          return {
            ...row,
            ...fresh,
            allow_split_sale: row.allow_split_sale === 0 ? 0 : fresh.allow_split_sale
          }
        })
      )
      if (visible.value) emit('add', drugs)
    } catch (cause) {
      ElMessage.error(cause instanceof Error ? cause.message : '药品信息更新失败，请重试')
    } finally {
      adding.value = false
    }
  }
  watch(visible, (open) => {
    clearTimeout(timer)
    requestId++
    categoryRequestId++
    if (!open) return
    keyword.value = ''
    drugType.value = '西药'
    categoryId.value = undefined
    page.value = 1
    rows.value = []
    total.value = 0
    categories.value = []
    selected.value = new Map()
    void loadCategories()
    void loadDrugs()
  })
  onBeforeUnmount(() => {
    clearTimeout(timer)
    requestId++
    categoryRequestId++
  })
</script>

<style lang="scss">
  .drug-catalog-dialog {
    --el-dialog-padding-primary: 0px;
    display: flex;
    flex-direction: column;
    height: 90dvh;
    max-height: 950px;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--art-card-border);
    border-radius: 8px;
    .el-dialog__header {
      margin: 0;
      padding: 18px 22px;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
    .el-dialog__title {
      font-size: 16px;
      font-weight: 600;
    }
    .el-dialog__body {
      display: flex;
      flex: 1;
      flex-direction: column;
      min-height: 0;
      padding: 0 !important;
    }
    .el-dialog__footer {
      padding: 12px 22px;
      border-top: 1px solid var(--el-border-color-lighter);
    }
    .catalog-search {
      padding: 12px 22px;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
    .catalog-search .el-input {
      width: min(380px, 100%);
    }
    .catalog-body {
      display: grid;
      grid-template-columns: 100px 110px minmax(0, 1fr);
      flex: 1;
      min-height: 0;
    }
    .catalog-types,
    .catalog-categories {
      min-width: 0;
      min-height: 0;
      border-right: 1px solid var(--el-border-color-lighter);
    }
    .catalog-types button,
    .catalog-categories button {
      display: block;
      width: 100%;
      min-height: 36px;
      padding: 8px 16px;
      text-align: left;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      border: 0;
      background: transparent;
      color: var(--el-text-color-primary);
      cursor: pointer;
      &:hover,
      &:focus-visible {
        background: var(--el-fill-color-light);
      }
      &.active {
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 10%, var(--el-bg-color));
      }
      &:disabled {
        cursor: default;
      }
    }
    .catalog-results {
      display: flex;
      flex-direction: column;
      gap: 16px;
      min-width: 0;
      min-height: 0;
      padding: 0;
    }
    .catalog-results .el-table {
      --el-table-row-hover-bg-color: var(--el-fill-color-light);
      --el-table-current-row-bg-color: var(--el-fill-color-light);
      flex: 1;
      min-height: 0;
      width: 100%;
      border-radius: 0;
    }
    .catalog-results .el-pagination {
      flex-shrink: 0;
      justify-content: flex-end;
      padding: 0 22px 16px;
    }
    .catalog-spec {
      color: var(--el-text-color-secondary);
      font-size: 12px;
    }
    .no-stock {
      color: var(--el-color-warning);
    }
    .catalog-error {
      display: flex;
      flex: 1;
      justify-content: center;
      align-items: center;
      gap: 12px;
    }
    .category-error {
      padding: 12px;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
    .catalog-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .catalog-selected {
      display: flex;
      align-items: center;
      gap: 6px;
      color: var(--el-text-color-primary);
    }
    @media (max-width: 680px) {
      .catalog-body {
        grid-template-columns: 70px 90px minmax(0, 1fr);
      }
      .catalog-results .el-pagination {
        padding: 0 12px 12px;
      }
      .catalog-types button,
      .catalog-categories button {
        padding: 8px 10px;
      }
      .el-dialog__footer {
        padding: 12px;
      }
      .catalog-results .el-pagination .el-pagination__total {
        display: none;
      }
    }
  }
</style>
