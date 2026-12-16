<template>
  <ElDialog
    v-model="dialogVisible"
    :show-close="false"
    width="min(920px, 94vw)"
    align-center
    append-to-body
    class="prescription-template-dialog"
  >
    <div class="tpl-picker-shell" @keydown="handleShellKeydown">
      <!-- 顶部搜索 + 4 分类 Tab + 关闭 -->
      <header class="tpl-picker-header">
        <div class="tpl-search-box">
          <ElInput
            ref="searchInputRef"
            v-model="keyword"
            placeholder="搜索"
            clearable
            size="small"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
        </div>
        <span class="tpl-header-divider" aria-hidden="true" />
        <nav class="tpl-scope-tabs" role="tablist" aria-label="处方模板分类">
          <button
            v-for="tab in scopeTabsWithCount"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="activeScope === tab.key"
            class="tpl-scope-tab"
            :class="{ active: activeScope === tab.key }"
            @click="switchScope(tab.key)"
          >
            <span>{{ tab.label }}({{ tab.count }})</span>
          </button>
        </nav>
        <button
          type="button"
          class="tpl-close-btn"
          aria-label="关闭"
          @click="dialogVisible = false"
        >
          <ArtSvgIcon icon="ri:close-line" />
        </button>
      </header>

      <!-- 三栏主体：目录列 + 模板列 + 右侧预览与操作 -->
      <div class="tpl-picker-body">
        <!-- 左栏：目录 -->
        <aside class="tpl-folder-pane">
          <ElScrollbar class="tpl-pane-scroll">
            <div class="tpl-pane-list">
              <button
                v-for="folder in visibleFolders"
                :key="folder.id"
                type="button"
                class="tpl-folder-row"
                :class="{ active: activeFolderId === folder.id }"
                @click="selectFolder(folder.id)"
              >
                <span>{{ folder.name }}</span>
              </button>
              <div v-if="!visibleFolders.length" class="tpl-pane-empty">无匹配目录</div>
            </div>
          </ElScrollbar>
        </aside>

        <!-- 中栏：模板名称 -->
        <aside class="tpl-list-pane">
          <ElScrollbar class="tpl-pane-scroll">
            <div class="tpl-pane-list">
              <button
                v-for="tpl in visibleTemplates"
                :key="tpl.id"
                type="button"
                class="tpl-name-row"
                :class="{ active: selectedTemplate?.id === tpl.id }"
                @click="selectedTemplateId = tpl.id"
                @dblclick="applySelected"
              >
                <span :title="tpl.name">{{ tpl.name }}</span>
              </button>
              <div v-if="!visibleTemplates.length" class="tpl-pane-empty">暂无模板</div>
            </div>
          </ElScrollbar>
        </aside>

        <!-- 右栏：模板内容预览 + 底部操作栏 -->
        <section class="tpl-preview-pane">
          <ElScrollbar v-if="selectedTemplate" class="tpl-preview-scroll">
            <div class="tpl-preview-content">
              <!-- 主治 / 适用疾病（功用） / 加减 -->
              <div class="tpl-preview-meta">
                <p>
                  <span>主治：</span>{{ selectedTemplate.indication || '- -' }}
                </p>
                <p>
                  <span>{{
                    selectedTemplate.medicineSystem === 'tcm' ? '功用：' : '适用疾病：'
                  }}</span
                  >{{ selectedTemplate.applicableDisease || '- -' }}
                </p>
                <p>
                  <span>加减：</span>{{ selectedTemplate.modification || '- -' }}
                </p>
              </div>

              <div class="tpl-preview-divider" />

              <!-- 处方明细分组预览 -->
              <div class="tpl-preview-groups">
                <!-- 成药 / 输注 / 外治 -->
                <div
                  v-for="group in nonHerbalGroups"
                  :key="group.key"
                  class="tpl-drug-group"
                >
                  <div class="tpl-group-title">{{ group.title }}</div>
                  <div class="tpl-drug-rows">
                    <div
                      v-for="(item, idx) in group.items"
                      :key="`${group.key}-${idx}`"
                      class="tpl-drug-line"
                    >
                      <strong class="tpl-drug-name">{{ item.drugName }}</strong>
                      <span v-if="item.spec" class="tpl-drug-spec">{{ item.spec }}</span>
                      <span v-if="item.usage" class="tpl-drug-meta">{{ item.usage }}</span>
                      <span v-if="formatLineDoseFreq(item)" class="tpl-drug-meta">
                        {{ formatLineDoseFreq(item) }}
                      </span>
                      <span v-if="item.quantity" class="tpl-drug-qty">
                        {{ item.quantity }}{{ item.unit || '盒' }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- 中药处方（四列网格 + 煎服法） -->
                <div v-if="herbalPreviewItems.length" class="tpl-herb-group">
                  <div v-if="nonHerbalGroups.length" class="tpl-group-title">中药处方</div>
                  <div class="tpl-herb-grid">
                    <div
                      v-for="(herbItem, idx) in herbalPreviewItems"
                      :key="`herb-${idx}`"
                      class="tpl-herb-cell"
                    >
                      <strong class="tpl-herb-name">{{ herbItem.drugName }}</strong>
                      <span class="tpl-herb-qty">
                        {{ herbItem.quantity }}{{ herbItem.unit || 'g' }}
                      </span>
                      <em v-if="herbItem.remark" class="tpl-herb-note">{{ herbItem.remark }}</em>
                    </div>
                  </div>
                  <div class="tpl-herb-regimen">
                    <span>{{ selectedTemplate.herbalRegimen?.usage || '煎服' }}</span>
                    <span>
                      {{
                        `1日${selectedTemplate.herbalRegimen?.dailyDoses || 1}剂 · ${selectedTemplate.herbalRegimen?.frequency || '1日2次'}`
                      }}{{
                        selectedTemplate.herbalRegimen?.usage !== '外用'
                          ? ` · 每次${selectedTemplate.herbalRegimen?.volume || 200}ml`
                          : ''
                      }}
                    </span>
                    <span>共{{ selectedTemplate.herbalRegimen?.doses || 1 }}剂</span>
                  </div>
                </div>

                <!-- 诊疗项目 -->
                <div v-if="selectedTemplate.services?.length" class="tpl-drug-group">
                  <div class="tpl-group-title">诊疗项目</div>
                  <div class="tpl-drug-rows">
                    <div
                      v-for="(svc, idx) in selectedTemplate.services"
                      :key="`svc-${idx}`"
                      class="tpl-drug-line"
                    >
                      <strong class="tpl-drug-name">{{ svc.name }}</strong>
                      <span class="tpl-drug-meta">{{ svc.frequency || '1日1次' }}</span>
                      <span class="tpl-drug-qty">{{ svc.quantity }}{{ svc.unit || '次' }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </ElScrollbar>

          <div v-else class="tpl-preview-empty">
            <ElEmpty
              :description="
                isEditableScope ? '该目录下暂无处方模板，可点击左下角新建' : '暂无匹配的处方模板'
              "
              :image-size="56"
            />
          </div>

          <!-- 底部操作栏 -->
          <footer class="tpl-preview-footer">
            <div class="tpl-footer-left">
              <ElButton
                v-if="isEditableScope"
                plain
                class="tpl-create-btn"
                @click="openEditor(true)"
              >
                <ArtSvgIcon icon="ri:add-line" />
                <span>新建处方</span>
              </ElButton>
              <span v-else class="tpl-source-text">
                来源：{{ selectedTemplate?.source || '临床经典方库' }}
              </span>
            </div>

            <div class="tpl-footer-right">
              <ElButton
                v-if="isEditableScope && selectedTemplate"
                plain
                class="tpl-edit-btn"
                @click="openEditor(false)"
              >
                修改模板
              </ElButton>
              <ElButton
                type="primary"
                class="tpl-use-btn"
                :disabled="!selectedTemplate"
                :loading="Boolean(selectedTemplate && applyingId === selectedTemplate.id)"
                @click="applySelected"
              >
                使用 Enter
              </ElButton>
            </div>
          </footer>
        </section>
      </div>
    </div>

    <!-- 独立编辑处方模板弹窗 -->
    <PrescriptionTemplateEditorDialog
      v-model:visible="editorVisible"
      :editor-component="editorComponent"
      :scope="editorScope"
      :store="editorScope === 'personal' ? personalStore : clinicStore"
      :initial-folder-id="activeFolderId"
      :initial-template-id="editorInitialTemplateId"
      :create-mode="editorCreateMode"
      :current-items="currentItems"
      :current-services="currentServices"
      :current-regimen="currentRegimen"
      @update:store="handleEditorStoreUpdate"
      @saved="handleTemplateSaved"
    />
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch, type Component } from 'vue'
  import {
    CLASSIC_FOLDERS,
    CLASSIC_PRESCRIPTION_TEMPLATES,
    TEMPLATE_SCOPE_TABS,
    VERIFIED_FOLDERS,
    VERIFIED_PRESCRIPTION_TEMPLATES,
    type EditableTemplateScope,
    type PrescriptionTemplateRecord,
    type ScopeTemplateStore,
    type TemplateDrugSpec,
    type TemplateFolder,
    type TemplateScope
  } from '../config/prescriptionTemplates'
  import type { HerbalRegimen, PrescriptionLine, PrescriptionService } from './prescriptionTypes'
  import PrescriptionTemplateEditorDialog from './PrescriptionTemplateEditorDialog.vue'

  const props = defineProps<{
    visible: boolean
    editorComponent?: Component
    personalStore: ScopeTemplateStore
    clinicStore: ScopeTemplateStore
    currentItems: PrescriptionLine[]
    currentServices: PrescriptionService[]
    currentRegimen: HerbalRegimen
    applyingId?: string | null
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    'update:personalStore': [store: ScopeTemplateStore]
    'update:clinicStore': [store: ScopeTemplateStore]
    apply: [template: PrescriptionTemplateRecord]
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (val: boolean) => emit('update:visible', val)
  })

  const keyword = ref('')
  const activeScope = ref<TemplateScope>('personal')
  const activeFolderId = ref('')
  const selectedTemplateId = ref('')

  // 编辑器弹窗状态
  const editorVisible = ref(false)
  const editorScope = ref<EditableTemplateScope>('personal')
  const editorCreateMode = ref(false)
  const editorInitialTemplateId = ref<string | null>(null)

  const scopeDataMap = computed<Record<TemplateScope, ScopeTemplateStore>>(() => ({
    personal: props.personalStore,
    clinic: props.clinicStore,
    classic: {
      folders: CLASSIC_FOLDERS,
      templates: CLASSIC_PRESCRIPTION_TEMPLATES
    },
    verified: {
      folders: VERIFIED_FOLDERS,
      templates: VERIFIED_PRESCRIPTION_TEMPLATES
    }
  }))

  const scopeTabsWithCount = computed(() =>
    TEMPLATE_SCOPE_TABS.map((tab) => ({
      ...tab,
      count: scopeDataMap.value[tab.key].templates.length
    }))
  )

  const isEditableScope = computed(
    () => activeScope.value === 'personal' || activeScope.value === 'clinic'
  )

  const activeScopeStore = computed(() => scopeDataMap.value[activeScope.value])

  function matchesKeyword(tpl: PrescriptionTemplateRecord, kw: string): boolean {
    if (!kw) return true
    return (
      tpl.name.toLowerCase().includes(kw) ||
      tpl.indication.toLowerCase().includes(kw) ||
      tpl.applicableDisease.toLowerCase().includes(kw) ||
      tpl.modification.toLowerCase().includes(kw) ||
      tpl.items.some((item) => item.drugName.toLowerCase().includes(kw)) ||
      (tpl.services || []).some((svc) => svc.name.toLowerCase().includes(kw))
    )
  }

  const visibleFolders = computed<TemplateFolder[]>(() => {
    const kw = keyword.value.trim().toLowerCase()
    const { folders, templates } = activeScopeStore.value
    if (!kw) return folders
    const matchedFolderIds = new Set(
      templates.filter((tpl) => matchesKeyword(tpl, kw)).map((tpl) => tpl.folderId)
    )
    return folders.filter(
      (f) => matchedFolderIds.has(f.id) || f.name.toLowerCase().includes(kw)
    )
  })

  const visibleTemplates = computed<PrescriptionTemplateRecord[]>(() => {
    const kw = keyword.value.trim().toLowerCase()
    const { folders, templates } = activeScopeStore.value
    const activeFolder = folders.find((f) => f.id === activeFolderId.value)
    const folderMatchedByName = Boolean(kw && activeFolder?.name.toLowerCase().includes(kw))
    return templates.filter((tpl) => {
      if (tpl.folderId !== activeFolderId.value) return false
      if (!kw || folderMatchedByName) return true
      return matchesKeyword(tpl, kw)
    })
  })

  const selectedTemplate = computed<PrescriptionTemplateRecord | null>(() => {
    const list = visibleTemplates.value
    if (!list.length) return null
    return list.find((tpl) => tpl.id === selectedTemplateId.value) || list[0]
  })

  const nonHerbalGroups = computed(() => {
    const tpl = selectedTemplate.value
    if (!tpl) return []
    const kinds: Array<{ key: 'western' | 'infusion' | 'external'; title: string }> = [
      { key: 'western', title: '成药处方' },
      { key: 'infusion', title: '输注处方' },
      { key: 'external', title: '外治处方' }
    ]
    return kinds
      .map((k) => ({
        ...k,
        items: tpl.items.filter((item) => item.kind === k.key)
      }))
      .filter((g) => g.items.length > 0)
  })

  const herbalPreviewItems = computed(() =>
    (selectedTemplate.value?.items || []).filter((item) => item.kind === 'herbal')
  )

  function ensureValidSelection() {
    const folders = visibleFolders.value
    if (!folders.some((f) => f.id === activeFolderId.value)) {
      activeFolderId.value = folders[0]?.id || ''
    }
    const list = visibleTemplates.value
    if (!list.some((t) => t.id === selectedTemplateId.value)) {
      selectedTemplateId.value = list[0]?.id || ''
    }
  }

  watch(
    () => props.visible,
    (open) => {
      if (!open) return
      keyword.value = ''
      ensureValidSelection()
    }
  )

  watch([activeScope, keyword, visibleFolders, visibleTemplates], ensureValidSelection, {
    immediate: true
  })

  function switchScope(scope: TemplateScope) {
    activeScope.value = scope
    const firstFolder = scopeDataMap.value[scope].folders[0]
    activeFolderId.value = firstFolder?.id || ''
    ensureValidSelection()
  }

  function selectFolder(folderId: string) {
    activeFolderId.value = folderId
    const first = visibleTemplates.value[0]
    selectedTemplateId.value = first?.id || ''
  }

  function formatLineDoseFreq(item: TemplateDrugSpec): string {
    const dose =
      item.dosage !== undefined && item.dosage !== ''
        ? `${item.dosage}${item.dosageUnit || ''}`
        : ''
    const freq = item.frequency || ''
    if (dose && freq) return `${dose}*${freq}`
    return dose || freq
  }

  function applySelected() {
    if (!selectedTemplate.value || props.applyingId) return
    emit('apply', selectedTemplate.value)
  }

  function handleShellKeydown(event: KeyboardEvent) {
    if (editorVisible.value) return
    const target = event.target as HTMLElement | null
    const isInput = target?.tagName === 'INPUT' || target?.tagName === 'TEXTAREA'

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      const list = visibleTemplates.value
      if (!list.length) return
      event.preventDefault()
      const idx = list.findIndex((t) => t.id === selectedTemplate.value?.id)
      const delta = event.key === 'ArrowDown' ? 1 : -1
      const nextIndex = (idx + delta + list.length) % list.length
      selectedTemplateId.value = list[nextIndex].id
      return
    }

    if (event.key === 'Enter' && !isInput) {
      event.preventDefault()
      applySelected()
    }
  }

  function openEditor(createMode: boolean) {
    if (!isEditableScope.value) return
    editorScope.value = activeScope.value as EditableTemplateScope
    editorCreateMode.value = createMode
    editorInitialTemplateId.value = createMode ? null : selectedTemplate.value?.id || null
    editorVisible.value = true
  }

  function handleEditorStoreUpdate(nextStore: ScopeTemplateStore) {
    if (editorScope.value === 'personal') {
      emit('update:personalStore', nextStore)
    } else {
      emit('update:clinicStore', nextStore)
    }
  }

  function handleTemplateSaved(saved: PrescriptionTemplateRecord) {
    activeScope.value = saved.scope
    activeFolderId.value = saved.folderId
    selectedTemplateId.value = saved.id
  }
