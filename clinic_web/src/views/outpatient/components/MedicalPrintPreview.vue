<template>
  <ElDialog
    v-model="visible"
    title="病历打印预览"
    width="min(520px, 94vw)"
    class="compact-medical-print-dialog"
    :show-close="false"
    append-to-body
    destroy-on-close
    align-center
  >
    <ElScrollbar
      max-height="min(72vh, calc(100dvh - 150px))"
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
            title="门诊病历预览"
            sandbox="allow-same-origin allow-modals"
            :srcdoc="document"
            :style="{ height: `${frameHeight}px`, transform: `scale(${scale})` }"
            @load="onFrameLoad"
          />
        </div>
      </div>
    </ElScrollbar>
    <template #footer>
      <ElButton @click="visible = false">关闭</ElButton>
      <ElButton type="primary" :disabled="!ready" @click="print"
        ><span class="print-button-content"
          ><ArtSvgIcon icon="ri:printer-line" /><span>打印</span></span
        ></ElButton
      >
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { useResizeObserver, useWindowSize } from '@vueuse/core'
  import { ElMessage } from 'element-plus'
  const visible = defineModel<boolean>({ required: true })
  const props = defineProps<{ document: string }>()
  const frame = ref<HTMLIFrameElement>()
  const frameHeight = ref(1123)
  const ready = ref(false)
  const stage = ref<HTMLElement>()
  const paperWidth = (210 * 96) / 25.4
  const paperHeight = (297 * 96) / 25.4
  const { height: viewportHeight } = useWindowSize()
  const stageWidth = ref(464)
  const scale = computed(() =>
    Math.min(
      1,
      stageWidth.value / paperWidth,
      Math.max(100, Math.min(viewportHeight.value * 0.72, viewportHeight.value - 150) - 26) /
        paperHeight
    )
  )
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
  :global(.compact-medical-print-dialog .el-dialog__header) {
    display: none;
  }
  .preview-scroll {
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }
  .preview-stage {
    width: 100%;
    padding: 12px;
    box-sizing: border-box;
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
    box-shadow: var(--el-box-shadow-light);
    transform-origin: top left;
  }
  .print-button-content {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    justify-content: center;
    line-height: 1;
  }
</style>
