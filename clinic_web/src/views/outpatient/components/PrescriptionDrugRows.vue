<template>
  <ElScrollbar class="prescription-drug-scroll">
    <div class="prescription-drug-table" role="table" aria-label="处方药品">
      <div
        v-for="item in lines"
        :key="item.drugId || items.indexOf(item)"
        class="rx-line prescription-drug-row"
        :class="{ grouped: !!item.groupNo }"
        role="row"
      >
        <div class="drug-cell drug-group" role="cell">
          <ElSelect
            :model-value="item.groupNo || 0"
            :disabled="readonly"
            :aria-label="`${item.name}分组标记`"
            size="small"
            popper-class="rx-group-popper"
            :fit-input-width="false"
            title="分组标记"
            @update:model-value="item.groupNo = Number($event)"
          >
            <template #prefix><span class="group-grip" aria-hidden="true">⠿</span></template>
            <ElOption label="-" :value="0" />
            <ElOption
              v-for="number in groupOptions"
              :key="number"
              :label="String(number)"
              :value="number"
            />
          </ElSelect>
        </div>
        <div class="drug-cell drug-name" role="cell" :title="`${item.name} ${item.spec}`">
          <span>{{ item.name }}</span
          ><small>{{ item.spec }}</small>
          <ElTag v-if="item.stockIssue" size="small" type="danger">{{ item.stockIssue }}</ElTag>
          <ElTag v-else-if="!item.drugId || item.stock === 0" size="small" type="warning">{{
            item.drugId ? '无库存' : '未录入药品库'
          }}</ElTag>
        </div>
        <div class="drug-cell" role="cell">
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
        <div class="drug-cell drug-dose" role="cell">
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
        <div class="drug-cell" role="cell">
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
        <div class="drug-cell drug-course" role="cell">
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
        <div class="drug-cell drug-quantity" role="cell">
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
          <span>{{ item.isSplitSale ? item.minPackUnit : item.unit }}</span>
          <ElTooltip v-if="item.allowSplitSale" content="拆零销售">
            <ElSwitch
              v-model="item.isSplitSale"
              size="small"
              :disabled="readonly"
              :aria-label="`${item.name}拆零销售`"
              @change="item.unit = item.isSplitSale ? item.minPackUnit : item.originalUnit"
            />
          </ElTooltip>
        </div>
        <div class="drug-cell drug-remark" role="cell">
          <ElInput
            v-model="item.remark"
            :disabled="readonly"
            :aria-label="`${item.name}备注`"
            maxlength="200"
            placeholder="备注"
            size="small"
          />
        </div>
        <div class="drug-cell drug-remove" role="cell">
          <ElButton
            v-if="!readonly"
            text
            size="small"
            :aria-label="`移除${item.name}`"
            @click="items = items.filter((line) => line !== item)"
            ><ArtSvgIcon icon="ri:delete-bin-line"
          /></ElButton>
        </div>
      </div>
    </div>
  </ElScrollbar>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import {
    prescriptionKind,
    type PrescriptionKind,
    type PrescriptionLine
  } from './prescriptionTypes'
  const props = defineProps<{ kind: PrescriptionKind; readonly: boolean }>()
  const items = defineModel<PrescriptionLine[]>({ required: true })
  const lines = computed(() => items.value.filter((item) => prescriptionKind(item) === props.kind))
  const groupOptions = computed(() => {
    const highest = Math.max(3, ...items.value.map((item) => item.groupNo || 0))
    return Array.from({ length: Math.min(99, highest + 1) }, (_, i) => i + 1)
  })
  const usages = [
    '口服',
    '静脉滴注',
    '静脉注射',
    '肌内注射',
    '皮下注射',
    '外用',
    '含服',
    '滴眼',
    '滴鼻',
    '雾化吸入'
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
</script>

<style scoped lang="scss">
  :global(.rx-group-popper .el-select-dropdown) {
    min-width: 72px;
  }
  .prescription-drug-scroll {
    min-width: 0;
  }
  .prescription-drug-table {
    min-width: 820px;
  }
  .prescription-drug-row {
    display: grid;
    grid-template-columns: 40px minmax(220px, 1fr) 84px 90px 96px 72px 88px 100px 30px;
    min-height: 40px;
    font-size: 13px;
    color: var(--el-text-color-primary);
    border-bottom: 1px solid var(--el-border-color-lighter);
    &:hover {
      background: var(--el-fill-color-light);
    }
  }
  .drug-cell {
    display: flex;
    align-items: center;
    gap: 4px;
    min-width: 0;
    padding: 0 6px;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .drug-group {
    padding: 0;
    color: var(--el-color-primary);
  }
  .grouped .drug-group {
    background: color-mix(in srgb, var(--el-color-primary) 6%, var(--el-bg-color));
  }
  .drug-cell:hover,
  .drug-cell:focus-within {
    background: var(--el-color-primary-light-9);
  }
  .drug-group :deep(.el-select__wrapper) {
    border-radius: 0;
    padding: 0 4px;
    gap: 2px;
  }
  .group-grip {
    color: var(--el-text-color-placeholder);
    font-size: 12px;
  }
  .drug-name {
    gap: 5px;
    padding: 0 10px;
    overflow: hidden;
    white-space: nowrap;
  }
  .drug-name > span {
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
    flex: 0 0 42px;
    width: 42px;
  }
  .drug-dose .el-select {
    flex: 1;
  }
  .drug-course {
    justify-content: center;
    gap: 0;
    padding: 0 4px;
  }
  .drug-course .el-input-number {
    width: 36px;
  }
  .drug-quantity .el-input-number {
    flex: 0 0 40px;
    width: 40px;
  }
  .drug-quantity > span {
    flex-shrink: 0;
  }
  .drug-quantity .el-switch {
    margin-left: auto;
    transform: scale(0.75);
    transform-origin: right center;
  }
  .drug-remove {
    justify-content: center;
    padding: 0;
    border-right: 0;
  }
  .drug-remove .el-button {
    padding: 4px;
    color: var(--el-text-color-secondary);
  }
</style>
