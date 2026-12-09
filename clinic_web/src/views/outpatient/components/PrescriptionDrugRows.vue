<template>
  <ElScrollbar class="prescription-drug-scroll">
    <table class="prescription-drug-table" aria-label="处方药品" :class="{ readonly }">
      <colgroup>
        <col class="group-column" />
        <col />
        <col class="usage-column" />
        <col class="dose-column" />
        <col class="frequency-column" />
        <col class="course-column" />
        <col class="quantity-column" />
        <col class="remark-column" />
        <col v-if="!readonly" class="actions-column" />
      </colgroup>
      <tbody
        v-for="block in blocks"
        :key="block.number || `ungrouped-${items.indexOf(block.lines[0])}`"
      >
        <tr v-for="(item, index) in block.lines" :key="items.indexOf(item)" class="rx-line">
          <td
            class="drug-group"
            :class="{ 'is-group-continued': block.number > 0 && index < block.lines.length - 1 }"
          >
            <PrescriptionGroupControl
              :item-name="item.name"
              :current-group="block.number"
              :current-label="block.label"
              :group-numbers="groupNumbers"
              :next-group="nextGroup"
              allow-ungrouped
              :can-create-new-group="
                block.number === 0 || block.lines.length > 1 || groupNumbers.length > 1
              "
              :is-group-first="block.number > 0 && index === 0"
              :is-group-last="block.number > 0 && index === block.lines.length - 1"
              :is-group-continued="block.number > 0 && index < block.lines.length - 1"
              :readonly="readonly"
              @select="item.groupNo = $event"
            />
          </td>
          <td class="drug-name" :title="`${item.name} ${item.spec}`">
            <div class="drug-cell">
              <span>{{ item.name }}</span
              ><small>{{ item.spec }}</small>
              <ElTag v-if="item.stockIssue" size="small" type="danger">{{ item.stockIssue }}</ElTag>
              <ElTag v-else-if="!item.drugId || item.stock === 0" size="small" type="warning">{{
                item.drugId ? '无库存' : '未录入药品库'
              }}</ElTag>
            </div>
          </td>
          <td>
            <div class="drug-cell">
              <ElSelect
                v-model="item.usage"
                :disabled="readonly"
                :aria-label="`${item.name}用法`"
                placeholder="用法"
                filterable
                allow-create
                size="small"
              >
                <ElOption
                  v-for="option in withCurrent(usages, item.usage)"
                  :key="option"
                  :label="option"
                  :value="option"
                />
              </ElSelect>
            </div>
          </td>
          <td class="drug-dose">
            <div class="drug-cell">
              <ElInputNumber
                :model-value="doseValue(item)"
                :min="0"
                :max="99999"
                :precision="2"
                :controls="false"
                :disabled="readonly"
                :aria-label="`${item.name}单次剂量`"
                placeholder="剂量"
                size="small"
                @update:model-value="item.dosage = $event == null ? '' : String($event)"
              />
              <ElSelect
                v-model="item.dosageUnit"
                :disabled="readonly"
                :aria-label="`${item.name}剂量单位`"
                placeholder="单位"
                filterable
                allow-create
                size="small"
              >
                <ElOption
                  v-for="option in withCurrent(units, item.dosageUnit)"
                  :key="option"
                  :label="option"
                  :value="option"
                />
              </ElSelect>
            </div>
          </td>
          <td>
            <div class="drug-cell">
              <ElSelect
                v-model="item.frequency"
                :disabled="readonly"
                :aria-label="`${item.name}频次`"
                placeholder="频次"
                filterable
                allow-create
                size="small"
              >
                <ElOption
                  v-for="option in withCurrent(frequencies, item.frequency)"
                  :key="option"
                  :label="option"
                  :value="option"
                />
              </ElSelect>
            </div>
          </td>
          <td class="drug-course">
            <div class="drug-cell">
              <span>共</span
              ><ElInputNumber
                v-model="item.days"
                :min="1"
                :max="365"
                :precision="0"
                :controls="false"
                :disabled="readonly"
                :aria-label="`${item.name}用药天数`"
                size="small"
              /><span>天</span>
            </div>
          </td>
          <td class="drug-quantity">
            <div class="drug-cell">
              <ElInputNumber
                v-model="item.quantity"
                :min="0.1"
                :max="9999"
                :precision="2"
                :controls="false"
                :disabled="readonly"
                :aria-label="`${item.name}数量`"
                size="small"
              />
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
          </td>
          <td class="drug-remark">
            <div class="drug-cell">
              <ElInput
                v-model="item.remark"
                :disabled="readonly"
                :aria-label="`${item.name}备注`"
                maxlength="200"
                placeholder="备注"
                size="small"
              />
            </div>
          </td>
          <td v-if="!readonly" class="drug-actions">
            <div class="drug-cell">
              <ElButton
                text
                size="small"
                class="drug-remove-btn"
                :title="`移除${item.name}`"
                :aria-label="`移除${item.name}`"
                @click="items = items.filter((line) => line !== item)"
              >
                <ArtSvgIcon icon="ri:delete-bin-line" />
              </ElButton>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </ElScrollbar>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import PrescriptionGroupControl from './PrescriptionGroupControl.vue'
  import {
    prescriptionKind,
    type PrescriptionKind,
    type PrescriptionLine
  } from './prescriptionTypes'
  const props = defineProps<{ kind: PrescriptionKind; readonly: boolean }>()
  const items = defineModel<PrescriptionLine[]>({ required: true })
  const lines = computed(() => items.value.filter((item) => prescriptionKind(item) === props.kind))
  const groupedLines = computed(() => {
    const groups = new Map<number, PrescriptionLine[]>()
    for (const item of lines.value) {
      if (!item.groupNo) continue
      const group = groups.get(item.groupNo)
      if (group) group.push(item)
      else groups.set(item.groupNo, [item])
    }
    return groups
  })
  const groupNumbers = computed(() => [...groupedLines.value.keys()].sort((a, b) => a - b))
  const blocks = computed(() => [
    ...groupNumbers.value.map((number, index) => ({
      number,
      label: index + 1,
      lines: groupedLines.value.get(number)!
    })),
    ...lines.value
      .filter((item) => !item.groupNo)
      .map((item) => ({
        number: 0,
        label: 0,
        lines: [item]
      }))
  ])
  const nextGroup = computed(() => {
    const last = groupNumbers.value.at(-1) || 0
    if (last < 99) return last + 1
    return Array.from({ length: 99 }, (_, index) => index + 1).find(
      (number) => !groupedLines.value.has(number)
    )
  })
  const usages = [
    '口服',
    '冲服',
    '含服',
    '舌下含服',
    '嚼服',
    '外用',
    '贴敷',
    '滴眼',
    '滴鼻',
    '雾化吸入',
    '静脉滴注',
    '静脉注射',
    '肌内注射',
    '皮下注射'
  ]
  const frequencies = [
    '每日一次',
    '每日两次',
    '每日三次',
    '每日四次',
    '隔日一次',
    '每周一次',
    '睡前',
    '必要时'
  ]
  const units = ['片', '粒', '袋', '支', '瓶', '盒', 'g', 'mg', 'ml', '滴', '喷', '贴', '丸']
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
</script>

