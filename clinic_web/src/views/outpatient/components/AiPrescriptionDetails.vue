<template>
  <div v-if="draft" class="field-prescription">
    <div v-for="(item, index) in draft.items" :key="`drug-${index}`" class="field-line">
      <strong>{{ item.drug_name }}</strong
      ><span>{{ kindName[item.prescription_kind] || '药品' }} · 编号 {{ item.drug_id }}</span>
      <p
        >{{ item.usage || '用法待核实' }} ·
        {{ item.prescription_kind === 'herbal' ? '每剂' : '单次' }} {{ item.dosage ?? '待核实' }}
        {{ item.dosage_unit || '' }}</p
      >
      <p
        >{{ item.frequency || '频次待核实' }} · 共 {{ item.course ?? '待核实' }}
        {{ item.prescription_kind === 'herbal' ? '剂' : '天' }}</p
      >
      <p>总数量 {{ item.quantity ?? '待核实' }} {{ item.unit || '单位待核实' }}</p>
      <p v-if="item.prescription_kind === 'infusion'"
        >第 {{ item.group_no ?? '待核实' }} 组 · {{ item.drop_rate || '滴速待核实' }} ·
        {{ item.skin_test || '皮试待核实' }}</p
      >
      <p v-if="item.remark">{{ item.remark }}</p>
    </div>
    <div v-for="(service, index) in draft.services" :key="`service-${index}`" class="field-line">
      <strong>{{ service.service_name }}</strong
      ><span>项目 · 编号 {{ service.service_item_id }}</span>
      <p
        >{{ service.quantity ?? '待核实' }} 次 · {{ service.frequency || '频次待核实' }} · 共
        {{ service.days ?? '待核实' }} 天</p
      >
      <p v-if="service.remark">{{ service.remark }}</p>
    </div>
    <p v-if="draft.items.some((item) => item.prescription_kind === 'herbal')"
      >每日 {{ draft.herbal_regimen?.dailyDoses ?? '待核实' }} 剂 · 每次
      {{ draft.herbal_regimen?.volume ?? '待核实' }} ml</p
    >
    <p v-if="!draft.items.length && !draft.services.length" class="empty-prescription"
      >本次未生成可填入的处方或项目明细。</p
    >
  </div>
  <p v-else class="empty-prescription">{{
    pending ? '正在生成处方字段…' : '未返回可识别的处方字段，请核对后重新生成。'
  }}</p>
</template>
<script setup lang="ts">
  import { computed } from 'vue'
  import { parseAiPrescriptionDraft } from '../utils/aiPrescriptionFields'
  const props = defineProps<{ content: string; pending: boolean }>()
  const draft = computed(() => parseAiPrescriptionDraft(props.content))
  const kindName = { western: '成药/中成药', herbal: '中药材', infusion: '输注', external: '外治' }
</script>
<style scoped lang="scss">
  .field-prescription {
    font-size: 12px;
    line-height: 1.7;
    overflow-wrap: anywhere;
  }
  .field-line + .field-line {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid var(--el-border-color-extra-light);
  }
  .field-line strong,
  .field-line > span {
    display: block;
  }
  .field-line > span {
    color: var(--el-text-color-secondary);
    font-size: 10px;
    margin: 2px 0 6px;
  }
  .field-line p {
    margin: 3px 0;
  }
  .empty-prescription {
    color: var(--el-text-color-secondary);
    line-height: 1.7;
    font-size: 12px;
  }
</style>
