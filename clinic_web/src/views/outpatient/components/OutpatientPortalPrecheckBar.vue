<template>
  <section
    v-if="hasNotice"
    class="portal-precheck-bar art-card-xs"
    aria-label="小程序诊前补充与患者反馈"
  >
    <div class="precheck-main">
      <div class="precheck-head">
        <span class="precheck-badge">
          <ArtSvgIcon icon="ri:smartphone-line" />
          <span>小程序诊前补充</span>
        </span>
        <span v-if="latestPrecheck" class="precheck-time">
          {{ latestPrecheck.title }} · {{ latestPrecheck.created_at }}
        </span>
        <span v-else class="precheck-time">患者端存在待处理反馈</span>
        <ElTag v-if="overview.needsHelpCount > 0" size="small" type="warning" effect="light">
          {{ overview.needsHelpCount }} 条诊后需解释
        </ElTag>
        <ElTag v-else-if="questionPendingCount > 0" size="small" type="primary" effect="light">
          {{ questionPendingCount }} 条诊后提问
        </ElTag>
        <span v-if="overview.prechecks.length > 1" class="precheck-more-count">
          共 {{ overview.prechecks.length }} 条补充
        </span>
      </div>

      <p v-if="latestPrecheck" class="precheck-content" :class="{ 'is-expanded': expanded }">
        {{ latestPrecheck.content }}
      </p>
      <p v-else-if="firstNeedReply" class="precheck-content" :class="{ 'is-expanded': expanded }">
        {{ firstNeedReply.title }}：{{ firstNeedReply.content }}
      </p>
    </div>

    <div class="precheck-actions">
      <ElButton
        v-if="latestPrecheck && latestPrecheck.content.length > 68"
        text
        size="small"
        @click="expanded = !expanded"
      >
        {{ expanded ? '收起' : '展开' }}
      </ElButton>
      <ElButton
        v-if="latestPrecheck && !readonly"
        size="small"
        type="primary"
        plain
        @click="emit('apply-chief', latestPrecheck.content)"
      >
        带入主诉
      </ElButton>
      <ElButton
        v-if="latestPrecheck && !readonly"
        size="small"
        plain
        @click="emit('apply-present', latestPrecheck.content)"
      >
        带入现病史
      </ElButton>
      <ElButton size="small" link type="primary" @click="emit('open-portal')">
        {{ overview.pendingReplies.length > 0 ? '查看 / 回复' : '查看全部' }}
      </ElButton>
    </div>
  </section>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import type { PortalItem } from '@/api/patient-portal'
  import { summarizePortalItems } from '../utils/patientPortalSummary'

  const props = defineProps<{
    items: PortalItem[]
    readonly: boolean
  }>()

  const emit = defineEmits<{
    'apply-chief': [text: string]
    'apply-present': [text: string]
    'open-portal': []
  }>()

  const expanded = ref(false)

  const overview = computed(() => summarizePortalItems(props.items))
  const latestPrecheck = computed(() => overview.value.prechecks[0] || null)
  const questionPendingCount = computed(
    () =>
      overview.value.pendingReplies.filter(
        (item) => item.kind === 'question' || item.status === 'needs_help'
      ).length
  )
  const firstNeedReply = computed(
    () =>
      overview.value.pendingReplies.find(
        (item) => item.status === 'needs_help' || item.kind === 'question'
      ) || null
  )

  const hasNotice = computed(() => Boolean(latestPrecheck.value || firstNeedReply.value))

  watch(
    () => latestPrecheck.value?.id,
    () => {
      expanded.value = false
    }
  )
</script>

<style scoped lang="scss">
  .portal-precheck-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 14px;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    margin-bottom: 12px;
    background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 22%, transparent);
  }

  .precheck-main {
    flex: 1;
    min-width: 240px;
  }

  .precheck-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .precheck-badge {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 2px 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: 999px;
  }

  .precheck-time,
  .precheck-more-count {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .precheck-content {
    display: -webkit-box;
    margin: 6px 0 0;
    overflow: hidden;
    font-size: 13px;
    line-height: 1.55;
    color: var(--el-text-color-primary);
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;

    &.is-expanded {
      display: block;
      -webkit-line-clamp: unset;
    }
  }

  .precheck-actions {
    display: flex;
    flex-shrink: 0;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
  }
</style>
