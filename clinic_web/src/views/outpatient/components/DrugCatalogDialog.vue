<template>
  <ElDialog
    v-model="visible"
    width="min(980px, 94vw)"
    align-center
    append-to-body
    destroy-on-close
    class="drug-catalog-dialog"
    :close-on-click-modal="false"
    :close-on-press-escape="!adding"
    :show-close="!adding"
  >
    <template #header>
      <div class="catalog-header">
        <div class="catalog-header-title">
          <span class="catalog-header-icon">
            <ArtSvgIcon icon="ri:file-list-3-line" />
          </span>
          <span class="el-dialog__title">药品目录</span>
          <span class="catalog-header-sub">{{ activeGroupMeta.name }}</span>
        </div>
      </div>
    </template>

    <div class="catalog-body">
      <aside class="catalog-categories" aria-label="目录分类">
        <ElScrollbar height="100%">
          <div class="catalog-category-list">
            <button
              v-for="group in catalogGroups"
              :key="group.key"
              type="button"
              class="catalog-category-item"
              :class="{ active: catalogGroup === group.key }"
              :aria-pressed="catalogGroup === group.key"
              :disabled="adding"
              @click="changeCategory(group.key)"
            >
              <ArtSvgIcon :icon="group.icon" :class="['category-icon', `is-${group.key}`]" />
              <span class="category-name">{{ group.name }}</span>
              <span v-if="selectedCountByGroup(group.key)" class="category-badge">
                {{ selectedCountByGroup(group.key) }}
              </span>
            </button>
          </div>
        </ElScrollbar>
      </aside>

      <main class="catalog-main">
        <div class="catalog-toolbar">
          <ElInput
            v-model="keyword"
            class="catalog-search-input"
            :placeholder="
              catalogGroup === 'service' ? '输入诊疗项目名称搜索' : '输入药品名称、编码或医保码搜索'
            "
            aria-label="药品目录搜索"
            clearable
            maxlength="100"
            :disabled="adding"
            @input="scheduleSearch"
            @clear="searchNow"
            @keydown.enter.prevent="searchNow"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
          <span class="catalog-toolbar-hint">点击行即可勾选，支持跨分类多选</span>
        </div>

        <div v-loading="loading" class="catalog-results">
          <div v-if="error" class="catalog-error">
            <span>{{ error }}</span>
            <ElButton type="primary" plain size="small" @click="loadDrugs">重试</ElButton>
          </div>
          <ElTable
            v-else
            ref="table"
            :data="rows"
            row-key="catalogKey"
            height="100%"
            :row-class-name="tableRowClass"
            @selection-change="selectionChanged"
            @row-click="handleRowClick"
          >
            <ElTableColumn type="selection" width="44" align="center" :selectable="selectable" />
            <ElTableColumn label="名称" min-width="240" show-overflow-tooltip>
              <template #default="{ row }">
                <div class="catalog-name-cell">
                  <span class="catalog-drug-name">{{ row.name }}</span>
                  <span v-if="row.spec" class="catalog-spec">{{ row.spec }}</span>
                  <ElTag v-if="alreadyAdded(row)" size="small" type="info" effect="plain">
                    已添加
                  </ElTag>
                </div>
              </template>
            </ElTableColumn>
            <ElTableColumn
              v-if="catalogGroup !== 'service'"
              label="医保码"
              min-width="110"
              show-overflow-tooltip
            >
              <template #default="{ row }">
                <span class="catalog-muted">
                  {{ row.medicare_code || row.medicine?.medical_insurance_code || '—' }}
                </span>
              </template>
            </ElTableColumn>
            <ElTableColumn
              v-if="catalogGroup !== 'service'"
              prop="manufacturer"
              label="厂家"
              min-width="160"
              show-overflow-tooltip
            >
              <template #default="{ row }">
                <span class="catalog-muted">{{ row.manufacturer || '—' }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn v-if="catalogGroup !== 'service'" label="库存" width="96" align="right">
              <template #default="{ row }">
                <span class="catalog-num" :class="{ 'no-stock': Number(row.stock || 0) <= 0 }">
                  {{ Number(row.stock || 0) }}{{ row.unit }}
                </span>
              </template>
            </ElTableColumn>
            <ElTableColumn v-if="catalogGroup === 'service'" label="项目类别" min-width="150">
              <template #default="{ row }">
                <span class="catalog-muted">{{ row.service?.category || '—' }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="价格" width="96" align="right">
              <template #default="{ row }">
                <span class="catalog-price">¥{{ Number(row.sell_price || 0).toFixed(2) }}</span>
              </template>
            </ElTableColumn>
            <template #empty>
              <div class="catalog-empty">
                {{ loading ? '正在加载药品…' : '暂无符合条件的项目' }}
              </div>
            </template>
          </ElTable>
        </div>

        <div class="catalog-pagination">
          <ElPagination
            :current-page="page"
            :page-size="pageSize"
            :total="total"
            :disabled="loading || adding"
            layout="total, prev, pager, next"
            small
            @current-change="changePage"
          />
        </div>
      </main>
    </div>

    <template #footer>
      <div class="catalog-footer">
        <div class="catalog-selected">
          <span class="selected-count">
            已选 <strong>{{ selected.size }}</strong> 项
          </span>
          <div v-if="selectedList.length" class="selected-chips">
            <ElTag
              v-for="entry in selectedList.slice(0, 3)"
              :key="entry.catalogKey"
              size="small"
              type="primary"
              effect="light"
              :closable="!adding"
              @close="removeSelected(entry.catalogKey)"
            >
              {{ entry.name }}
            </ElTag>
            <span v-if="selectedList.length > 3" class="selected-more">
              +{{ selectedList.length - 3 }}
            </span>
          </div>
          <ElButton
            v-if="selected.size"
            link
            type="primary"
            :disabled="adding"
            @click="clearSelection"
          >
            清空
          </ElButton>
        </div>
        <div class="catalog-footer-actions">
          <ElButton :disabled="adding" @click="visible = false">取消</ElButton>
          <ElButton
            type="primary"
            :disabled="!selected.size || loading"
            :loading="adding"
            @click="confirmSelection"
          >
            {{ selected.size ? `添加至处方 (${selected.size})` : '添加至处方' }}
          </ElButton>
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
  const props = withDefaults(
    defineProps<{
      existingDrugIds: number[]
      existingServiceIds: number[]
      initialGroup?: string
    }>(),
    { initialGroup: 'western' }
  )
  const emit = defineEmits<{ add: [drugs: CatalogEntry[]] }>()
  const existingIds = computed(() => new Set(props.existingDrugIds))
  const keyword = ref('')
  const catalogGroups = [
    { key: 'western', name: '成药', icon: 'ri:capsule-fill' },
    { key: 'proprietary', name: '中成药', icon: 'ri:medicine-bottle-fill' },
    { key: 'herbal', name: '中药材', icon: 'ri:leaf-fill' },
    { key: 'infusion', name: '输注', icon: 'ri:syringe-fill' },
    { key: 'external', name: '外治', icon: 'ri:heart-pulse-fill' },
    { key: 'service', name: '项目', icon: 'ri:hand-heart-fill' }
  ]
  const catalogGroup = ref('western')
  const activeGroupMeta = computed(
    () => catalogGroups.find((item) => item.key === catalogGroup.value) || catalogGroups[0]
  )
  const rows = ref<CatalogEntry[]>([])
  const selected = ref(new Map<string, CatalogEntry>())
  const selectedGroups = ref(new Map<string, string>())
  const selectedList = computed(() => [...selected.value.values()])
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

  function selectedCountByGroup(groupKey: string) {
    let count = 0
    for (const key of selected.value.keys()) {
      if (selectedGroups.value.get(key) === groupKey) count++
    }
    return count
  }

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

  function tableRowClass({ row }: { row: CatalogEntry }) {
    const classes: string[] = []
    if (selectable(row)) classes.push('is-clickable-row')
    else classes.push('is-disabled-row')
    if (selected.value.has(row.catalogKey)) classes.push('is-selected-row')
    return classes.join(' ')
  }

  function handleRowClick(row: CatalogEntry) {
    if (!selectable(row) || loading.value) return
    table.value?.toggleRowSelection(row, !selected.value.has(row.catalogKey))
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
    const nextGroups = new Map(selectedGroups.value)
    for (const row of rows.value) {
      next.delete(row.catalogKey)
      nextGroups.delete(row.catalogKey)
    }
    for (const row of selection) {
      if (selectable(row)) {
        next.set(row.catalogKey, row)
        nextGroups.set(row.catalogKey, catalogGroup.value)
      }
    }
    selected.value = next
    selectedGroups.value = nextGroups
  }

  function removeSelected(catalogKey: string) {
    const next = new Map(selected.value)
    const nextGroups = new Map(selectedGroups.value)
    next.delete(catalogKey)
    nextGroups.delete(catalogKey)
    selected.value = next
    selectedGroups.value = nextGroups
    void syncSelection()
  }

  function clearSelection() {
    selected.value = new Map()
    selectedGroups.value = new Map()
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
        const existingServiceSet = new Set(props.existingServiceIds)
        const filtered = response.list
          .filter((item) => item.enabled && item.name.includes(keyword.value.trim()))
          .sort(
            (a, b) => Number(existingServiceSet.has(a.id)) - Number(existingServiceSet.has(b.id))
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
        const deprioritizeIds = [...existingIds.value]
        const response = await fetchGetDrugList({
          page: page.value,
          size: pageSize,
          status: 1,
          keyword: keyword.value.trim() || undefined,
          catalog_group: group,
          sort_by: 'stock',
          sort_order: 'desc',
          deprioritize_ids: deprioritizeIds.length ? deprioritizeIds.join(',') : undefined
        })
        count = response.total || 0
        entries = (response.list as DrugResult[])
          .map((row) => ({
            ...row,
            catalogKey: `drug:${row.id}`,
            catalogKind: (group === 'proprietary' ? 'western' : group) as PrescriptionKind
          }))
          .sort((a, b) => Number(alreadyAdded(a)) - Number(alreadyAdded(b)))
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
    if (catalogGroup.value === key) return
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
    catalogGroup.value = catalogGroups.some((item) => item.key === props.initialGroup)
      ? props.initialGroup
      : 'western'
    page.value = 1
    rows.value = []
    total.value = 0
    selected.value = new Map()
    selectedGroups.value = new Map()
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
    height: min(680px, 84dvh);
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--art-card-border);

    .el-dialog__header {
      position: relative;
      padding: 14px 48px 14px 20px;
      margin: 0;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }

    .el-dialog__headerbtn {
      top: 50%;
      right: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      transform: translateY(-50%);

      .el-dialog__close {
        top: 0;
        right: 0;
      }
    }

    .catalog-header {
      display: flex;
      align-items: center;
    }

    .catalog-header-title {
      display: inline-flex;
      gap: 8px;
      align-items: center;
    }

    .catalog-header-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      font-size: 15px;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      border-radius: calc(var(--custom-radius) / 2);
    }

    .el-dialog__title {
      font-size: 15px;
      font-weight: 600;
      line-height: 1.4;
    }

    .catalog-header-sub {
      padding: 2px 8px;
      font-size: 12px;
      font-weight: 500;
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color-light);
      border-radius: 999px;
    }

    .el-dialog__body {
      display: flex;
      flex: 1;
      flex-direction: column;
      min-height: 0;
      padding: 0 !important;
    }

    .el-dialog__footer {
      padding: 12px 20px;
      border-top: 1px solid var(--el-border-color-lighter);
    }

    .catalog-body {
      display: grid;
      flex: 1;
      grid-template-columns: 156px minmax(0, 1fr);
      min-height: 0;
    }

    .catalog-categories {
      min-width: 0;
      min-height: 0;
      background: color-mix(in srgb, var(--el-fill-color-light) 55%, transparent);
      border-right: 1px solid var(--el-border-color-lighter);
    }

    .catalog-category-list {
      display: flex;
      flex-direction: column;
      gap: 4px;
      padding: 12px 10px;
    }

    .catalog-category-item {
      display: flex;
      gap: 8px;
      align-items: center;
      width: 100%;
      height: 38px;
      padding: 0 12px;
      font-size: 13px;
      font-weight: 500;
      color: var(--el-text-color-regular);
      text-align: left;
      cursor: pointer;
      background: transparent;
      border: 0;
      border-radius: calc(var(--custom-radius) / 2 + 2px);
      outline: none;
      transition:
        background 0.16s ease,
        color 0.16s ease,
        box-shadow 0.16s ease;

      &:hover:not(:disabled) {
        color: var(--el-text-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
      }

      &:focus-visible {
        box-shadow: inset 0 0 0 1.5px var(--el-color-primary);
      }

      &.active {
        font-weight: 600;
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
      }

      &:disabled {
        cursor: default;
        opacity: 0.6;
      }
    }

    .category-icon {
      flex-shrink: 0;
      font-size: 15px;

      &.is-western {
        color: var(--el-color-primary);
      }

      &.is-proprietary {
        color: #6366f1;
      }

      &.is-herbal {
        color: var(--el-color-success);
      }

      &.is-infusion {
        color: var(--el-color-primary-light-3);
      }

      &.is-external {
        color: var(--el-color-danger);
      }

      &.is-service {
        color: var(--el-color-warning);
      }
    }

    .category-name {
      flex: 1;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .category-badge {
      display: inline-flex;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      min-width: 18px;
      height: 18px;
      padding: 0 5px;
      font-size: 11px;
      font-weight: 600;
      line-height: 1;
      color: #fff;
      background: var(--el-color-primary);
      border-radius: 999px;
    }

    .catalog-main {
      display: flex;
      flex-direction: column;
      gap: 12px;
      min-width: 0;
      min-height: 0;
      padding: 14px 16px 12px;
    }

    .catalog-toolbar {
      display: flex;
      flex-shrink: 0;
      gap: 12px;
      align-items: center;
      justify-content: space-between;
    }

    .catalog-search-input {
      width: min(360px, 100%);
    }

    .catalog-toolbar-hint {
      flex-shrink: 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }

    .catalog-results {
      display: flex;
      flex: 1;
      flex-direction: column;
      min-width: 0;
      min-height: 0;
    }

    .catalog-results .el-table {
      --el-table-header-bg-color: var(--el-fill-color-light);
      --el-table-row-hover-bg-color: color-mix(in srgb, var(--el-color-primary) 7%, transparent);

      flex: 1;
      width: 100%;
      min-height: 0;
      font-size: 13px;

      th.el-table__cell {
        font-weight: 600;
        color: var(--el-text-color-secondary);
      }

      .el-table__row.is-clickable-row {
        cursor: pointer;
      }

      .el-table__row.is-disabled-row {
        opacity: 0.65;
      }

      .el-table__row.is-selected-row > td.el-table__cell {
        background-color: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
      }
    }

    .catalog-name-cell {
      display: inline-flex;
      gap: 6px;
      align-items: center;
      max-width: 100%;
    }

    .catalog-drug-name {
      overflow: hidden;
      font-weight: 500;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .catalog-spec {
      flex-shrink: 0;
      padding: 1px 6px;
      font-size: 11px;
      line-height: 1.4;
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color-light);
      border-radius: 4px;
    }

    .catalog-muted {
      color: var(--el-text-color-secondary);
    }

    .catalog-num {
      font-variant-numeric: tabular-nums;
      color: var(--el-text-color-regular);
    }

    .catalog-price {
      font-weight: 600;
      font-variant-numeric: tabular-nums;
      color: var(--el-text-color-primary);
    }

    .no-stock {
      font-weight: 500;
      color: var(--el-color-warning);
    }

    .catalog-empty {
      padding: 28px 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }

    .catalog-pagination {
      display: flex;
      flex-shrink: 0;
      justify-content: flex-end;
    }

    .catalog-error {
      display: flex;
      flex: 1;
      gap: 12px;
      align-items: center;
      justify-content: center;
      color: var(--el-text-color-secondary);
      border: 1px solid var(--el-border-color-lighter);
      border-radius: calc(var(--custom-radius) / 2 + 2px);
    }

    .catalog-footer {
      display: flex;
      gap: 12px;
      align-items: center;
      justify-content: space-between;
    }

    .catalog-selected {
      display: flex;
      flex: 1;
      gap: 8px;
      align-items: center;
      min-width: 0;
      font-size: 13px;
      color: var(--el-text-color-regular);
    }

    .selected-count {
      flex-shrink: 0;

      strong {
        color: var(--el-color-primary);
      }
    }

    .selected-chips {
      display: flex;
      flex-wrap: nowrap;
      gap: 6px;
      align-items: center;
      min-width: 0;
      overflow: hidden;
    }

    .selected-more {
      flex-shrink: 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }

    .catalog-footer-actions {
      display: flex;
      flex-shrink: 0;
      gap: 8px;
      align-items: center;
    }

    @media (width <= 720px) {
      .catalog-body {
        grid-template-columns: 112px minmax(0, 1fr);
      }

      .catalog-toolbar-hint,
      .selected-chips {
        display: none;
      }

      .catalog-main {
        padding: 10px 12px;
      }

      .catalog-category-item {
        padding: 0 8px;
      }

      .el-dialog__footer {
        padding: 10px 12px;
      }

      .catalog-pagination .el-pagination__total {
        display: none;
      }
    }
  }
</style>
