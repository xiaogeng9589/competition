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
      <ElScrollbar :max-height="Math.max(64, position.maxHeight - 42) + 'px'">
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
                filter=".term-delete"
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
                <button
                  v-if="editing && addingGroup !== groupIndex"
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
              <form
                v-if="editing && addingGroup === groupIndex"
                class="term-add-form"
                @submit.prevent="addTerm"
              >
                <ElInput
                  ref="newTermInput"
                  v-model="newTerm"
                  size="small"
                  maxlength="100"
                  placeholder="输入词条，回车添加"
                  aria-label="新词条"
                  @keydown.esc.stop="cancelAdding"
                />
                <ElButton size="small" type="primary" native-type="submit">添加</ElButton>
                <ElButton size="small" @click="cancelAdding">取消</ElButton>
              </form>
            </div>
          </div>
          <div v-if="!groups.length" class="quick-terms-empty">暂无快捷词条</div>
        </div>
      </ElScrollbar>
      <div class="terms-footer">
        <template v-if="editing">
          <span class="edit-hint">拖动词条调整顺序</span>
          <ElButton text size="small" @click="cancelEditing">取消</ElButton>
          <ElButton type="primary" text size="small" @click="save">完成</ElButton>
        </template>
        <button v-else type="button" class="terms-modify" @click="editing = true">修改</button>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
  import { nextTick, ref, watch } from 'vue'
  import { ElMessage, type InputInstance } from 'element-plus'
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
  const newTermInput = ref<InputInstance[]>()
  const cloneGroups = (source: QuickTermGroup[]) =>
    source.map((group) => ({ label: group.label, terms: [...group.terms] }))

  function load() {
    const defaults = cloneGroups(props.defaultGroups)
    try {
      const raw = localStorage.getItem(props.storageKey)
      const saved: unknown = raw === null ? null : JSON.parse(raw)
      if (
        Array.isArray(saved) &&
        saved.length === defaults.length &&
        saved.every(
          (group, index) =>
            group &&
            group.label === defaults[index].label &&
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

  async function startAdding(index: number) {
    addingGroup.value = index
    newTerm.value = ''
    await nextTick()
    newTermInput.value?.[0]?.focus()
  }
  function addTerm() {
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
    cancelAdding()
    return true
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
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color);
    border-radius: 12px;
    box-shadow: var(--el-box-shadow-light);
  }
  .quick-terms-content {
    padding: 10px 14px;
  }
  .term-group {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr);
    align-items: start;
    gap: 10px;
    margin-bottom: 6px;
    padding-bottom: 6px;
    border-bottom: 1px dashed var(--el-border-color-lighter);
    &:last-child {
      margin-bottom: 0;
      border-bottom: none;
    }
  }
  .group-label {
    font-size: 13px;
    font-weight: 600;
    line-height: 22px;
    color: var(--el-text-color-primary);
  }
  .group-content {
    min-width: 0;
  }
  .term-items {
    display: flex;
    flex-wrap: wrap;
    gap: 3px 14px;
    min-height: 22px;
  }
  .term-item {
    position: relative;
    max-width: 100%;
  }
  .term-text {
    display: block;
    max-width: 100%;
    padding: 0;
    text-align: left;
    overflow-wrap: anywhere;
    font-size: 13px;
    line-height: 22px;
    color: var(--el-text-color-regular);
    background: transparent;
    border: 0;
    cursor: pointer;
    &:hover,
    &:focus-visible {
      color: var(--el-color-primary);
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
  .term-add-form {
    display: flex;
    gap: 6px;
    margin-top: 8px;
    .el-input {
      flex: 1;
      min-width: 0;
    }
    .el-button + .el-button {
      margin-left: 0;
    }
  }
  .terms-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    min-height: 40px;
    padding: 0 14px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .edit-hint {
    flex: 1;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .terms-modify {
    width: 100%;
    height: 40px;
    padding: 0;
    color: var(--el-color-primary);
    background: transparent;
    border: 0;
    cursor: pointer;
  }
  .quick-terms-empty {
    text-align: center;
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }
</style>
