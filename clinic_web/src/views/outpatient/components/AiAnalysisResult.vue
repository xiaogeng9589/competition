<template>
  <div class="analysis-results">
    <template v-for="group in groups" :key="group.key">
      <details v-if="group.key === 'summary'" class="result-summary art-card-xs">
        <summary
          ><ArtSvgIcon icon="ri:file-text-line" /><span>病情摘要</span
          ><ArtSvgIcon icon="ri:arrow-down-s-line"
        /></summary>
        <p v-for="(section, index) in group.sections" :key="index" class="summary-copy">{{
          section.content
        }}</p>
      </details>
      <section v-else class="result-card art-card-xs" :aria-label="group.title">
        <header class="result-heading"
          ><ArtSvgIcon :icon="group.icon" /><h3>{{ group.title }}</h3></header
        >
        <div v-for="(section, index) in group.sections" :key="index" class="result-section">
          <div class="result-section-heading">
            <h4>{{ section.title || '分析说明' }}</h4>
            <ElButton
              v-if="target(section.title)"
              size="small"
              link
              type="primary"
              :disabled="disabled || !section.content.trim()"
              :aria-label="`填入${target(section.title)}`"
              :title="`填入${target(section.title)}，保留已有内容`"
              @click="$emit('adopt', section)"
              >填入<ArtSvgIcon icon="ri:arrow-left-line"
            /></ElButton>
          </div>
          <AiPrescriptionDetails
            v-if="section.title === '处方明细'"
            :content="section.content"
            :pending="disabled"
          />
          <div v-else-if="parseAiHerbalPrescription(section.content)" class="herbal-advice">
            <strong>{{ parseAiHerbalPrescription(section.content)!.formulaName }}</strong>
            <span
              >饮片 · 共 {{ parseAiHerbalPrescription(section.content)!.doses }} 剂 ·
              以下为每剂用量</span
            >
            <div
              v-for="herb in parseAiHerbalPrescription(section.content)!.herbs"
              :key="herb.name"
              class="herbal-advice-row"
            >
              <strong>{{ herb.name }}</strong
              ><span>{{ herb.dosage }} g</span><small>{{ herb.instruction }}</small>
            </div>
            <p>{{ parseAiHerbalPrescription(section.content)!.decoction }}</p>
          </div>
          <div v-else class="result-copy">
            <p
              v-for="(line, lineIndex) in contentLines(section.content)"
              :key="lineIndex"
              :class="{ 'list-line': line.bullet && !line.label, 'labeled-line': line.label }"
              ><span v-if="line.bullet && !line.label" class="list-dot">·</span
              ><strong v-if="line.label" class="detail-label">{{ line.label }}</strong
              ><span>{{ line.text }}</span></p
            >
            <span v-if="!section.content.trim()" class="section-pending">正在生成…</span>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
  import AiPrescriptionDetails from './AiPrescriptionDetails.vue'
  import { adviceLines as contentLines } from '../utils/aiResultText'
  import { parseAiHerbalPrescription } from '../utils/aiHerbalPrescription'
  import { computed } from 'vue'
  import ArtSvgIcon from '@/components/core/base/art-svg-icon/index.vue'

  interface Section {
    title: string
    content: string
  }
  const props = defineProps<{
    sections: Section[]
    disabled: boolean
    target: (title: string) => string | undefined
  }>()
  defineEmits<{ adopt: [section: Section] }>()

  const definitions = [
    { key: 'summary', title: '病情摘要', icon: 'ri:file-text-line', titles: ['病情摘要'] },
    {
      key: 'inquiry',
      title: '需补充信息',
      icon: 'ri:question-answer-line',
      titles: ['问诊补充建议']
    },
    {
      key: 'diagnosis',
      title: '诊断与治法',
      icon: 'ri:stethoscope-line',
      titles: ['诊断分析', '辨证分析', '治疗方法', '诊疗建议']
    },
    {
      key: 'medicine',
      title: '用药建议',
      icon: 'ri:medicine-bottle-line',
      titles: ['处方明细', '中药处方', '中药建议', '药品建议']
    },
    {
      key: 'advice',
      title: '医嘱与风险',
      icon: 'ri:shield-cross-line',
      titles: ['医嘱', '用药风险核对', '风险与随访']
    }
  ]
  const groups = computed(() => {
    const known = new Set(definitions.flatMap((group) => group.titles))
    const result = definitions
      .map((group) => ({
        ...group,
        sections: props.sections.filter((section) => group.titles.includes(section.title))
      }))
      .filter((group) => group.sections.length)
    const other = props.sections.filter((section) => !known.has(section.title))
    if (other.length)
      result.push({
        key: 'other',
        title: '补充说明',
        icon: 'ri:information-line',
        titles: [],
        sections: other
      })
    return result
  })
</script>

<style scoped lang="scss">
  .analysis-results {
    display: grid;
    gap: 10px;
    min-width: 0;
  }
  .result-card,
  .result-summary {
    min-width: 0;
    border-radius: 8px;
    background: var(--el-bg-color);
  }
  .result-heading {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 11px 12px;
    border-bottom: 1px solid var(--el-border-color-extra-light);
  }
  .result-heading > .art-svg-icon,
  .result-summary summary > .art-svg-icon:first-child {
    color: var(--el-color-primary);
    font-size: 16px;
  }
  h3,
  h4 {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .result-section {
    margin: 0 12px;
    padding: 11px 0;
  }
  .result-section + .result-section {
    border-top: 1px solid var(--el-border-color-extra-light);
  }
  .result-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
  }
  .result-section-heading h4 {
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }
  .result-section-heading .el-button {
    flex-shrink: 0;
    font-size: 11px;
    gap: 3px;
  }
  .result-copy {
    font-size: 13px;
    line-height: 1.8;
    overflow-wrap: anywhere;
    color: var(--el-text-color-regular);
  }
  .result-copy p {
    margin: 0;
    white-space: pre-wrap;
  }
  .result-copy p + p {
    margin-top: 5px;
  }
  .herbal-advice {
    display: grid;
    gap: 8px;
    font-size: 12px;
    line-height: 1.7;
  }
  .herbal-advice > span,
  .herbal-advice small {
    color: var(--el-text-color-secondary);
  }
  .herbal-advice-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 2px 8px;
    border-bottom: 1px solid var(--el-border-color-extra-light);
    padding-bottom: 5px;
  }
  .herbal-advice-row small {
    grid-column: 1 / -1;
  }
  .herbal-advice p {
    margin: 0;
  }
  .detail-label {
    display: block;
    margin-bottom: 3px;
    color: var(--el-text-color-primary);
    font-size: 12px;
    font-weight: 600;
  }
  .result-copy p.labeled-line + p.labeled-line {
    margin-top: 10px;
  }
  .list-line {
    position: relative;
    padding-left: 12px;
  }
  .list-dot {
    position: absolute;
    left: 0;
    color: var(--el-text-color-secondary);
  }
  .section-pending {
    color: var(--el-text-color-placeholder);
    font-size: 12px;
  }
  .result-summary summary {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 10px 12px;
    cursor: pointer;
    list-style: none;
    font-size: 12px;
    color: var(--el-text-color-regular);
  }
  .result-summary summary span {
    flex: 1;
  }
  .result-summary[open] summary > .art-svg-icon:last-child {
    transform: rotate(180deg);
  }
  .summary-copy {
    margin: 0;
    padding: 0 12px 12px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font-size: 12px;
    line-height: 1.8;
    color: var(--el-text-color-secondary);
  }
</style>