</script>

<style scoped lang="scss">
  .tpl-picker-shell {
    display: flex;
    flex-direction: column;
    height: min(500px, 76vh);
    min-height: 430px;
    background: var(--el-bg-color);
    outline: none;
  }

  /* 顶部栏 */
  .tpl-picker-header {
    display: flex;
    flex-shrink: 0;
    gap: 14px;
    align-items: center;
    height: 48px;
    padding: 0 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .tpl-search-box {
    flex-shrink: 0;
    width: 112px;

    :deep(.el-input__wrapper) {
      border-radius: 6px;
    }
  }

  .tpl-header-divider {
    flex-shrink: 0;
    width: 1px;
    height: 16px;
    background: var(--el-border-color-lighter);
  }

  .tpl-scope-tabs {
    display: flex;
    flex: 1;
    gap: 24px;
    align-items: stretch;
    min-width: 0;
    height: 100%;
    overflow-x: auto;
  }

  .tpl-scope-tab {
    position: relative;
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    height: 100%;
    padding: 0 2px;
    font-size: 14px;
    font-weight: 400;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    transition: color 0.16s ease;

    &:hover {
      color: var(--el-text-color-primary);
    }

    &.active {
      font-weight: 600;
      color: var(--el-text-color-primary);

      &::after {
        position: absolute;
        right: 0;
        bottom: 0;
        left: 0;
        width: 24px;
        height: 3px;
        margin: 0 auto;
        content: '';
        background: var(--el-color-primary);
        border-radius: 999px;
      }
    }
  }

  .tpl-close-btn {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    font-size: 16px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 0;
    border-radius: 6px;
    transition:
      background-color 0.16s ease,
      color 0.16s ease;

    &:hover {
      color: var(--el-text-color-primary);
      background: var(--el-fill-color);
    }
  }

  /* 三栏主体 */
  .tpl-picker-body {
    display: flex;
    flex: 1;
    min-height: 0;
  }

  .tpl-folder-pane,
  .tpl-list-pane {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    min-height: 0;
    border-right: 1px solid var(--el-border-color-lighter);
  }

  .tpl-folder-pane {
    width: 132px;
  }

  .tpl-list-pane {
    width: 176px;
  }

  .tpl-pane-scroll {
    flex: 1;
    min-height: 0;
  }

  .tpl-pane-list {
    display: flex;
    flex-direction: column;
  }

  .tpl-folder-row,
  .tpl-name-row {
    display: flex;
    align-items: center;
    width: 100%;
    min-height: 42px;
    padding: 8px 14px;
    font-size: 13px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;

    span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    &:hover {
      background: var(--el-fill-color-light);
    }
  }

  .tpl-folder-row.active {
    font-weight: 500;
    background: var(--el-color-primary-light-9);
  }

  .tpl-name-row.active {
    font-weight: 500;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }

  .tpl-pane-empty {
    padding: 32px 12px;
    font-size: 12px;
    color: var(--el-text-color-placeholder);
    text-align: center;
  }

  /* 右侧预览区 */
  .tpl-preview-pane {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
  }

  .tpl-preview-scroll {
    flex: 1;
    min-height: 0;
  }

  .tpl-preview-content {
    padding: 14px 20px 18px;
  }

  .tpl-preview-meta {
    display: flex;
    flex-direction: column;
    gap: 7px;

    p {
      margin: 0;
      font-size: 13px;
      line-height: 1.55;
      color: var(--el-text-color-regular);

      span {
        color: var(--el-text-color-secondary);
      }
    }
  }

  .tpl-preview-divider {
    height: 1px;
    margin: 14px 0;
    background: var(--el-border-color-extra-light);
  }

  .tpl-preview-groups {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  .tpl-group-title {
    margin-bottom: 10px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .tpl-drug-rows {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .tpl-drug-line {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 12px;
    align-items: baseline;
    font-size: 13px;
    line-height: 1.5;
  }

  .tpl-drug-name {
    font-size: 14px;
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .tpl-drug-spec,
  .tpl-drug-meta {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .tpl-drug-qty {
    margin-left: auto;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  /* 中药四列预览网格 */
  .tpl-herb-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px 16px;
  }

  .tpl-herb-cell {
    display: flex;
    gap: 5px;
    align-items: baseline;
    min-width: 0;
    font-size: 14px;
    line-height: 1.4;
  }

  .tpl-herb-name {
    overflow: hidden;
    font-weight: 500;
    color: var(--el-text-color-primary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .tpl-herb-qty {
    flex-shrink: 0;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .tpl-herb-note {
    flex-shrink: 0;
    font-size: 11px;
    font-style: normal;
    color: var(--el-color-primary);
  }

  .tpl-herb-regimen {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 16px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .tpl-preview-empty {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: center;
  }

  /* 底部操作栏 */
  .tpl-preview-footer {
    display: flex;
    flex-shrink: 0;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 10px 16px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .tpl-footer-left,
  .tpl-footer-right {
    display: flex;
    gap: 10px;
    align-items: center;
  }

  .tpl-create-btn,
  .tpl-edit-btn {
    color: var(--el-color-primary);
    border-color: var(--el-border-color-light);

    &:hover {
      border-color: var(--el-color-primary-light-5);
      background: var(--el-color-primary-light-9);
    }
  }

  .tpl-use-btn {
    min-width: 96px;
    font-weight: 500;
  }

  .tpl-source-text {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 760px) {
    .tpl-picker-body {
      flex-direction: column;
    }

    .tpl-folder-pane,
    .tpl-list-pane {
      width: 100%;
      max-height: 110px;
      border-right: 0;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }

    .tpl-herb-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>

<style lang="scss">
  .prescription-template-dialog.el-dialog {
    overflow: hidden;
    border-radius: 10px;

    .el-dialog__header {
      display: none;
    }

    .el-dialog__body {
      padding: 0;
    }
  }
</style>
