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
        :placeholder="catalogGroup === 'service' ? '请输入项目名称搜索' : '请输入药品名称搜索'"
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
      <aside class="catalog-categories" aria-label="目录分类">
        <ElScrollbar height="100%">
          <button
            v-for="group in catalogGroups"
            :key="group.key"
            type="button"
            :class="{ active: catalogGroup === group.key }"
            :aria-pressed="catalogGroup === group.key"
            :disabled="adding"
            @click="changeCategory(group.key)"
            >{{ group.name }}</button
          >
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
          row-key="catalogKey"
          height="100%"
          border
          @selection-change="selectionChanged"
        >
          <ElTableColumn type="selection" width="46" :selectable="selectable" />
          <ElTableColumn label="名称" min-width="235" show-overflow-tooltip>
            <template #default="{ row }">
              <span>{{ row.name }}</span
              ><small class="catalog-spec"> {{ row.spec }}</small>
              <ElTag v-if="alreadyAdded(row)" size="small" type="info">已添加</ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn
            v-if="catalogGroup !== 'service'"
            label="医保码"
            min-width="130"
            show-overflow-tooltip
          >
            <template #default="{ row }">{{
              row.medicare_code || row.medicine?.medical_insurance_code || '—'
            }}</template>
          </ElTableColumn>
          <ElTableColumn
            v-if="catalogGroup !== 'service'"
            prop="manufacturer"
            label="厂家"
            min-width="175"
            show-overflow-tooltip
          >
            <template #default="{ row }">{{ row.manufacturer || '—' }}</template>
          </ElTableColumn>
          <ElTableColumn v-if="catalogGroup !== 'service'" label="库存" width="100">
            <template #default="{ row }"
              ><span :class="{ 'no-stock': Number(row.stock || 0) <= 0 }"
                >{{ Number(row.stock || 0) }}{{ row.unit }}</span
              ></template
            >
          </ElTableColumn>
          <ElTableColumn v-if="catalogGroup === 'service'" label="项目类别" min-width="150"
            ><template #default="{ row }">{{ row.service?.category }}</template></ElTableColumn
          >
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
  import { fetchGetDrugDetail, fetchGetDrugList } from '@/api/drug'
  import { fetchClinicServiceItems } from '@/api/clinic-service-items'
  import type { DrugResult, CatalogEntry, PrescriptionKind } from './prescriptionTypes'

  const visible = defineModel<boolean>({ required: true })
  const props = defineProps<{ existingDrugIds: number[]; existingServiceIds: number[] }>()
  const emit = defineEmits<{ add: [drugs: CatalogEntry[]] }>()
  const existingIds = computed(() => new Set(props.existingDrugIds))
  const keyword = ref('')
  const catalogGroups = [
    { key: 'western', name: '成药' },
    { key: 'proprietary', name: '中成药' },
    { key: 'herbal', name: '中药材' },
    { key: 'infusion', name: '输注' },
    { key: 'external', name: '外治' },
    { key: 'service', name: '项目' }
  ]
  const catalogGroup = ref('western')
  const rows = ref<CatalogEntry[]>([])
  const selected = ref(new Map<string, CatalogEntry>())
  const table = ref<TableInstance>()
  const page = ref(1)
  const total = ref(0)
  const pageSize = 20
  const loading = ref(false)
  const adding = ref(false)
  const error = ref('')
  let requestId = 0
  let syncingSelection = false
  let timer: ReturnType<typeof setTimeout> | undefined

  function alreadyAdded(row: CatalogEntry) {
    return row.service ? props.existingServiceIds.includes(row.id) : existingIds.value.has(row.id)
  }
  function selectable(row: CatalogEntry) {
    return (
      !adding.value &&
      !alreadyAdded(row) &&
      (row.service ? row.service.enabled : Number(row.stock || 0) > 0)
    )
  }
  async function syncSelection() {
    syncingSelection = true
    try {
      await nextTick()
      table.value?.clearSelection()
      for (const row of rows.value) {
        if (selected.value.has(row.catalogKey)) table.value?.toggleRowSelection(row, true)
      }
    } finally {
      syncingSelection = false
    }
  }
  function selectionChanged(selection: CatalogEntry[]) {
    if (syncingSelection || loading.value || adding.value) return
    const next = new Map(selected.value)
    for (const row of rows.value) next.delete(row.catalogKey)
    for (const row of selection) if (selectable(row)) next.set(row.catalogKey, row)
    selected.value = next
  }
  function clearSelection() {
    selected.value = new Map()
    void syncSelection()
  }
  async function loadDrugs() {
    clearTimeout(timer)
    const id = ++requestId
    loading.value = true
    error.value = ''
    try {
      const group = catalogGroup.value
      let entries: CatalogEntry[], count: number
      if (group === 'service') {
        const response = await fetchClinicServiceItems(true)
        const filtered = response.list.filter(
          (item) => item.enabled && item.name.includes(keyword.value.trim())
        )
        count = filtered.length
        entries = filtered
          .slice((page.value - 1) * pageSize, page.value * pageSize)
          .map((service) => ({
            id: service.id,
            name: service.name,
            sell_price: service.price,
            unit: '次',
            service,
            catalogKey: `service:${service.id}`,
            catalogKind: 'service'
          }))
      } else {
        const response = await fetchGetDrugList({
          page: page.value,
          size: pageSize,
          status: 1,
          keyword: keyword.value.trim() || undefined,
          catalog_group: group,
          sort_by: 'stock',
          sort_order: 'desc'
        })
        count = response.total || 0
        entries = (response.list as DrugResult[]).map((row) => ({
          ...row,
          catalogKey: `drug:${row.id}`,
          catalogKind: (group === 'proprietary' ? 'western' : group) as PrescriptionKind
        }))
      }
      if (id !== requestId || !visible.value) return
      rows.value = entries
      total.value = count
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
  function changeCategory(key: string) {
    catalogGroup.value = key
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
      const freshServices = [...selected.value.values()].some((row) => row.service)
        ? (await fetchClinicServiceItems(true)).list
        : []
      const drugs = await Promise.all(
        [...selected.value.values()].map(async (row) => {
          if (row.service) {
            const service = freshServices.find((item) => item.id === row.id && item.enabled)
            if (!service) throw new Error(`${row.name}已停用，请重新选择`)
            return { ...row, name: service.name, sell_price: service.price, service }
          }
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
    if (!open) return
    keyword.value = ''
    catalogGroup.value = 'western'
    page.value = 1
    rows.value = []
    total.value = 0
    selected.value = new Map()
    void loadDrugs()
  })
  onBeforeUnmount(() => {
    clearTimeout(timer)
    requestId++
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
      grid-template-columns: 155px minmax(0, 1fr);
      flex: 1;
      min-height: 0;
    }
    .catalog-categories {
      min-width: 0;
      min-height: 0;
      border-right: 1px solid var(--el-border-color-lighter);
    }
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
        grid-template-columns: 100px minmax(0, 1fr);
      }
      .catalog-results .el-pagination {
        padding: 0 12px 12px;
      }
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
