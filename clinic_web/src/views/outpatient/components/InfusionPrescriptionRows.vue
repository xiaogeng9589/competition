<template>
  <div class="infusion-editor">
    <ElScrollbar class="infusion-scroll">
      <div class="infusion-table" aria-label="输注处方分组">
        <section
          v-for="group in groups"
          :key="group.number"
          class="infusion-group"
          :class="{ 'has-search': !readonly }"
        >
          <div
            class="group-number"
            :draggable="!readonly"
            @dragstart="startGroupDrag(group.number, $event)"
            @dragend="dragged = undefined"
            @dragover.prevent
            @drop.prevent="moveGroup(group.number)"
            :title="readonly ? '输注组' : '拖动调整组顺序'"
          >
            <span class="grip">⠿</span>{{ group.number }}
          </div>
          <div class="group-body">
            <div class="group-regimen">
              <ElSelect
                :model-value="group.first.usage || ''"
                :disabled="readonly"
                :aria-label="`第${group.number}组用法`"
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
                :aria-label="`第${group.number}组滴速`"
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
                :aria-label="`第${group.number}组频次`"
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
                  :aria-label="`第${group.number}组天数`"
                  @update:model-value="setGroup(group.number, 'days', $event || 1)"
                />天</label
              >
            </div>
            <div v-for="item in group.lines" :key="items.indexOf(item)" class="infusion-row">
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
              <div class="quantity-unit"
                ><span>{{ item.isSplitSale ? item.minPackUnit : item.unit }}</span
                ><ElTooltip v-if="item.allowSplitSale" content="拆零销售"
                  ><ElSwitch
                    v-model="item.isSplitSale"
                    size="small"
                    :disabled="readonly"
                    :aria-label="`${item.name}拆零销售`"
                    @change="
                      item.unit = item.isSplitSale ? item.minPackUnit : item.originalUnit
                    " /></ElTooltip
              ></div>
              <div class="row-actions">
                <ElSelect
                  v-if="!readonly"
                  :model-value="group.number"
                  :aria-label="`${item.name}分组`"
                  @update:model-value="moveLine(item, Number($event))"
                  ><ElOption
                    v-for="number in groupOptions"
                    :key="number"
                    :label="`第${number}组`"
                    :value="number"
                /></ElSelect>
                <ElButton
                  v-if="!readonly"
                  text
                  :aria-label="`移除${item.name}`"
                  @click="items = items.filter((line) => line !== item)"
                  ><ArtSvgIcon icon="ri:close-line"
                /></ElButton>
              </div>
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
  import { computed, ref } from 'vue'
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
  const nextGroup = computed(() =>
    Array.from({ length: 99 }, (_, index) => index + 1).find(
      (number) => !groups.value.some((group) => group.number === number)
    )
  )
  const groupOptions = computed(() => [
    ...new Set([
      ...groups.value.map((g) => g.number),
      ...(nextGroup.value ? [nextGroup.value] : [])
    ])
  ])
  function addGroup() {
    if (props.readonly || !nextGroup.value) return
    emptyGroups.value = [
      ...new Set([...groups.value.map((group) => group.number), nextGroup.value])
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
    draftRegimens.value = drafts
    emptyGroups.value = order.map((_, index) => index + 1)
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
    min-width: 640px;
    font-size: 13px;
    color: var(--el-text-color-primary);
  }
  .infusion-group {
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .group-number {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    color: var(--el-color-primary);
    border-right: 1px solid var(--el-border-color-lighter);
    cursor: grab;
  }
  .infusion-group.has-search .group-number {
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .grip {
    color: var(--el-text-color-placeholder);
  }
  .group-body {
    min-width: 0;
  }
  .group-regimen {
    display: flex;
    height: 40px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .group-regimen > .el-select {
    width: 100px;
    height: 100%;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .group-regimen > .drop-rate {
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
    grid-template-columns: minmax(240px, 1fr) 76px 36px 36px 36px 54px 90px;
    min-height: 40px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .infusion-row > * {
    min-width: 0;
    width: 100%;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .infusion-row > .el-input-number,
  .infusion-row > .el-select,
  .row-actions > .el-select {
    height: 100%;
    align-self: stretch;
  }
  .infusion-row :deep(.el-input-number .el-input) {
    width: 100%;
    height: 100%;
  }
  .group-regimen :deep(.el-input__wrapper),
  .group-regimen :deep(.el-select__wrapper),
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
  .quantity-unit .el-switch {
    transform: scale(0.7);
    width: 25px;
  }
  .row-actions {
    border-right: 0;
    opacity: 0;
  }
  .infusion-row:hover .row-actions,
  .infusion-row:focus-within .row-actions {
    opacity: 1;
  }
  .row-actions .el-select {
    width: 62px;
  }
  .row-actions .el-button {
    padding: 2px;
    color: var(--el-text-color-secondary);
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
    grid-column: 1 / -1;
    grid-template-columns: 40px minmax(0, 1fr);
    min-height: 39px;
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
