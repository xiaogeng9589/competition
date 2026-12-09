<script setup lang="ts">
  import { computed, onBeforeUnmount, ref, useId, watch } from 'vue'
  import { useElementSize, useEventListener } from '@vueuse/core'
  import { ElMessage } from 'element-plus'
  import {
    fetchClinicServiceItems,
    type ClinicServiceItem,
    type ClinicServiceLine
  } from '@/api/clinic-service-items'
  import { fetchExecutionCatalog } from '@/api/execution'

  const props = withDefaults(
    defineProps<{
      readonly?: boolean
      standalone?: boolean
      showSave?: boolean
      compact?: boolean
    }>(),
    { readonly: false, standalone: false, showSave: true, compact: false }
  )
  const items = defineModel<ClinicServiceLine[]>({ required: true })
  const emit = defineEmits<{ save: []; clear: [] }>()
  const root = ref<HTMLElement>()
  const { width } = useElementSize(root)
  const resultId = useId()
  const keyword = ref('')
  const showResults = ref(false)
  const catalog = ref<ClinicServiceItem[]>([])
  const loaded = ref(false)
  const loading = ref(false)
  const failed = ref(false)
  const highlighted = ref(0)
  const dragging = ref<number>()
  let requestVersion = 0
  const maxItems = computed(() => (props.standalone ? 20 : 100))
  const total = computed(
    () =>
      items.value.reduce(
        (sum, item) => sum + Math.round(Number(item.price) * 100) * (item.quantity || 0),
        0
      ) / 100
  )
  const results = computed(() => {
    const addedIds = new Set(items.value.map((line) => line.id))
    return catalog.value
      .filter((item) => item.name.includes(keyword.value.trim()))
      .sort((a, b) => Number(addedIds.has(a.id)) - Number(addedIds.has(b.id)))
  })
  const frequencies = ['1日1次', '1日2次', '1日3次', '隔日1次', '每周1次', '按需']
  const locked = (item: ClinicServiceLine) => props.readonly || !!item.feeId
  async function loadCatalog() {
    if (loaded.value || loading.value || props.readonly) return
    const version = ++requestVersion
    loading.value = true
    failed.value = false
    try {
      const response = props.standalone
        ? await fetchExecutionCatalog()
        : await fetchClinicServiceItems(true)
      if (version !== requestVersion) return
      catalog.value = response.list
      loaded.value = true
    } catch {
      if (version === requestVersion) failed.value = true
    } finally {
      if (version === requestVersion) loading.value = false
    }
  }
  watch(showResults, (value) => {
    if (value) void loadCatalog()
  })
  watch(keyword, () => (highlighted.value = 0))
  watch(
    () => props.standalone,
    () => {
      requestVersion++
      loaded.value = false
      loading.value = false
      catalog.value = []
      showResults.value = false
    }
  )
  watch(
    () => props.readonly,
    (value) => {
      if (value) showResults.value = false
    }
  )
  onBeforeUnmount(() => requestVersion++)
  useEventListener(document, 'pointerdown', (event) => {
    const target = event.target
    if (
      target instanceof Element &&
      !root.value?.querySelector('.service-search')?.contains(target) &&
      !target.closest('.clinic-service-search-popper')
    )
      showResults.value = false
  })
  function add(item?: ClinicServiceItem) {
    if (!item || !showResults.value || props.readonly || loading.value) return
    if (items.value.length >= maxItems.value)
      return void ElMessage.warning(`最多添加 ${maxItems.value} 个项目`)
    if (items.value.some((line) => line.id === item.id))
      return void ElMessage.info('已添加该项目，请调整次数')
    items.value = [
      ...items.value,
      { ...item, quantity: 1, frequency: '1日1次', days: 1, remark: '' }
    ]
    keyword.value = ''
    showResults.value = false
  }
  function move(delta: number) {
    showResults.value = true
    highlighted.value = Math.max(0, Math.min(results.value.length - 1, highlighted.value + delta))
  }
  function updateCourse(item: ClinicServiceLine) {
    if (locked(item) || !item.days) return
    const frequency = item.frequency || '1日1次'
    const daily = { '1日1次': 1, '1日2次': 2, '1日3次': 3 }[frequency]
    const quantity = daily
      ? item.days * daily
      : frequency === '隔日1次'
        ? Math.ceil(item.days / 2)
        : frequency === '每周1次'
          ? Math.ceil(item.days / 7)
          : undefined
    if (!quantity) return
    if (quantity > 99)
      return void ElMessage.warning('疗程对应次数超过99次，请调整疗程或手动填写次数')
    item.quantity = quantity
  }
  function startDrag(index: number, event: DragEvent) {
    if (props.readonly) return event.preventDefault()
    dragging.value = index
    event.dataTransfer?.setData('text/plain', String(index))
    if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move'
  }
  function drop(index: number) {
    const from = dragging.value
    dragging.value = undefined
    if (props.readonly || from === undefined || from === index) return
    const next = [...items.value]
    next.splice(index, 0, ...next.splice(from, 1))
    items.value = next
  }
