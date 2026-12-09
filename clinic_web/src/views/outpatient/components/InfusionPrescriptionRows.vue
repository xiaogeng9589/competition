<template>
  <div class="infusion-editor">
    <ElScrollbar class="infusion-scroll">
      <div class="infusion-table" aria-label="输注处方分组">
        <section
          v-for="(group, index) in groups"
          :key="group.number"
          class="infusion-group"
          :class="{ 'is-dragging': dragged === group.number }"
          @dragover.prevent
          @drop.prevent="moveGroup(group.number)"
        >
          <div class="group-regimen">
            <div
              class="infusion-group-head"
              :class="{
                'is-group-last': !group.lines.length,
                'is-group-continued': group.lines.length > 0,
                'is-draggable': !readonly
              }"
              :draggable="!readonly"
              :title="readonly ? `第${index + 1}组` : `第${index + 1}组（拖动调整组顺序）`"
              @dragstart="startGroupDrag(group.number, $event)"
              @dragend="dragged = undefined"
            >
              <span v-if="!group.lines.length" class="group-head-badge">{{ index + 1 }}</span>
              <ArtSvgIcon v-else-if="!readonly" icon="ri:draggable" class="group-drag-icon" />
              <span v-else class="group-head-dot" aria-hidden="true" />
            </div>
            <div class="group-regimen-fields">
              <ElSelect
                :model-value="group.first.usage || ''"
                :disabled="readonly"
                :aria-label="`第${index + 1}组用法`"
                filterable
                allow-create
                @update:model-value="setGroup(group.number, 'usage', $event)"
              >
                <ElOption
                  v-for="value in withCurrent(usages, group.first.usage)"
                  :key="value"
                  :label="value"
                  :value="value"
                />
              </ElSelect>
              <ElSelect
                class="drop-rate"
                placeholder="滴速待核实"
                :model-value="group.first.dropRate || ''"
                :disabled="readonly"
                :aria-label="`第${index + 1}组滴速`"
                filterable
                allow-create
                @update:model-value="setGroup(group.number, 'dropRate', $event)"
              >
                <ElOption
                  v-for="value in withCurrent(rates, group.first.dropRate)"
                  :key="value"
                  :label="value"
                  :value="value"
                />
              </ElSelect>
              <ElSelect
                :model-value="group.first.frequency || ''"
                :disabled="readonly"
                :aria-label="`第${index + 1}组频次`"
                filterable
                allow-create
                @update:model-value="setGroup(group.number, 'frequency', $event)"
              >
                <ElOption
                  v-for="value in withCurrent(frequencies, group.first.frequency)"
                  :key="value"
                  :label="value"
                  :value="value"
                />
              </ElSelect>
              <label class="course"
                >共<ElInputNumber
                  :model-value="group.first.days || 1"
                  :min="1"
                  :max="365"
                  :precision="0"
                  :controls="false"
                  :disabled="readonly"
                  :aria-label="`第${index + 1}组天数`"
                  @update:model-value="setGroup(group.number, 'days', $event || 1)"
                />天</label
              >
            </div>
          </div>
          <div
            v-for="(item, lineIndex) in group.lines"
            :key="items.indexOf(item)"
            class="infusion-row"
            :class="{ readonly }"
          >
            <div
              class="infusion-group-cell"
              :class="{ 'is-group-continued': lineIndex < group.lines.length - 1 }"
            >
              <PrescriptionGroupControl
                :item-name="item.name"
                :current-group="group.number"
                :current-label="index + 1"
                :group-numbers="groupNumbers"
                :next-group="nextGroup"
                :can-create-new-group="group.lines.length > 1 || groups.length > 1"
                :is-group-last="lineIndex === group.lines.length - 1"
                :is-group-continued="lineIndex < group.lines.length - 1"
                :readonly="readonly"
                @select="moveLine(item, $event)"
              />
            </div>
            <div class="drug-name" :title="`${item.name} ${item.spec}`"
              ><span>{{ item.name }}</span
              ><small>{{ item.spec }}</small
              ><ElTag v-if="item.stockIssue" size="small" type="danger">{{
                item.stockIssue
              }}</ElTag>
              <ElTag v-else-if="!item.drugId || item.stock === 0" size="small" type="warning">{{
                item.drugId ? '无库存' : '未录入药品库'
              }}</ElTag></div
            >
            <ElSelect
              v-model="item.skinTest"
              :disabled="readonly"
              :aria-label="`${item.name}皮试`"
              placeholder="皮试"
              clearable
              ><ElOption
                v-for="option in skinTests"
                :key="option.value"
                :label="option.label"
                :value="option.value"
            /></ElSelect>
            <ElInputNumber
              :model-value="doseValue(item)"
              :controls="false"
              :min="0"
              :max="99999"
              :disabled="readonly"
              :aria-label="`${item.name}单次剂量`"
              placeholder="剂量"
              @update:model-value="item.dosage = $event == null ? '' : String($event)"
            />
            <ElSelect
              v-model="item.dosageUnit"
              :disabled="readonly"
              :aria-label="`${item.name}剂量单位`"
              filterable
              allow-create
              placeholder="单位"
              ><ElOption
                v-for="value in withCurrent(units, item.dosageUnit)"
                :key="value"
                :label="value"
                :value="value"
            /></ElSelect>
            <ElInputNumber
              v-model="item.quantity"
              :controls="false"
              :min="0.1"
              :max="9999"
              :disabled="readonly"
              :aria-label="`${item.name}数量`"
            />
            <div class="quantity-unit">
              <ElDropdown
                v-if="canSwitchUnit(item) && !readonly"
                trigger="click"
                placement="bottom-end"
                popper-class="rx-unit-dropdown"
                @command="setSplitMode(item, $event === 'split')"
              >
                <button
                  type="button"
                  class="unit-switch-btn"
                  :class="{ 'is-split': item.isSplitSale }"
                  :aria-label="`${item.name}单位，当前${item.isSplitSale ? item.minPackUnit : item.unit}`"
                  title="点击切换整装 / 拆零单位"
                >
                  <span>{{ item.isSplitSale ? item.minPackUnit : item.unit }}</span>
                  <ArtSvgIcon icon="ri:arrow-down-s-line" class="unit-switch-arrow" />
                </button>
                <template #dropdown>
                  <ElDropdownMenu>
                    <ElDropdownItem command="whole" :disabled="!item.isSplitSale">
                      <span class="rx-unit-option">
                        <span class="rx-unit-label">{{ item.originalUnit || item.unit }}</span>
                        <span class="rx-unit-badge">整装</span>
                        <span class="rx-unit-price">¥{{ Number(item.price || 0).toFixed(2) }}</span>
                      </span>
                    </ElDropdownItem>
                    <ElDropdownItem command="split" :disabled="Boolean(item.isSplitSale)">
                      <span class="rx-unit-option">
                        <span class="rx-unit-label">{{ item.minPackUnit }}</span>
                        <span class="rx-unit-badge is-split">拆零</span>
                        <span class="rx-unit-price"
                          >¥{{ Number(item.splitPrice || 0).toFixed(2) }}</span
                        >
                      </span>
                    </ElDropdownItem>
                  </ElDropdownMenu>
                </template>
              </ElDropdown>
              <span v-else>{{ item.isSplitSale ? item.minPackUnit : item.unit }}</span>
            </div>
            <div v-if="!readonly" class="row-actions">
              <ElButton
                text
                size="small"
                class="row-remove-btn"
                :title="`移除${item.name}`"
                :aria-label="`移除${item.name}`"
                @click="items = items.filter((line) => line !== item)"
                ><ArtSvgIcon icon="ri:delete-bin-line"
              /></ElButton>
            </div>
          </div>
          <div v-if="!readonly" class="group-search">
            <button
              type="button"
              class="search-marker"
              title="药品目录"
              aria-label="药品目录"
              @click.stop="emit('open-catalog', group.number, group.first)"
            >
              <ArtSvgIcon icon="ri:file-list-2-line" />
            </button>
            <slot name="search" :group="group.number" :regimen="group.first" />
          </div>
        </section>
      </div>
    </ElScrollbar>
    <footer class="infusion-footer">
      <ElButton
        v-if="!readonly"
        text
        size="small"
        class="new-group"
        :disabled="groups.length >= 99"
        @click="addGroup"
        >加一组</ElButton
      >
      <div class="infusion-total"><slot name="total" /></div>
    </footer>
  </div>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import PrescriptionGroupControl from './PrescriptionGroupControl.vue'
  import {
    prescriptionKind,
    type PrescriptionLine,
    type InfusionRegimen
  } from './prescriptionTypes'
  const props = defineProps<{ readonly: boolean }>()
  const emit = defineEmits<{ 'open-catalog': [group: number, regimen: InfusionRegimen] }>()
  const items = defineModel<PrescriptionLine[]>({ required: true })
  const emptyGroups = ref<number[]>([])
  const draftRegimens = ref<Record<number, InfusionRegimen>>({})
  const defaultRegimen = (): InfusionRegimen => ({
    usage: '静脉滴注',
    dropRate: '60 滴/分钟',
    frequency: '每天1次',
    days: 1
  })
  const lines = computed(() => items.value.filter((item) => prescriptionKind(item) === 'infusion'))
  const groups = computed(() => {
    const map = new Map<number, PrescriptionLine[]>()
    for (const item of lines.value) {
      const number = item.groupNo || 1
      if (!map.has(number)) map.set(number, [])
      map.get(number)!.push(item)
    }
    if (!props.readonly) {
      for (const number of emptyGroups.value) if (!map.has(number)) map.set(number, [])
      if (!map.size) map.set(1, [])
    }
    return [...map]
      .sort(([a], [b]) => a - b)
      .map(([number, lines]) => ({
        number,
        lines,
        first: lines[0] || draftRegimens.value[number] || defaultRegimen()
      }))
  })
  // A draft reserves a place only until its first drug is added.
  watch(
    () => lines.value.map((line) => line.groupNo || 1),
    (occupied) => {
      emptyGroups.value = emptyGroups.value.filter((number) => !occupied.includes(number))
      for (const key of Object.keys(draftRegimens.value)) {
        if (!emptyGroups.value.includes(Number(key))) delete draftRegimens.value[Number(key)]
      }
    }
  )
  const groupNumbers = computed(() => groups.value.map((group) => group.number))
  const nextGroup = computed(() => {
    const last = groupNumbers.value.at(-1) || 0
    if (last < 99) return last + 1
    const used = new Set(groupNumbers.value)
    return Array.from({ length: 99 }, (_, index) => index + 1).find((number) => !used.has(number))
  })
  function addGroup() {
    if (props.readonly || !nextGroup.value) return
    emptyGroups.value = [
      ...groups.value.filter((group) => !group.lines.length).map((group) => group.number),
      nextGroup.value
    ]
  }
  const skinTests = [
    { label: '皮试', value: '需皮试' },
    { label: '免试', value: '免皮试' },
    { label: '续用', value: '续用' },
    { label: '阴性', value: '阴性' },
    { label: '阳性', value: '阳性' }
  ]
  const usages = ['静脉滴注', '静脉注射', '泵入']
  const rates = ['20 滴/分钟', '30 滴/分钟', '40 滴/分钟', '60 滴/分钟', '80 滴/分钟']
  const frequencies = ['每天1次', '每天2次', '每天3次', '隔日1次', '必要时']
  const units = ['ml', 'mg', 'g', 'μg', 'IU']
  const withCurrent = (options: string[], value?: string) =>
    value && !options.includes(value) ? [value, ...options] : options
  const doseValue = (item: PrescriptionLine) =>
    item.dosage && Number.isFinite(Number(item.dosage)) ? Number(item.dosage) : undefined
  const canSwitchUnit = (item: PrescriptionLine) =>
    Boolean(
      item.allowSplitSale &&
        item.minPackUnit &&
        item.minPackUnit !== (item.originalUnit || item.unit)
    )
  function setSplitMode(item: PrescriptionLine, isSplit: boolean) {
    item.isSplitSale = isSplit
    item.unit = isSplit ? item.minPackUnit : item.originalUnit || item.unit
  }
  type GroupField = 'usage' | 'dropRate' | 'frequency' | 'days'
  function setGroup(number: number, field: GroupField, value: string | number) {
    draftRegimens.value[number] = {
      ...(groups.value.find((group) => group.number === number)?.first || defaultRegimen()),
      [field]: value
    }
    items.value = items.value.map((item) =>
      prescriptionKind(item) === 'infusion' && (item.groupNo || 1) === number
        ? { ...item, groupNo: number, [field]: value }
        : item
    )
  }
  function moveLine(item: PrescriptionLine, number: number) {
    const first = groups.value.find((group) => group.number === number)?.first
    Object.assign(item, {
      groupNo: number,
      usage: first?.usage || item.usage || '静脉滴注',
      dropRate: first?.dropRate || item.dropRate || '60 滴/分钟',
      frequency: first?.frequency || item.frequency || '每天1次',
      days: first?.days || item.days || 1
    })
  }
  const dragged = ref<number>()
  function startGroupDrag(number: number, event: DragEvent) {
    dragged.value = number
    if (event.dataTransfer) {
      event.dataTransfer.effectAllowed = 'move'
      event.dataTransfer.setData('text/plain', String(number))
    }
  }
  function moveGroup(target: number) {
    if (dragged.value == null || dragged.value === target) return
    const order = groups.value.map((group) => group.number)
    const sourceIndex = order.indexOf(dragged.value)
    const targetIndex = order.indexOf(target)
    if (sourceIndex < 0 || targetIndex < 0) return
    order.splice(sourceIndex, 1)
    order.splice(targetIndex, 0, dragged.value)
    const reordered = order.flatMap((number, index) =>
      groups.value
        .find((group) => group.number === number)!
        .lines.map((item) => ({ ...item, groupNo: index + 1 }))
    )
    const drafts: Record<number, InfusionRegimen> = {}
    order.forEach((number, index) => {
      drafts[index + 1] = { ...groups.value.find((group) => group.number === number)!.first }
    })
    const empty = new Set(
      groups.value.filter((group) => !group.lines.length).map((group) => group.number)
    )
    draftRegimens.value = drafts
    emptyGroups.value = order.flatMap((number, index) => (empty.has(number) ? [index + 1] : []))
    const first = items.value.findIndex((item) => prescriptionKind(item) === 'infusion')
    const rest = items.value.filter((item) => prescriptionKind(item) !== 'infusion')
    rest.splice(Math.max(0, first), 0, ...reordered)
    items.value = rest
    dragged.value = undefined
  }
