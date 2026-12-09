<template>
  <ElDialog
    v-model="visible"
    width="min(880px, 94vw)"
    class="medical-print-preview-dialog"
    :show-close="false"
    append-to-body
    destroy-on-close
    align-center
  >
    <template #header>
      <div class="preview-header">
        <div class="preview-title-group">
          <ArtSvgIcon icon="ri:file-text-line" class="preview-title-icon" />
          <strong>门诊电子病历预览</strong>
          <span class="preview-meta-tag">A4 标准版式</span>
          <span v-if="draft" class="preview-draft-tag">草稿 · 未保存</span>
        </div>
        <div class="preview-header-actions">
          <div class="zoom-switch" role="group" aria-label="预览缩放模式">
            <button
              type="button"
              class="zoom-pill"
              :class="{ 'is-active': fitMode === 'width' }"
              @click="fitMode = 'width'"
            >
              适合宽度
            </button>
            <button
              type="button"
              class="zoom-pill"
              :class="{ 'is-active': fitMode === 'page' }"
              @click="fitMode = 'page'"
            >
              完整一页
            </button>
          </div>
          <span class="zoom-percent">{{ Math.round(scale * 100) }}%</span>
          <ElButton
            text
            circle
            size="small"
            class="preview-close-btn"
            aria-label="关闭预览"
            @click="visible = false"
          >
            <ArtSvgIcon icon="ri:close-line" />
          </ElButton>
        </div>
      </div>
    </template>

    <ElScrollbar
      max-height="min(76vh, calc(100dvh - 168px))"
      class="preview-scroll"
      view-class="medical-print-preview-view"
    >
      <div ref="stage" class="preview-stage">
        <div
          class="preview-paper"
          :style="{ width: `${paperWidth * scale}px`, height: `${frameHeight * scale}px` }"
        >
          <iframe
            ref="frame"
            class="medical-print-frame"
            title="门诊电子病历预览"
            sandbox="allow-same-origin allow-modals"
            :srcdoc="document"
            :style="{ height: `${frameHeight}px`, transform: `scale(${scale})` }"
            @load="onFrameLoad"
          />
        </div>
      </div>
    </ElScrollbar>

    <template #footer>
      <div class="preview-footer">
        <span class="preview-footer-tip">建议使用 A4 纵向打印，边距保持默认</span>
        <div class="preview-footer-buttons">
          <ElButton @click="visible = false">关闭</ElButton>
          <ElButton type="primary" :disabled="!ready" @click="print">
            <span class="print-button-content">
              <ArtSvgIcon icon="ri:printer-line" />
              <span>打印病历</span>
            </span>
          </ElButton>
        </div>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { useResizeObserver, useWindowSize } from '@vueuse/core'
  import { ElMessage } from 'element-plus'

  const visible = defineModel<boolean>({ required: true })
  const props = withDefaults(defineProps<{ document: string; draft?: boolean }>(), {
    draft: false
  })
  const frame = ref<HTMLIFrameElement>()
  const frameHeight = ref(1123)
  const ready = ref(false)
  const stage = ref<HTMLElement>()
  const fitMode = ref<'width' | 'page'>('width')

  const paperWidth = (210 * 96) / 25.4
  const paperHeight = (297 * 96) / 25.4
  const { height: viewportHeight } = useWindowSize()
  const stageWidth = ref(804)

  const scale = computed(() => {
    const widthScale = Math.min(1, stageWidth.value / paperWidth)
    if (fitMode.value === 'width') return widthScale
    const availHeight = Math.max(
      120,
      Math.min(viewportHeight.value * 0.76, viewportHeight.value - 168) - 32
    )
    return Math.min(widthScale, availHeight / paperHeight)
  })

  useResizeObserver(stage, ([entry]) => {
    if (entry) stageWidth.value = Math.max(1, entry.contentRect.width)
  })

  watch([() => props.document, visible], () => {
    ready.value = false
    frameHeight.value = 1123
  })

  async function onFrameLoad() {
    const doc = frame.value?.contentDocument
    if (!doc) return
    await doc.fonts.ready
    frameHeight.value = Math.max(1123, doc.body.scrollHeight)
    ready.value = true
  }

  function print() {
    const target = frame.value?.contentWindow
    if (!target || !ready.value) return
    try {
      target.focus()
      target.print()
    } catch {
      ElMessage.error('无法打开打印窗口，请重试')
    }
  }
</script>

<style scoped lang="scss">
  .preview-header {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }

  .preview-title-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    min-width: 0;

    strong {
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .preview-title-icon {
    font-size: 17px;
    color: var(--el-color-primary);
  }

  .preview-meta-tag {
    padding: 1px 7px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border-radius: 4px;
  }

  .preview-draft-tag {
    padding: 1px 7px;
    font-size: 11px;
    color: var(--el-color-warning);
    background: var(--el-color-warning-light-9);
    border: 1px dashed color-mix(in srgb, var(--el-color-warning) 45%, transparent);
    border-radius: 4px;
  }

  .preview-header-actions {
    display: flex;
    flex-shrink: 0;
    gap: 8px;
    align-items: center;
  }

  .zoom-switch {
    display: inline-flex;
    padding: 2px;
    background: var(--el-fill-color-light);
    border-radius: 6px;
  }

  .zoom-pill {
    padding: 2px 8px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;
    transition: all 0.15s ease;

    &:hover {
      color: var(--el-text-color-primary);
    }

    &.is-active {
      font-weight: 500;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 2px rgb(15 23 42 / 8%);
    }
  }

  .zoom-percent {
    min-width: 36px;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    text-align: right;
  }

  .preview-close-btn {
    color: var(--el-text-color-secondary);
  }

  .preview-scroll {
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 8px;
  }

  .preview-stage {
    box-sizing: border-box;
    width: 100%;
    padding: 16px;
  }

  .preview-paper {
    position: relative;
    margin: 0 auto;
  }

  .medical-print-frame {
    position: absolute;
    top: 0;
    left: 0;
    display: block;
    width: 210mm;
    margin: 0 auto;
    background: #fff;
    border: 0;
    border-radius: 2px;
    box-shadow: 0 4px 18px rgb(15 23 42 / 10%);
    transform-origin: top left;
  }

  .preview-footer {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }

  .preview-footer-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .preview-footer-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-left: auto;
  }

  .print-button-content {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    justify-content: center;
    line-height: 1;
  }

  @media (width <= 640px) {
    .preview-footer-tip,
    .zoom-percent {
      display: none;
    }
  }
</style>
