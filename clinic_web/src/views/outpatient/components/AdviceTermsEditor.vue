<template>
  <Teleport to="body">
    <div
      v-if="open && !editing"
      class="advice-terms-picker"
      :style="{
        top: position.top + 'px',
        left: position.left + 'px',
        width: position.width + 'px'
      }"
      @mousedown.prevent
      @click.stop
    >
      <ElScrollbar :max-height="Math.max(72, position.maxHeight - 32) + 'px'">
        <button
          v-for="(term, index) in terms"
          :key="index"
          type="button"
          class="advice-term"
          :title="term"
          @click="emit('select', term)"
          >{{ term }}</button
        >
        <div v-if="!terms.length" class="advice-terms-empty">暂无医嘱词条</div>
      </ElScrollbar>
      <div class="advice-terms-footer">
        <span class="advice-terms-hint">点击医嘱快速填入</span>
        <button type="button" class="advice-terms-modify" @click="openEditor">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path
              d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L8.5 18.79 4 20l1.21-4.5L16.862 4.487Z"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
          修改
        </button>
      </div>
    </div>
  </Teleport>
  <ElDialog
    v-model="editing"
    title="医嘱"
    width="min(520px, 94vw)"
    top="8vh"
    append-to-body
    class="advice-terms-dialog"
    :close-on-click-modal="false"
  >
    <ElScrollbar ref="scrollbar" max-height="calc(80dvh - 180px)">
      <VueDraggable
        v-model="draft"
        handle=".advice-drag-handle"
        :force-fallback="true"
        :fallback-on-body="true"
        :animation="150"
        class="advice-edit-list"
      >
        <div v-for="(row, index) in draft" :key="row.id" class="advice-edit-row">
          <button
            type="button"
            class="advice-drag-handle"
            :aria-label="`调整第${index + 1}条医嘱顺序`"
            title="拖动调整顺序，也可使用上下方向键"
            @keydown.up.prevent="move(index, -1)"
            @keydown.down.prevent="move(index, 1)"
            >⠿</button
          >
          <ElInput
            v-model="row.text"
            :aria-label="`第${index + 1}条医嘱`"
            placeholder="请输入医嘱内容"
            maxlength="500"
          />
          <ElButton
            text
            class="advice-delete"
            :aria-label="`删除第${index + 1}条医嘱`"
            title="删除"
            @click="draft.splice(index, 1)"
            ><ArtSvgIcon icon="ri:delete-bin-line"
          /></ElButton>
        </div>
      </VueDraggable>
      <ElEmpty v-if="!draft.length" description="暂无医嘱，点击新增添加" :image-size="48" />
    </ElScrollbar>
    <ElButton
      class="advice-add"
      type="primary"
      plain
      :disabled="draft.length >= 100"
      @click="addRow"
      ><ArtSvgIcon icon="ri:add-line" />新增</ElButton
    >
    <template #footer
      ><ElButton @click="editing = false">取消</ElButton
      ><ElButton type="primary" @click="save">保存</ElButton></template
    >
  </ElDialog>
</template>

<script setup lang="ts">
  import { nextTick, ref, watch } from 'vue'
  import { ElMessage, type ScrollbarInstance } from 'element-plus'
  import { VueDraggable } from 'vue-draggable-plus'

  const props = defineProps<{
    open: boolean
    position: { top: number; left: number; width: number; maxHeight: number }
    storageKey: string
    defaultTerms: string[]
  }>()
  const emit = defineEmits<{ select: [term: string]; close: [] }>()
  const terms = ref<string[]>([])
  const draft = ref<{ id: number; text: string }[]>([])
  const editing = ref(false)
  const scrollbar = ref<ScrollbarInstance>()
  let nextId = 0

  watch(
    () => props.storageKey,
    () => {
      editing.value = false
      try {
        const raw = localStorage.getItem(props.storageKey)
        const saved: unknown = raw === null ? null : JSON.parse(raw)
        terms.value =
          Array.isArray(saved) &&
          saved.length <= 100 &&
          saved.every((term) => typeof term === 'string' && term.length <= 500)
            ? saved
            : [...props.defaultTerms]
      } catch {
        terms.value = [...props.defaultTerms]
      }
    },
    { immediate: true }
  )

  function openEditor() {
    draft.value = terms.value.map((text) => ({ id: ++nextId, text }))
    editing.value = true
    emit('close')
  }
  async function addRow() {
    if (draft.value.length >= 100) return
    draft.value.push({ id: ++nextId, text: '' })
    await nextTick()
    scrollbar.value?.setScrollTop(scrollbar.value.wrapRef?.scrollHeight || 0)
  }
  function move(index: number, direction: number) {
    const target = index + direction
    if (target < 0 || target >= draft.value.length) return
    const rows = [...draft.value]
    const [row] = rows.splice(index, 1)
    rows.splice(target, 0, row)
    draft.value = rows
  }
  function save() {
    const updated = draft.value.map((row) => row.text.trim()).filter(Boolean)
    if (new Set(updated).size !== updated.length) {
      ElMessage.warning('有重复医嘱，请修改或删除后保存')
      return
    }
    try {
      localStorage.setItem(props.storageKey, JSON.stringify(updated))
      terms.value = updated
      editing.value = false
      ElMessage.success('医嘱词条已保存')
    } catch {
      ElMessage.error('保存失败，请检查浏览器存储空间后重试')
    }
  }
</script>

<style scoped lang="scss">
  .advice-terms-picker {
    position: fixed;
    z-index: 9999;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color);
    border-radius: 10px;
    box-shadow: var(--el-box-shadow-light);
  }
  .advice-term {
    display: block;
    width: 100%;
    padding: 7px 14px;
    overflow: hidden;
    text-align: left;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 13px;
    color: var(--el-text-color-primary);
    background: transparent;
    border: 0;
    cursor: pointer;
    &:hover,
    &:focus-visible {
      background: var(--el-color-primary-light-9);
      color: var(--el-color-primary);
    }
  }
  .advice-terms-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-height: 30px;
    padding: 3px 12px;
    background: var(--el-fill-color-lighter);
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .advice-terms-hint {
    font-size: 11px;
    color: var(--el-text-color-placeholder);
  }
  .advice-terms-modify {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 22px;
    padding: 0 8px;
    font-size: 12px;
    line-height: 1;
    border: 0;
    border-radius: 5px;
    color: var(--el-color-primary);
    background: transparent;
    cursor: pointer;
    &:hover,
    &:focus-visible {
      background: var(--el-color-primary-light-9);
    }
  }
  .advice-terms-empty {
    padding: 12px 14px;
    text-align: center;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>

<style lang="scss">
  .advice-terms-dialog {
    .el-dialog__body {
      padding: 16px 0 !important;
    }
    .el-dialog__header {
      padding-bottom: 16px;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
    .el-dialog__footer {
      padding-top: 12px;
      border-top: 1px solid var(--el-border-color-lighter);
    }
    .advice-edit-list {
      padding: 0 2px;
    }
    .advice-edit-row {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 14px;
    }
    .advice-drag-handle {
      flex: 0 0 20px;
      padding: 4px 0;
      color: var(--el-text-color-placeholder);
      border: 0;
      background: transparent;
      cursor: grab;
    }
    .advice-edit-row .el-input {
      flex: 1;
      min-width: 0;
    }
    .advice-delete {
      flex: 0 0 24px;
      min-width: 24px;
      padding: 4px;
      color: var(--el-text-color-secondary);
    }
    .advice-add {
      margin: 2px 0 0 4px;
    }
  }
</style>