</script>

<style scoped lang="scss">
  .infusion-scroll {
    min-width: 0;
  }
  .infusion-table {
    min-width: 600px;
    font-size: 13px;
    color: var(--el-text-color-primary);
  }
  .infusion-group {
    display: flex;
    flex-direction: column;
    transition: opacity 0.15s ease;

    &.is-dragging {
      opacity: 0.55;
    }
  }
  .group-regimen {
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr);
    height: 40px;
  }
  .infusion-group-head {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--el-text-color-placeholder);
    background: color-mix(in srgb, var(--el-color-primary) 4%, transparent);
    border-right: 1px solid var(--el-border-color-lighter);
    border-bottom: 1px solid var(--el-border-color-lighter);
    transition:
      color 0.15s ease,
      background-color 0.15s ease;

    &::before {
      position: absolute;
      top: 4px;
      bottom: 0;
      left: 0;
      width: 3px;
      pointer-events: none;
      content: '';
      background: var(--el-color-primary);
      border-top-right-radius: 2px;
    }

    &.is-group-last::before {
      bottom: 4px;
      border-bottom-right-radius: 2px;
    }

    &.is-group-continued {
      border-bottom-color: transparent;

      &::before {
        bottom: -1px;
      }
    }

    &.is-draggable {
      cursor: grab;

      &:hover {
        color: var(--el-color-primary);
        background: var(--el-color-primary-light-9);
      }
    }
  }
  .group-head-badge {
    display: inline-grid;
    place-items: center;
    min-width: 22px;
    height: 22px;
    padding: 0 4px;
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 24%, transparent);
    border-radius: 6px;
  }
  .group-drag-icon {
    font-size: 14px;
  }
  .group-head-dot {
    width: 6px;
    height: 6px;
    background: color-mix(in srgb, var(--el-color-primary) 45%, transparent);
    border-radius: 50%;
  }
  .group-regimen-fields {
    display: flex;
    min-width: 0;
    height: 100%;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .group-regimen-fields > .el-select {
    width: 100px;
    height: 100%;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .group-regimen-fields > .drop-rate {
    width: 120px;
  }
  .course {
    display: flex;
    align-items: center;
    padding: 0 8px;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .course .el-input-number {
    width: 36px;
    height: 100%;
  }
  .course :deep(.el-input) {
    height: 100%;
  }
  .infusion-row {
    display: grid;
    grid-template-columns: 40px minmax(220px, 1fr) 76px 48px 46px 48px 56px 36px;
    min-height: 40px;

    &.readonly {
      grid-template-columns: 40px minmax(220px, 1fr) 76px 48px 46px 48px 56px;
    }
  }
  .infusion-row > * {
    min-width: 0;
    width: 100%;
    border-right: 1px solid var(--el-border-color-lighter);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .infusion-row > *:last-child {
    border-right: 0;
  }
  .infusion-group-cell {
    display: flex;
    align-items: stretch;
    justify-content: stretch;

    &.is-group-continued {
      border-bottom-color: transparent;
    }
  }
  .infusion-row > .el-input-number,
  .infusion-row > .el-select {
    height: 100%;
    align-self: stretch;
  }
  .infusion-row :deep(.el-input-number .el-input) {
    width: 100%;
    height: 100%;
  }
  .group-regimen-fields :deep(.el-input__wrapper),
  .group-regimen-fields :deep(.el-select__wrapper),
  .infusion-row :deep(.el-input__wrapper),
  .infusion-row :deep(.el-select__wrapper) {
    height: 100%;
    min-height: 0 !important;
    box-sizing: border-box;
    border: 0;
    outline: none;
    box-shadow: none !important;
  }
  .infusion-row:hover {
    background: var(--el-fill-color-light);
  }
  .drug-name {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    white-space: nowrap;
    overflow: hidden;
  }
  .drug-name > span {
    flex-shrink: 0;
    max-width: 75%;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .drug-name small {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .quantity-unit,
  .row-actions {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .quantity-unit {
    gap: 2px;
  }
  .unit-switch-btn {
    display: inline-flex;
    flex-shrink: 0;
    gap: 1px;
    align-items: center;
    height: 24px;
    padding: 0 4px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;
    outline: none;
    transition:
      color 0.15s ease,
      background-color 0.15s ease;

    &:hover,
    &:focus-visible,
    &.is-split {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &.is-split {
      font-weight: 600;
    }
  }
  .unit-switch-arrow {
    font-size: 13px;
    opacity: 0.72;
  }
  .row-actions .row-remove-btn {
    width: 26px;
    height: 28px;
    padding: 0;
    color: var(--el-text-color-secondary);
  }
  .row-actions .row-remove-btn:hover,
  .row-actions .row-remove-btn:focus-visible {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }
  :deep(.el-select__wrapper),
  :deep(.el-input__wrapper) {
    min-height: 39px;
    padding: 0 8px;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
  }
  :deep(.el-input-number.is-without-controls .el-input__wrapper) {
    padding: 0 2px;
  }
  .infusion-row :deep(.el-select__suffix) {
    display: none;
  }
  :deep(.el-input__wrapper:hover),
  :deep(.el-select__wrapper:hover),
  :deep(.el-input__wrapper.is-focus),
  :deep(.el-select__wrapper.is-focused) {
    background: var(--el-color-primary-light-9);
  }
  .group-search {
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr);
    min-height: 39px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .search-marker {
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-right: 1px solid var(--el-border-color-lighter);

    &:hover,
    &:focus-visible {
      color: var(--el-color-primary);
      background: var(--el-fill-color-light);
    }
  }
  .infusion-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 39px;
  }
  .new-group {
    margin: 4px 8px;
  }
  .infusion-total {
    margin-left: auto;
  }
</style>
