<template>
  <section class="tcm-settings" aria-label="中医分析设置">
    <label for="ai-school">辨证流派</label>
    <ElSelect
      id="ai-school"
      v-model="school"
      size="small"
      aria-label="中医流派"
      :disabled="disabled"
    >
      <ElOption
        v-for="option in schools"
        :key="option.value"
        :label="option.label"
        :value="option.value"
      />
    </ElSelect>
    <label>治疗方式</label>
    <ElCheckboxGroup v-model="treatments" :disabled="disabled" aria-label="治疗方式">
      <ElCheckbox v-for="option in methods" :key="option.value" :value="option.value">{{
        option.label
      }}</ElCheckbox>
    </ElCheckboxGroup>
    <template v-if="treatments.includes('herbs')">
      <label for="ai-herb-count">处方药味</label>
      <ElSelect
        id="ai-herb-count"
        v-model="herbCount"
        size="small"
        aria-label="药味数量"
        :disabled="disabled"
      >
        <ElOption label="5–8味 · 精简方" value="5-8" /><ElOption
          label="10–15味 · 常规方"
          value="10-15"
        /><ElOption label="15–20味 · 复合方" value="15-20" />
      </ElSelect>
    </template>
  </section>
</template>
<script setup lang="ts">
  defineProps<{
    disabled: boolean
    schools: Array<{ value: string; label: string }>
    methods: Array<{ value: string; label: string }>
  }>()
  const school = defineModel<string>('school', { required: true })
  const treatments = defineModel<string[]>('treatments', { required: true })
  const herbCount = defineModel<string>('herbCount', { required: true })
</script>
<style scoped lang="scss">
  .tcm-settings {
    padding: 0 0 12px;
  }
  .tcm-settings > label {
    display: block;
    margin: 8px 0 6px;
    color: var(--el-text-color-regular);
    font-size: 11px;
  }
  .tcm-settings .el-select {
    width: 100%;
  }
  .tcm-settings :deep(.el-checkbox-group) {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
  }
  .tcm-settings :deep(.el-checkbox) {
    margin: 0;
    height: 27px;
    min-width: 0;
  }
  .tcm-settings :deep(.el-checkbox__label) {
    padding-left: 5px;
    font-size: 11px;
  }
</style>