</script>

<template>
  <section
    ref="root"
    class="clinic-service-editor art-card-xs"
    :class="{ 'is-compact': compact }"
    aria-label="诊疗项目"
  >
    <header class="service-header">
      <div class="service-title">
        <ArtSvgIcon icon="ri:hand-heart-fill" class="service-icon" />
        <strong>诊疗项目</strong>
      </div>
      <div v-if="!readonly" class="service-header-actions">
        <ElButton
          v-if="showSave"
          text
          size="small"
          class="service-icon-button"
          title="暂存病历与处方"
          aria-label="暂存病历与处方"
          @click="emit('save')"
          ><ArtSvgIcon icon="ri:save-line"
        /></ElButton>
        <ElButton
          text
          size="small"
          class="service-icon-button"
          title="清除诊疗项目"
          aria-label="清除诊疗项目"
          @click="emit('clear')"
          ><ArtSvgIcon icon="ri:delete-bin-line"
        /></ElButton>
      </div>
    </header>
    <ElScrollbar class="service-scroll">
      <div v-if="items.length" class="service-rows" role="table" aria-label="诊疗项目明细">
        <div
          v-for="(item, index) in items"
          :key="item.id"
          class="service-row"
          :class="{ 'is-dragging': dragging === index }"
          role="row"
          @dragover.prevent
          @drop.prevent="drop(index)"
        >
          <div class="service-cell service-grip" role="cell">
            <button
              v-if="!readonly"
              type="button"
              draggable="true"
              :aria-label="`拖动排序${item.name}`"
              title="拖动排序"
              @dragstart="startDrag(index, $event)"
              @dragend="dragging = undefined"
              ><ArtSvgIcon icon="ri:draggable"
            /></button>
          </div>
          <div class="service-cell service-name" role="cell" :title="item.name">
            <strong>{{ item.name }}</strong
            ><small v-if="item.feeId">已录入费用</small>
          </div>
          <div class="service-cell service-frequency" role="cell">
            <ElSelect
              :model-value="item.frequency || '1日1次'"
              size="small"
              :disabled="locked(item)"
              :aria-label="`${item.name}频次`"
              @update:model-value="
                (value) => {
                  item.frequency = value
                  updateCourse(item)
                }
              "
              ><ElOption
                v-for="frequency in frequencies"
                :key="frequency"
                :label="frequency"
                :value="frequency"
            /></ElSelect>
          </div>
          <div
            class="service-cell service-course"
            role="cell"
            title="设置疗程后计算次数，次数也可手动调整"
          >
            <span>共</span
            ><ElInputNumber
              v-model="item.days"
              :min="1"
              :max="99"
              :precision="0"
              :controls="false"
              placeholder="天数"
              size="small"
              :disabled="locked(item)"
              :aria-label="`${item.name}疗程天数`"
              @change="updateCourse(item)"
            /><span>天</span>
          </div>
          <div class="service-cell service-quantity" role="cell">
            <ElInputNumber
              v-model="item.quantity"
              :min="1"
              :max="99"
              :precision="0"
              :value-on-clear="1"
              :controls="false"
              size="small"
              :disabled="locked(item)"
              :aria-label="`${item.name}次数`"
            /><span>次</span>
          </div>
          <div
            class="service-cell service-price"
            role="cell"
            :title="`单价 ¥${Number(item.price).toFixed(2)} / 次`"
            ><small>¥</small
            >{{ ((Number(item.price) || 0) * (item.quantity || 0)).toFixed(2) }}</div
          >
          <div class="service-cell service-note" role="cell"
            ><ElInput
              v-model="item.remark"
              size="small"
              maxlength="500"
              placeholder="备注"
              :disabled="locked(item)"
              :aria-label="`${item.name}备注`"
          /></div>
          <div class="service-cell service-action" role="cell"
            ><ElButton
              v-if="!locked(item)"
              text
              class="service-icon-button service-remove"
              :title="`移除${item.name}`"
              :aria-label="`移除${item.name}`"
              @click="items = items.filter((line) => line.id !== item.id)"
              ><ArtSvgIcon icon="ri:close-line" /></ElButton
          ></div>
        </div>
      </div>
    </ElScrollbar>
    <footer class="service-footer">
      <ElPopover
        v-if="!readonly"
        :visible="showResults"
        placement="bottom-start"
        :width="Math.max(280, Math.min(width, 700))"
        :show-arrow="false"
        trigger="click"
        popper-class="clinic-service-search-popper"
      >
        <template #reference
          ><ElInput
            v-model="keyword"
            class="service-search"
            :disabled="items.length >= maxItems"
            :placeholder="
              items.length >= maxItems
                ? `最多添加${maxItems}个项目`
                : '输入诊疗项目名称搜索，回车添加'
            "
            aria-label="搜索诊疗项目"
            :aria-controls="resultId"
            @focus="showResults = true"
            @click="showResults = true"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter.prevent="add(results[highlighted])"
            @keydown.esc="showResults = false"
            ><template #prefix><ArtSvgIcon icon="ri:search-line" /></template></ElInput
        ></template>
        <div v-if="loading" class="service-search-message">正在加载项目…</div>
        <div v-else-if="failed" class="service-search-message"
          >项目加载失败 <ElButton link type="primary" @click="loadCatalog">重试</ElButton></div
        >
        <ElScrollbar v-else max-height="260px"
          ><div :id="resultId" role="listbox" aria-label="可选诊疗项目"
            ><button
              v-for="(item, index) in results"
              :key="item.id"
              type="button"
              class="service-result"
              :class="{ 'is-highlighted': highlighted === index }"
              role="option"
              :aria-selected="highlighted === index"
              @mousedown.prevent
              @mouseenter="highlighted = index"
              @click="add(item)"
              ><span
                >{{ item.name }}<small>{{ item.category }}</small></span
              ><span>{{
                items.some((line) => line.id === item.id)
                  ? '已添加'
                  : `¥${Number(item.price).toFixed(2)}`
              }}</span></button
            ><div v-if="!results.length" class="service-search-message">{{
              keyword.trim() ? '未找到匹配项目' : '暂无可用诊疗项目'
            }}</div></div
          ></ElScrollbar
        >
      </ElPopover>
      <span class="service-total" aria-live="polite" aria-label="诊疗项目合计"
        >¥{{ total.toFixed(2) }}</span
      >
    </footer>
  </section>