<style scoped lang="scss">
  .prescription-drug-scroll {
    min-width: 0;
  }
  .prescription-drug-table {
    width: 100%;
    min-width: 650px;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 13px;
    color: var(--el-text-color-primary);
  }
  .prescription-drug-table.readonly {
    min-width: 614px;
  }
  .group-column {
    width: 40px;
  }
  .usage-column {
    width: 10%;
  }
  .dose-column {
    width: 12%;
  }
  .frequency-column {
    width: 11%;
  }
  .course-column {
    width: 62px;
  }
  .quantity-column {
    width: 13%;
  }
  .remark-column {
    width: 11%;
  }
  .actions-column {
    width: 36px;
  }
  .prescription-drug-table td {
    padding: 0;
    border-right: 1px solid var(--el-border-color-lighter);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .prescription-drug-table td.drug-group.is-group-continued {
    border-bottom-color: transparent;
  }
  .prescription-drug-table.readonly tbody:last-child tr:last-child td {
    border-bottom: 0;
  }
  .prescription-drug-table td:last-child {
    border-right: 0;
  }
  .rx-line:hover {
    background: var(--el-fill-color-light);
  }
  .drug-cell {
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
    height: 39px;
    padding: 0 6px;
  }
  .drug-group {
    height: 39px;
    vertical-align: middle;
  }
  .drug-cell:hover,
  .drug-cell:focus-within {
    background: var(--el-color-primary-light-9);
  }
  .drug-name .drug-cell {
    gap: 5px;
    padding: 0 10px;
    overflow: hidden;
    white-space: nowrap;
  }
  .drug-name .drug-cell > span {
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .drug-name small {
    flex-shrink: 0;
    max-width: 100px;
    overflow: hidden;
    text-overflow: ellipsis;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .drug-cell .el-select {
    min-width: 0;
    width: 100%;
  }
  .drug-cell > .el-select,
  .drug-cell > .el-input-number,
  .drug-cell > .el-input {
    height: auto;
    align-self: stretch;
  }
  .drug-cell :deep(.el-select__wrapper),
  .drug-cell :deep(.el-input__wrapper) {
    min-height: 38px;
    padding: 0 2px;
    background: transparent;
    box-shadow: none;
  }
  .drug-cell :deep(.el-select__selection) {
    gap: 0;
  }
  .drug-cell :deep(.el-select__suffix) {
    display: none;
  }
  .drug-cell :deep(.el-input-number.is-without-controls .el-input__wrapper) {
    padding: 0 2px;
  }
  .drug-dose .el-input-number {
    flex: 1;
    min-width: 0;
  }
  .drug-dose .el-select {
    flex: 1;
    min-width: 28px;
  }
  .drug-course .drug-cell {
    justify-content: center;
    gap: 0;
    padding: 0 4px;
  }
  .drug-course .el-input-number {
    width: 36px;
  }
  .drug-quantity .el-input-number {
    flex: 1;
    min-width: 30px;
  }
  .drug-quantity .drug-cell > span {
    flex-shrink: 0;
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
  .drug-actions .drug-cell {
    justify-content: center;
    gap: 0;
    padding: 0;
  }
  .drug-actions .el-button {
    width: 26px;
    height: 28px;
    padding: 0;
    color: var(--el-text-color-secondary);
  }
  .drug-actions .drug-remove-btn:hover,
  .drug-actions .drug-remove-btn:focus-visible {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }
</style>
