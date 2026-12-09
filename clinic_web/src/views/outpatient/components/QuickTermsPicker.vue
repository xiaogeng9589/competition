<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="quick-terms-floating-panel"
      :class="{ 'is-editing': editing }"
      :style="{
        top: position.top + 'px',
        left: position.left + 'px',
        width: position.width + 'px'
      }"
      @mousedown="keepFieldFocus"
      @click.stop
    >
      <ElScrollbar
        v-if="groups.length || editing"
        :max-height="Math.max(64, position.maxHeight - 32) + 'px'"
      >
        <div class="quick-terms-content">
          <div v-for="(group, groupIndex) in groups" :key="group.label" class="term-group">
            <div class="group-label">{{ group.label }}</div>
            <div class="group-content">
              <VueDraggable
                v-model="group.terms"
                :disabled="!editing"
                draggable=".term-item"
                :animation="150"
                :force-fallback="true"
                :fallback-on-body="true"
                :fallback-tolerance="4"
                filter=".term-delete,.term-inline-add,.term-add"
                :prevent-on-filter="false"
                class="term-items"
              >
                <div v-for="(term, termIndex) in group.terms" :key="term" class="term-item">
                  <button
                    type="button"
                    class="term-text"
                    :title="editing ? '拖动调整顺序，也可使用上下方向键' : term"
                    @click="!editing && emit('select', term, groupIndex)"
                    @keydown.up.prevent="editing && moveTerm(groupIndex, termIndex, -1)"
                    @keydown.down.prevent="editing && moveTerm(groupIndex, termIndex, 1)"
                    >{{ term }}</button
                  >
                  <button
                    v-if="editing"
                    type="button"
                    class="term-delete"
                    :aria-label="`删除${term}`"
                    title="删除"
                    @click.stop="group.terms.splice(termIndex, 1)"
                    ><svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path
                        d="m6 6 12 12M6 18 18 6"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                      /></svg
                  ></button>
                </div>
                <div v-if="editing && addingGroup === groupIndex" class="term-inline-add">
                  <div class="term-inline-field">
                    <span class="term-inline-sizer" aria-hidden="true">{{
                      newTerm || '输入词条'
                    }}</span>
                    <input
                      ref="newTermInput"
                      v-model="newTerm"
                      type="text"
                      class="term-inline-input"
                      maxlength="100"
                      placeholder="输入词条"
                      aria-label="新词条"
                      @keydown.enter.prevent="commitInlineTerm(true)"
                      @keydown.esc.stop.prevent="cancelAdding"
                      @blur="handleInlineBlur"
                    />
                  </div>
                  <button
                    v-if="newTerm.trim()"
                    type="button"
                    class="term-inline-btn is-confirm"
                    aria-label="确认添加"
                    title="回车添加"
                    @mousedown.prevent
                    @click="commitInlineTerm(true)"
                  >
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path
                        d="m5 12 5 5L20 7"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                    </svg>
                  </button>
                  <button
                    type="button"
                    class="term-inline-btn is-cancel"
                    aria-label="取消添加"
                    title="取消 (Esc)"
                    @mousedown.prevent
                    @click="cancelAdding"
                  >
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path
                        d="m6 6 12 12M6 18 18 6"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                      />
                    </svg>
                  </button>
                </div>
                <button
                  v-else-if="editing"
                  type="button"
                  class="term-add"
                  :aria-label="`为${group.label}添加词条`"
                  title="添加词条"
                  @click="startAdding(groupIndex)"
                  ><svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path
                      d="M12 5v14M5 12h14"
                      stroke="currentColor"
                      stroke-width="2"
                      stroke-linecap="round"
                    /></svg
                ></button>
              </VueDraggable>
            </div>
          </div>
        </div>
      </ElScrollbar>
      <div v-if="!groups.length && !editing" class="quick-terms-empty-bar">
        <span class="quick-terms-empty-text">暂无快捷词条</span>
        <button type="button" class="terms-modify" @click="startEditing">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path
              d="M12 5v14M5 12h14"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
            />
          </svg>
          添加词条
        </button>
      </div>
      <div v-else class="terms-footer">
        <template v-if="editing">
          <span class="edit-hint">拖动词条可调整顺序</span>
          <div class="footer-actions">
            <ElButton text size="small" @click="cancelEditing">取消</ElButton>
            <ElButton type="primary" text size="small" @click="save">完成</ElButton>
          </div>
        </template>
        <template v-else>
          <span class="edit-hint">点击词条快速填入</span>
          <button type="button" class="terms-modify" @click="startEditing">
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
        </template>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
  import { nextTick, ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import { VueDraggable } from 'vue-draggable-plus'
  import type { QuickTermGroup } from '../config/medicalQuickTerms'

  const props = defineProps<{
    open: boolean
    position: { top: number; left: number; width: number; maxHeight: number }
    storageKey: string
    defaultGroups: QuickTermGroup[]
  }>()
  const emit = defineEmits<{ select: [term: string, groupIndex: number] }>()
  const groups = ref<QuickTermGroup[]>([])
  const editing = ref(false)
  const addingGroup = ref<number | null>(null)
  const newTerm = ref('')
  const newTermInput = ref<HTMLInputElement[] | HTMLInputElement | null>(null)
  const cloneGroups = (source: QuickTermGroup[]) =>
    source.map((group) => ({ label: group.label, terms: [...group.terms] }))

  function load() {
    const defaults = cloneGroups(props.defaultGroups)
    try {
      const raw = localStorage.getItem(props.storageKey)
      const saved: unknown = raw === null ? null : JSON.parse(raw)
      if (
        Array.isArray(saved) &&
        ((defaults.length === 0 && saved.length > 0) || saved.length === defaults.length) &&
        saved.every(
          (group, index) =>
            group &&
            typeof group.label === 'string' &&
            (defaults.length === 0 || group.label === defaults[index].label) &&
            Array.isArray(group.terms) &&
            group.terms.length <= 200 &&
            group.terms.every(
              (term: unknown) =>
                typeof term === 'string' && term.trim().length > 0 && term.length <= 100
            ) &&
            new Set(group.terms).size === group.terms.length
        )
      ) {
        groups.value = cloneGroups(saved)
        return
      }
    } catch {
      // 无效或不可用的本机存储不影响使用默认词条。
    }
    groups.value = defaults
  }
  function cancelAdding() {
    addingGroup.value = null
    newTerm.value = ''
  }
  function cancelEditing() {
    editing.value = false
    cancelAdding()
    load()
  }
  watch([() => props.storageKey, () => props.open], cancelEditing, { immediate: true })

  async function startEditing() {
    editing.value = true
    if (!groups.value.length) {
      groups.value = [{ label: '常用词条', terms: [] }]
      await startAdding(0)
    }
  }
  function focusInlineInput() {
    const target = Array.isArray(newTermInput.value) ? newTermInput.value[0] : newTermInput.value
    target?.focus()
  }
  async function startAdding(index: number) {
    addingGroup.value = index
    newTerm.value = ''
    await nextTick()
    focusInlineInput()
  }
  function addTerm(keepOpen = false) {
    if (addingGroup.value === null) return false
    const term = newTerm.value.trim()
    if (!term) {
      ElMessage.warning('请输入词条内容')
      return false
    }
    const group = groups.value[addingGroup.value]
    if (group.terms.includes(term)) {
      ElMessage.warning('本组已有相同词条')
      return false
    }
    if (group.terms.length >= 200) {
      ElMessage.warning('每组最多添加200个词条')
      return false
    }
    group.terms.push(term)
    if (keepOpen) {
      newTerm.value = ''
      nextTick(focusInlineInput)
    } else {
      cancelAdding()
    }
    return true
  }
  function commitInlineTerm(keepOpen = false) {
    if (!newTerm.value.trim()) {
      cancelAdding()
      return
    }
    addTerm(keepOpen)
  }
  function handleInlineBlur() {
    if (addingGroup.value === null) return
    if (newTerm.value.trim()) {
      addTerm(false)
    } else {
      cancelAdding()
    }
  }
  function moveTerm(groupIndex: number, index: number, direction: number) {
    const terms = groups.value[groupIndex].terms
    const target = index + direction
    if (target < 0 || target >= terms.length) return
    const [term] = terms.splice(index, 1)
    terms.splice(target, 0, term)
  }
  function save() {
    if (addingGroup.value !== null && newTerm.value.trim() && !addTerm()) return
    try {
      localStorage.setItem(props.storageKey, JSON.stringify(groups.value))
      editing.value = false
      cancelAdding()
      ElMessage.success('词条已保存')
    } catch {
      ElMessage.error('保存失败，请检查浏览器存储空间后重试')
    }
  }
  function keepFieldFocus(event: MouseEvent) {
    if (!editing.value) event.preventDefault()
  }
</script>

<style scoped lang="scss">
  .quick-terms-floating-panel {
    position: fixed;
    z-index: 9999;
    overflow: hidden;
    background: var(--el-bg-color-overlay);
    border: 1px solid var(--el-border-color);
    border-radius: 10px;
    box-shadow: var(--el-box-shadow-light);
  }
  .quick-terms-content {
    padding: 8px 12px;
  }
  .term-group {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr);
    align-items: start;
    gap: 8px;
    margin-bottom: 5px;
    padding-bottom: 5px;
    border-bottom: 1px dashed var(--el-border-color-lighter);
    &:last-child {
      margin-bottom: 0;
      padding-bottom: 0;
      border-bottom: none;
    }
  }
  .group-label {
    font-size: 12px;
    font-weight: 600;
    line-height: 24px;
    color: var(--el-text-color-secondary);
  }
  .group-content {
    min-width: 0;
  }
  .term-items {
    display: flex;
    flex-wrap: wrap;
    gap: 2px 6px;
    min-height: 24px;
  }
  .term-item {
    position: relative;
    max-width: 100%;
  }
  .term-text {
    display: block;
    max-width: 100%;
    padding: 1px 6px;
    text-align: left;
    overflow-wrap: anywhere;
    font-size: 13px;
    line-height: 22px;
    color: var(--el-text-color-regular);
    background: transparent;
    border: 0;
    border-radius: 5px;
    cursor: pointer;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;
    &:hover,
    &:focus-visible {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }
  }
  .is-editing {
    .term-items {
      gap: 10px;
      padding-top: 5px;
    }
    .term-item {
      padding: 2px 10px;
      background: var(--el-bg-color);
      border: 1px solid var(--el-border-color);
      border-radius: 4px;
      cursor: grab;
    }
    .term-text {
      cursor: grab;
      user-select: none;
    }
  }
  .term-delete {
    position: absolute;
    top: -7px;
    right: -7px;
    display: grid;
    place-items: center;
    width: 16px;
    height: 16px;
    padding: 0;
    font-size: 13px;
    line-height: 1;
    color: var(--el-color-danger);
    background: var(--el-bg-color);
    border: 1px solid var(--el-color-danger-light-5);
    border-radius: 50%;
    cursor: pointer;
    &:hover {
      color: var(--el-color-white);
      background: var(--el-color-danger);
    }
  }
  .term-add {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 32px;
    height: 28px;
    padding: 0;
    line-height: 1;
    color: var(--el-color-primary);
    background: var(--el-bg-color);
    border: 1px dashed var(--el-color-primary-light-5);
    border-radius: 4px;
    cursor: pointer;
  }
  .term-inline-add {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    height: 28px;
    padding: 0 5px 0 8px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-color-primary);
    border-radius: 4px;
    box-shadow: 0 0 0 2px var(--el-color-primary-light-9);
    max-width: 240px;
  }
  .term-inline-field {
    position: relative;
    display: inline-grid;
    align-items: center;
    min-width: 64px;
    max-width: 184px;
  }
  .term-inline-sizer,
  .term-inline-input {
    grid-area: 1 / 1;
    font-family: inherit;
    font-size: 13px;
    line-height: 22px;
    padding: 0;
  }
  .term-inline-sizer {
    visibility: hidden;
    white-space: pre;
    overflow: hidden;
  }
  .term-inline-input {
    width: 100%;
    min-width: 0;
    color: var(--el-text-color-primary);
    background: transparent;
    border: 0;
    outline: none;
    &::placeholder {
      color: var(--el-text-color-placeholder);
      font-size: 12px;
    }
  }
  .term-inline-btn {
    display: inline-grid;
    flex-shrink: 0;
    place-items: center;
    width: 18px;
    height: 18px;
    padding: 0;
    border: 0;
    border-radius: 3px;
    background: transparent;
    cursor: pointer;
    &.is-confirm {
      color: var(--el-color-primary);
      &:hover {
        background: var(--el-color-primary-light-9);
      }
    }
    &.is-cancel {
      color: var(--el-text-color-placeholder);
      &:hover {
        color: var(--el-text-color-regular);
        background: var(--el-fill-color-light);
      }
    }
  }
  .quick-terms-empty-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 36px;
    padding: 4px 12px;
  }
  .quick-terms-empty-text {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .terms-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-height: 30px;
    padding: 3px 12px;
    background: var(--el-fill-color-lighter);
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .footer-actions {
    display: inline-flex;
    align-items: center;
    gap: 2px;
  }
  .edit-hint {
    font-size: 11px;
    color: var(--el-text-color-placeholder);
  }
  .terms-modify {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 22px;
    padding: 0 8px;
    font-size: 12px;
    line-height: 1;
    color: var(--el-color-primary);
    background: transparent;
    border: 0;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.15s ease;
    &:hover,
    &:focus-visible {
      background: var(--el-color-primary-light-9);
    }
  }
</style>