</template>

<style scoped lang="scss">
  .clinic-service-editor {
    min-width: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  .service-header {
    box-sizing: border-box;
    display: flex;
    gap: 8px;
    align-items: center;
    min-height: 44px;
    padding: 6px 12px;
    font-size: 14px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .service-title {
    display: inline-flex;
    flex-shrink: 0;
    gap: 6px;
    align-items: center;
    color: var(--el-text-color-primary);

    strong {
      font-size: 14px;
      font-weight: 600;
      line-height: 1.4;
      white-space: nowrap;
    }
  }

  .service-icon {
    font-size: 15px;
    color: var(--el-color-warning);
  }

  .service-header-actions {
    display: flex;
    gap: 4px;
    margin-left: auto;
  }

  :deep(.el-button.service-icon-button) {
    width: 28px;
    height: 28px;
    min-width: 28px;
    padding: 0;
    margin-left: 0;
    color: var(--el-text-color-secondary);
    border-color: transparent;
    border-radius: 50%;
    transition:
      color 0.18s ease,
      background-color 0.18s ease;

    &:not(.is-disabled):hover,
    &:not(.is-disabled):focus-visible {
      color: var(--el-color-primary);
      background-color: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      border-color: transparent;
    }
  }

  .service-row {
    display: grid;
    grid-template-columns: 28px minmax(170px, 1fr) 84px 82px 68px 80px minmax(100px, 0.6fr) 28px;
    min-width: 740px;
    min-height: 39px;
    font-size: 13px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .service-row.is-dragging {
    opacity: 0.5;
  }

  .service-cell {
    display: flex;
    gap: 4px;
    align-items: center;
    min-width: 0;
  }

  .service-cell + .service-cell {
    border-left: 1px solid var(--el-border-color-lighter);
  }

  .service-name {
    padding: 0 12px;
  }

  .service-name strong {
    overflow: hidden;
    font-weight: 400;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .service-name small {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--el-color-warning);
  }

  .service-grip {
    justify-content: center;
  }

  .service-grip button {
    display: flex;
    padding: 6px 0;
    color: var(--el-text-color-placeholder);
    cursor: grab;
    background: transparent;
    border: 0;
  }

  .service-grip button:focus-visible {
    color: var(--el-color-primary);
    outline: 1px solid var(--el-color-primary);
  }

  .service-course {
    gap: 0;
    padding: 0 6px;
    color: var(--el-text-color-secondary);
  }

  .service-quantity {
    padding-right: 6px;
  }

  .service-course .el-input-number,
  .service-quantity .el-input-number {
    flex: 1;
    width: 0;
  }

  .service-cell > .el-input,
  .service-cell > .el-select,
  .service-cell > .el-input-number {
    align-self: stretch;
    height: auto;
  }

  .service-price {
    padding: 0 8px;
    font-variant-numeric: tabular-nums;
  }

  .service-price small {
    color: var(--el-text-color-secondary);
  }

  .service-note {
    border-right: 0;
  }

  .service-action {
    justify-content: center;
    border-left: 0 !important;
  }

  .service-remove:hover,
  .service-remove:focus-visible {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }

  .service-footer {
    display: flex;
    align-items: center;
    min-height: 36px;
  }

  .service-search {
    flex: 1;
    align-self: stretch;
    width: 0;
    height: auto;
  }

  .service-total {
    flex-shrink: 0;
    padding: 0 12px;
    margin-left: auto;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
  }

  .clinic-service-editor :deep(.el-input__wrapper),
  .clinic-service-editor :deep(.el-select__wrapper) {
    box-sizing: border-box;
    height: 100%;
    min-height: 0 !important;
    background: transparent;
    border: 0 !important;
    border-radius: 0;
    outline: none !important;
    box-shadow: none !important;
  }

  .clinic-service-editor :deep(.el-input-number .el-input) {
    height: 100%;
  }

  .clinic-service-editor :deep(.el-input__wrapper:hover),
  .clinic-service-editor :deep(.el-input__wrapper.is-focus),
  .clinic-service-editor :deep(.el-select__wrapper:hover),
  .clinic-service-editor :deep(.el-select__wrapper.is-focused) {
    background: var(--el-color-primary-light-9);
  }

  .service-course :deep(.el-input__wrapper),
  .service-quantity :deep(.el-input__wrapper) {
    padding: 0 2px;
  }

  .service-cell :deep(.el-select__wrapper) {
    padding: 0 8px;
  }

  .clinic-service-editor.is-compact {
    .service-header {
      min-height: 38px;
      padding: 5px 12px;
    }

    .service-row {
      grid-template-columns: 26px 96px 88px 66px minmax(0, 1fr) 28px;
      grid-template-rows: auto auto;
      min-width: 0;
    }

    .service-grip {
      grid-row: 1 / span 2;
      grid-column: 1;
    }

    .service-name {
      grid-row: 1;
      grid-column: 2 / span 3;
      min-height: 34px;
      padding: 0 10px;
      border-bottom: 1px dashed var(--el-border-color-lighter);
    }

    .service-price {
      grid-row: 1;
      grid-column: 5;
      justify-content: flex-end;
      min-height: 34px;
      padding: 0 10px;
      font-weight: 500;
      border-bottom: 1px dashed var(--el-border-color-lighter);
      border-left: 0;
    }

    .service-action {
      grid-row: 1 / span 2;
      grid-column: 6;
      border-left: 1px solid var(--el-border-color-lighter) !important;
    }

    .service-frequency {
      grid-row: 2;
      grid-column: 2;
      min-height: 34px;
      border-left: 1px solid var(--el-border-color-lighter);
    }

    .service-course {
      grid-row: 2;
      grid-column: 3;
      min-height: 34px;
    }

    .service-quantity {
      grid-row: 2;
      grid-column: 4;
      min-height: 34px;
    }

    .service-note {
      grid-row: 2;
      grid-column: 5;
      min-height: 34px;
    }
  }
</style>

<style lang="scss">
  .el-popover.clinic-service-search-popper {
    max-width: calc(100vw - 32px);
    padding: 4px;
    border-color: var(--art-card-border);
  }

  .clinic-service-search-popper .service-result {
    display: flex;
    gap: 16px;
    justify-content: space-between;
    width: 100%;
    padding: 9px 10px;
    font-size: 13px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
  }

  .clinic-service-search-popper .service-result.is-highlighted {
    background: var(--el-color-primary-light-9);
  }

  .clinic-service-search-popper .service-result small {
    margin-left: 8px;
    color: var(--el-text-color-secondary);
  }

  .clinic-service-search-popper .service-result > span:last-child {
    flex-shrink: 0;
  }

  .clinic-service-search-popper .service-search-message {
    padding: 18px;
    color: var(--el-text-color-secondary);
    text-align: center;
  }
</style>
