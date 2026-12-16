<template>
  <ElDialog
    v-model="dialogVisible"
    title="编辑处方模板"
    width="min(1160px, 94vw)"
    align-center
    append-to-body
    destroy-on-close
    class="tpl-editor-dialog"
    :close-on-click-modal="false"
  >
    <div class="tpl-editor-shell">
      <!-- 左侧：搜索 + 目录列 + 模板列 -->
      <aside class="tpl-editor-sidebar">
        <div class="tpl-editor-search">
          <ElInput
            v-model="searchKeyword"
            placeholder="请输入模板名称搜索"
            clearable
            size="small"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
        </div>

        <div class="tpl-editor-columns">
          <!-- 目录列 -->
          <div class="tpl-editor-col tpl-folder-col">
            <ElScrollbar class="tpl-col-scroll">
              <div class="tpl-col-list">
                <div
                  v-for="(folder, fIndex) in localStore.folders"
                  :key="folder.id"
                  class="tpl-folder-item"
                  :class="{
                    active: activeFolderId === folder.id,
                    'is-drag-over': dragOverFolderIndex === fIndex
                  }"
                  draggable="true"
                  @click="selectFolder(folder.id)"
                  @dragstart="onFolderDragStart(fIndex)"
                  @dragover.prevent="dragOverFolderIndex = fIndex"
                  @dragleave="dragOverFolderIndex = null"
                  @drop.prevent="onFolderDrop(fIndex)"
                  @dragend="dragOverFolderIndex = null"
                >
                  <span class="tpl-folder-name" :title="folder.name">{{ folder.name }}</span>
                  <span class="tpl-folder-ops" @click.stop>
                    <button
                      type="button"
                      class="tpl-mini-op"
                      title="重命名目录"
                      @click="renameFolder(folder)"
                    >
                      <ArtSvgIcon icon="ri:edit-line" />
                    </button>
                    <button
                      v-if="localStore.folders.length > 1"
                      type="button"
                      class="tpl-mini-op is-danger"
                      title="删除目录"
                      @click="removeFolder(folder)"
                    >
                      <ArtSvgIcon icon="ri:delete-bin-line" />
                    </button>
                  </span>
                </div>
              </div>
            </ElScrollbar>

            <div class="tpl-col-footer">
              <span class="tpl-drag-hint">拖动调整排序</span>
              <button type="button" class="tpl-col-add-btn" @click="createFolder">
                <ArtSvgIcon icon="ri:add-line" />
                <span>新增目录</span>
              </button>
            </div>
          </div>

          <!-- 模板列 -->
          <div class="tpl-editor-col tpl-list-col">
            <ElScrollbar class="tpl-col-scroll">
              <div class="tpl-col-list">
                <div
                  v-if="isCreatingNew"
                  class="tpl-template-item is-draft active"
                >
                  <span class="tpl-item-name">{{ draft.name.trim() || '未命名模板' }}</span>
                  <ArtSvgIcon icon="ri:pushpin-2-line" class="tpl-pin-icon" />
                </div>

                <div
                  v-for="(tpl, tIndex) in visibleFolderTemplates"
                  :key="tpl.id"
                  class="tpl-template-item"
                  :class="{
                    active: !isCreatingNew && activeTemplateId === tpl.id,
                    'is-drag-over': dragOverTemplateIndex === tIndex
                  }"
                  :draggable="!searchKeyword.trim()"
                  @click="selectTemplate(tpl)"
                  @dragstart="onTemplateDragStart(tIndex)"
                  @dragover.prevent="dragOverTemplateIndex = tIndex"
                  @dragleave="dragOverTemplateIndex = null"
                  @drop.prevent="onTemplateDrop(tIndex)"
                  @dragend="dragOverTemplateIndex = null"
                >
                  <ArtSvgIcon
                    v-if="!searchKeyword.trim()"
                    icon="ri:draggable"
                    class="tpl-drag-grip"
                  />
                  <span class="tpl-item-name" :title="tpl.name">{{ tpl.name }}</span>
                </div>

                <div
                  v-if="!isCreatingNew && !visibleFolderTemplates.length"
                  class="tpl-col-empty"
                >
                  暂无模板
                </div>
              </div>
            </ElScrollbar>

            <div class="tpl-col-footer">
              <span class="tpl-drag-hint">拖动调整排序</span>
              <button type="button" class="tpl-col-add-btn" @click="startNewTemplate">
                <ArtSvgIcon icon="ri:add-line" />
                <span>新增模板</span>
              </button>
            </div>
          </div>
        </div>
      </aside>

      <!-- 右侧：模板表单 + 开处方编辑器 -->
      <section class="tpl-editor-main">
        <div class="tpl-main-topbar">
          <div class="tpl-breadcrumb">
            <span>{{ scopeLabel }}</span>
            <span class="tpl-breadcrumb-sep">/</span>
            <strong>{{ activeFolderName }}</strong>
          </div>
          <div class="tpl-topbar-right">
            <ElButton
              v-if="currentItems.length || currentServices.length"
              link
              type="primary"
              size="small"
              @click="importFromOutpatient"
            >
              导入当前处方（{{ currentItems.length + currentServices.length }} 项）
            </ElButton>
            <ElButton
              v-if="!isCreatingNew && activeTemplateId"
              link
              type="danger"
              size="small"
              @click="deleteCurrentTemplate"
            >
              删除模板
            </ElButton>
            <span v-if="isDirty" class="tpl-unsaved-badge">模板未保存</span>
          </div>
        </div>

        <ElScrollbar class="tpl-main-scroll">
          <div class="tpl-main-body">
            <!-- 处方名称卡片 -->
            <div class="tpl-form-card tpl-name-card">
              <label class="tpl-field-label">处方名称 <em>*</em></label>
              <div class="tpl-name-input-wrap">
                <ElInput
                  v-model="draft.name"
                  placeholder="请输入模板名称"
                  maxlength="20"
                  show-word-limit
                  @input="isDirty = true"
                />
              </div>
            </div>

            <!-- 主治 / 适用疾病（功用） / 加减 卡片 -->
            <div class="tpl-form-card tpl-meta-card">
              <div class="tpl-meta-row">
                <label class="tpl-field-label">主治</label>
                <div class="tpl-meta-input">
                  <ElInput
                    v-model="draft.indication"
                    placeholder="选填，如：急性上呼吸道感染、风寒咳嗽"
                    maxlength="160"
                    @input="isDirty = true"
                  />
                </div>
              </div>
              <div class="tpl-meta-row">
                <label class="tpl-field-label">
                  {{ draft.medicineSystem === 'tcm' ? '功用' : '适用疾病' }}
                </label>
                <div class="tpl-meta-input tpl-meta-input-with-toggle">
                  <ElInput
                    v-model="draft.applicableDisease"
                    :placeholder="
                      draft.medicineSystem === 'tcm'
                        ? '选填，如：宣肺散寒、化痰止咳'
                        : '选填，如：急性支气管炎、咽炎'
                    "
                    maxlength="120"
                    @input="isDirty = true"
                  />
                  <button
                    type="button"
                    class="tpl-system-toggle"
                    @click="toggleMedicineSystem"
                  >
                    <ArtSvgIcon icon="ri:refresh-line" />
                    <span>{{
                      draft.medicineSystem === 'tcm' ? '切换至西医' : '切换至中医'
                    }}</span>
                  </button>
                </div>
              </div>
              <div class="tpl-meta-row">
                <label class="tpl-field-label">加减</label>
                <div class="tpl-meta-input">
                  <ElInput
                    v-model="draft.modification"
                    placeholder="选填，临床随证加减或用药注意事项"
                    maxlength="160"
                    @input="isDirty = true"
                  />
                </div>
              </div>
            </div>

            <!-- 开处方（直接复用现有 PrescriptionEditor 模板模式） -->
            <div class="tpl-rx-embed">
              <component
                :is="editorComponent"
                v-if="editorComponent"
                :key="editorResetKey"
                v-model="draftLines"
                v-model:services="draftServices"
                v-model:regimen="draftRegimen"
                :readonly="false"
                template-mode
              />
            </div>
          </div>
        </ElScrollbar>

        <footer class="tpl-editor-footer">
          <ElButton type="primary" :disabled="!canSave" @click="saveCurrentTemplate">
            保存
          </ElButton>
        </footer>
      </section>
    </div>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, watch, type Component } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import type {
    EditableTemplateScope,
    PrescriptionTemplateRecord,
    ScopeTemplateStore,
    TemplateDrugSpec,
    TemplateFolder,
    TemplateServiceSpec
  } from '../config/prescriptionTemplates'
  import {
    prescriptionKind,
    type HerbalRegimen,
    type PrescriptionLine,
    type PrescriptionService
  } from './prescriptionTypes'

  const props = defineProps<{
    visible: boolean
    editorComponent?: Component
    scope: EditableTemplateScope
    store: ScopeTemplateStore
    initialFolderId?: string
    initialTemplateId?: string | null
    createMode?: boolean
    currentItems: PrescriptionLine[]
    currentServices: PrescriptionService[]
    currentRegimen: HerbalRegimen
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    'update:store': [store: ScopeTemplateStore]
    saved: [template: PrescriptionTemplateRecord]
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (val: boolean) => emit('update:visible', val)
  })

  const scopeLabel = computed(() => (props.scope === 'personal' ? '个人模板' : '诊所通用'))

  const defaultHerbalRegimen = (): HerbalRegimen => ({
    form: '饮片',
    doses: 3,
    usage: '煎服',
    dailyDoses: 1,
    frequency: '1日2次',
    volume: 200,
    processing: false,
    processingMethod: '自煎'
  })

  const localStore = ref<ScopeTemplateStore>({ folders: [], templates: [] })
  const searchKeyword = ref('')
  const activeFolderId = ref('')
  const activeTemplateId = ref<string | null>(null)
  const isCreatingNew = ref(false)
  const isDirty = ref(false)
  const editorResetKey = ref(0)

  const draft = reactive({
    name: '',
    medicineSystem: 'western' as 'western' | 'tcm',
    indication: '',
    applicableDisease: '',
    modification: ''
  })

  const draftLines = ref<PrescriptionLine[]>([])
  const draftServices = ref<PrescriptionService[]>([])
  const draftRegimen = ref<HerbalRegimen>(defaultHerbalRegimen())

  const dragFolderIndex = ref<number | null>(null)
  const dragOverFolderIndex = ref<number | null>(null)
  const dragTemplateIndex = ref<number | null>(null)
  const dragOverTemplateIndex = ref<number | null>(null)

  function cloneStore(src: ScopeTemplateStore): ScopeTemplateStore {
    return {
      folders: src.folders.map((f) => ({ ...f })),
      templates: src.templates.map((t) => ({
        ...t,
        items: t.items.map((item) => ({ ...item })),
        services: t.services ? t.services.map((s) => ({ ...s })) : undefined,
        herbalRegimen: t.herbalRegimen ? { ...t.herbalRegimen } : undefined
      }))
    }
  }

  function specToLine(spec: TemplateDrugSpec): PrescriptionLine {
    const herbal = spec.kind === 'herbal'
    const unit = spec.unit || (herbal ? 'g' : '盒')
    return {
      drugId: spec.drugId,
      name: spec.drugName,
      spec: spec.spec || '',
      quantity: spec.quantity || (herbal ? 10 : 1),
      unit,
      originalUnit: unit,
      price: Number(spec.price || 0),
      stock: 999,
      categoryName: herbal ? '中草药' : undefined,
      prescriptionKind: spec.kind,
      usage: spec.usage || (herbal ? '煎服' : ''),
      dosage: spec.dosage !== undefined && spec.dosage !== null ? String(spec.dosage) : '',
      dosageUnit: spec.dosageUnit || (herbal ? unit : ''),
      groupNo: spec.groupNo ?? 0,
      dropRate: spec.dropRate || '',
      skinTest: spec.skinTest || '',
      remark: spec.remark || '',
      frequency: spec.frequency || '',
      days: spec.days || 3,
      isSplitSale: false
    }
  }

  function lineToSpec(line: PrescriptionLine): TemplateDrugSpec {
    const kind = prescriptionKind(line)
    const activeUnit =
      (line.isSplitSale ? line.minPackUnit : line.unit) ||
      line.originalUnit ||
      (kind === 'herbal' ? 'g' : '盒')
    return {
      drugId: line.drugId,
      drugName: line.name,
      spec: line.spec || '',
      kind,
      quantity: Number(line.quantity || 1),
      unit: activeUnit,
      usage: line.usage || undefined,
      dosage: line.dosage ? line.dosage : undefined,
      dosageUnit: line.dosageUnit || undefined,
      frequency: line.frequency || undefined,
      days: line.days || undefined,
      groupNo: line.groupNo || undefined,
      dropRate: line.dropRate || undefined,
      skinTest: line.skinTest || undefined,
      remark: line.remark || undefined,
      price: line.isSplitSale ? line.splitPrice || line.price : line.price
    }
  }

  function serviceToSpec(svc: PrescriptionService): TemplateServiceSpec {
    return {
      id: svc.id,
      name: svc.name,
      quantity: svc.quantity || 1,
      unit: '次',
      price: Number(svc.price || 0),
      frequency: svc.frequency || '1日1次',
      days: svc.days || 1,
      remark: svc.remark || ''
    }
  }

  function specToService(spec: TemplateServiceSpec, index: number): PrescriptionService {
    return {
      id: spec.id || -(index + 1),
      name: spec.name,
      type: '诊疗费',
      category: '治疗理疗',
      package_items: null,
      price: Number(spec.price || 0).toFixed(2),
      duration_minutes: 0,
      enabled: true,
      quantity: spec.quantity || 1,
      frequency: spec.frequency || '1日1次',
      days: spec.days || 1,
      remark: spec.remark || ''
    }
  }

  const activeFolderName = computed(
    () => localStore.value.folders.find((f) => f.id === activeFolderId.value)?.name || '默认目录'
  )

  const visibleFolderTemplates = computed(() => {
    const kw = searchKeyword.value.trim().toLowerCase()
    return localStore.value.templates.filter((tpl) => {
      if (kw) {
        return (
          tpl.name.toLowerCase().includes(kw) ||
          tpl.indication.toLowerCase().includes(kw) ||
          tpl.items.some((item) => item.drugName.toLowerCase().includes(kw))
        )
      }
      return tpl.folderId === activeFolderId.value
    })
  })

  const canSave = computed(
    () =>
      Boolean(draft.name.trim()) && (draftLines.value.length > 0 || draftServices.value.length > 0)
  )

  function loadTemplateIntoDraft(tpl: PrescriptionTemplateRecord) {
    isCreatingNew.value = false
    activeTemplateId.value = tpl.id
    activeFolderId.value = tpl.folderId
    draft.name = tpl.name
    draft.medicineSystem = tpl.medicineSystem || 'western'
    draft.indication = tpl.indication || ''
    draft.applicableDisease = tpl.applicableDisease || ''
    draft.modification = tpl.modification || ''
    draftLines.value = (tpl.items || []).map(specToLine)
    draftServices.value = (tpl.services || []).map(specToService)
    draftRegimen.value = { ...defaultHerbalRegimen(), ...(tpl.herbalRegimen || {}) }
    editorResetKey.value++
    isDirty.value = false
  }

  function startNewTemplate() {
    isCreatingNew.value = true
    activeTemplateId.value = null
    draft.name = ''
    draft.medicineSystem = 'western'
    draft.indication = ''
    draft.applicableDisease = ''
    draft.modification = ''
    draftLines.value = []
    draftServices.value = []
    draftRegimen.value = defaultHerbalRegimen()
    editorResetKey.value++
    isDirty.value = true
  }

  watch(
    () => props.visible,
    (open) => {
      if (!open) return
      localStore.value = cloneStore(props.store)
      if (!localStore.value.folders.length) {
        localStore.value.folders = [{ id: `${props.scope}-default`, name: '默认目录' }]
      }
      searchKeyword.value = ''
      activeFolderId.value =
        (props.initialFolderId &&
          localStore.value.folders.some((f) => f.id === props.initialFolderId) &&
          props.initialFolderId) ||
        localStore.value.folders[0].id

      if (props.createMode) {
        startNewTemplate()
        return
      }
      const initialTpl = props.initialTemplateId
        ? localStore.value.templates.find((t) => t.id === props.initialTemplateId)
        : localStore.value.templates.find((t) => t.folderId === activeFolderId.value)
      if (initialTpl) {
        loadTemplateIntoDraft(initialTpl)
      } else {
        startNewTemplate()
      }
    }
  )

  watch(
    [draftLines, draftServices, draftRegimen],
    () => {
      isDirty.value = true
    },
    { deep: true }
  )

  function emitStoreUpdate() {
    emit('update:store', cloneStore(localStore.value))
  }

  function selectFolder(folderId: string) {
    activeFolderId.value = folderId
    if (!isCreatingNew.value) {
      const firstInFolder = localStore.value.templates.find((t) => t.folderId === folderId)
      if (firstInFolder) {
        loadTemplateIntoDraft(firstInFolder)
      } else {
        startNewTemplate()
      }
    }
  }

  function selectTemplate(tpl: PrescriptionTemplateRecord) {
    loadTemplateIntoDraft(tpl)
  }

  function toggleMedicineSystem() {
    draft.medicineSystem = draft.medicineSystem === 'tcm' ? 'western' : 'tcm'
    isDirty.value = true
  }

  function importFromOutpatient() {
    draftLines.value = props.currentItems.map((line) => ({ ...line }))
    draftServices.value = props.currentServices.map((svc) => ({ ...svc }))
    draftRegimen.value = { ...defaultHerbalRegimen(), ...props.currentRegimen }
    const hasHerbal = draftLines.value.some((line) => prescriptionKind(line) === 'herbal')
    if (hasHerbal) draft.medicineSystem = 'tcm'
    editorResetKey.value++
    isDirty.value = true
    ElMessage.success('已导入当前处方内容')
  }

  async function createFolder() {
    try {
      const { value } = await ElMessageBox.prompt('请输入新目录名称', '新增目录', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        inputPlaceholder: '例如：呼吸道、痛经调周方',
        inputValidator: (val) => {
          const trimmed = (val || '').trim()
          if (!trimmed) return '目录名称不能为空'
          if (trimmed.length > 16) return '目录名称不超过 16 个字'
          if (localStore.value.folders.some((f) => f.name === trimmed)) return '目录名称已存在'
          return true
        }
      })
      const newFolder: TemplateFolder = {
        id: `folder-${Date.now()}`,
        name: value.trim()
      }
      localStore.value.folders.push(newFolder)
      emitStoreUpdate()
      activeFolderId.value = newFolder.id
      ElMessage.success(`已新增目录「${newFolder.name}」`)
    } catch {
      // 用户取消
    }
  }

  async function renameFolder(folder: TemplateFolder) {
    try {
      const { value } = await ElMessageBox.prompt('请输入新的目录名称', '重命名目录', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        inputValue: folder.name,
        inputValidator: (val) => {
          const trimmed = (val || '').trim()
          if (!trimmed) return '目录名称不能为空'
          if (trimmed.length > 16) return '目录名称不超过 16 个字'
          if (localStore.value.folders.some((f) => f.id !== folder.id && f.name === trimmed)) {
            return '目录名称已存在'
          }
          return true
        }
      })
      folder.name = value.trim()
      emitStoreUpdate()
      ElMessage.success('目录名称已更新')
    } catch {
      // 用户取消
    }
  }

  async function removeFolder(folder: TemplateFolder) {
    const count = localStore.value.templates.filter((t) => t.folderId === folder.id).length
    try {
      await ElMessageBox.confirm(
        count > 0
          ? `删除目录「${folder.name}」后，该目录下的 ${count} 个模板将移至第一个目录，是否继续？`
          : `确认删除空目录「${folder.name}」？`,
        '删除目录',
        { type: 'warning' }
      )
      localStore.value.folders = localStore.value.folders.filter((f) => f.id !== folder.id)
      const fallbackId = localStore.value.folders[0]?.id || ''
      localStore.value.templates.forEach((t) => {
        if (t.folderId === folder.id) t.folderId = fallbackId
      })
      if (activeFolderId.value === folder.id) {
        activeFolderId.value = fallbackId
      }
      emitStoreUpdate()
      ElMessage.success('目录已删除')
    } catch {
      // 用户取消
    }
  }

  function onFolderDragStart(index: number) {
    dragFolderIndex.value = index
  }

  function onFolderDrop(targetIndex: number) {
    const from = dragFolderIndex.value
    dragFolderIndex.value = null
    dragOverFolderIndex.value = null
    if (from === null || from === targetIndex) return
    const list = [...localStore.value.folders]
    const [moved] = list.splice(from, 1)
    list.splice(targetIndex, 0, moved)
    localStore.value.folders = list
    emitStoreUpdate()
  }

  function onTemplateDragStart(index: number) {
    dragTemplateIndex.value = index
  }

  function onTemplateDrop(targetIndex: number) {
    const from = dragTemplateIndex.value
    dragTemplateIndex.value = null
    dragOverTemplateIndex.value = null
    if (from === null || from === targetIndex || searchKeyword.value.trim()) return
    const folderItems = localStore.value.templates.filter(
      (t) => t.folderId === activeFolderId.value
    )
    const otherItems = localStore.value.templates.filter((t) => t.folderId !== activeFolderId.value)
    const [moved] = folderItems.splice(from, 1)
    folderItems.splice(targetIndex, 0, moved)
    localStore.value.templates = [...folderItems, ...otherItems]
    emitStoreUpdate()
  }

  function saveCurrentTemplate() {
    const name = draft.name.trim()
    if (!name) {
      ElMessage.warning('请输入处方名称')
      return
    }
    if (!draftLines.value.length && !draftServices.value.length) {
      ElMessage.warning('请至少添加一种药品或诊疗项目')
      return
    }

    const hasHerbal = draftLines.value.some((line) => prescriptionKind(line) === 'herbal')
    const record: PrescriptionTemplateRecord = {
      id: isCreatingNew.value || !activeTemplateId.value ? `tpl-${Date.now()}` : activeTemplateId.value,
      scope: props.scope,
      folderId: activeFolderId.value,
      name,
      medicineSystem: draft.medicineSystem,
      indication: draft.indication.trim(),
      applicableDisease: draft.applicableDisease.trim(),
      modification: draft.modification.trim(),
      items: draftLines.value.map(lineToSpec),
      services: draftServices.value.length ? draftServices.value.map(serviceToSpec) : undefined,
      herbalRegimen: hasHerbal ? { ...draftRegimen.value } : undefined
    }

    if (isCreatingNew.value || !activeTemplateId.value) {
      localStore.value.templates = [record, ...localStore.value.templates]
    } else {
      const idx = localStore.value.templates.findIndex((t) => t.id === record.id)
      if (idx !== -1) {
        localStore.value.templates.splice(idx, 1, record)
      } else {
        localStore.value.templates.unshift(record)
      }
    }

    isCreatingNew.value = false
    activeTemplateId.value = record.id
    isDirty.value = false
    emitStoreUpdate()
    emit('saved', record)
    ElMessage.success(`模板「${record.name}」已保存`)
  }

  async function deleteCurrentTemplate() {
    if (!activeTemplateId.value) return
    const target = localStore.value.templates.find((t) => t.id === activeTemplateId.value)
    if (!target) return
    try {
      await ElMessageBox.confirm(`确认删除模板「${target.name}」？`, '删除模板', {
        type: 'warning'
      })
      localStore.value.templates = localStore.value.templates.filter((t) => t.id !== target.id)
      emitStoreUpdate()
      ElMessage.success('模板已删除')
      const next = localStore.value.templates.find((t) => t.folderId === activeFolderId.value)
      if (next) {
        loadTemplateIntoDraft(next)
      } else {
        startNewTemplate()
      }
    } catch {
      // 用户取消
    }
  }
</script>

<style scoped lang="scss">
  .tpl-editor-shell {
    display: flex;
    height: min(680px, 78vh);
    min-height: 500px;
    overflow: hidden;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .tpl-editor-sidebar {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    width: 300px;
    background: var(--el-bg-color);
    border-right: 1px solid var(--el-border-color-lighter);
  }

  .tpl-editor-search {
    padding: 10px 12px;
    border-bottom: 1px solid var(--el-border-color-extra-light);

    :deep(.el-input__wrapper) {
      background: var(--el-fill-color-light);
      box-shadow: none;
    }
  }

  .tpl-editor-columns {
    display: flex;
    flex: 1;
    min-height: 0;
  }

  .tpl-editor-col {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
  }

  .tpl-folder-col {
    width: 132px;
    border-right: 1px solid var(--el-border-color-extra-light);
  }

  .tpl-list-col {
    flex: 1;
  }

  .tpl-col-scroll {
    flex: 1;
    min-height: 0;
  }

  .tpl-col-list {
    display: flex;
    flex-direction: column;
    padding: 4px 0;
  }

  .tpl-folder-item,
  .tpl-template-item {
    display: flex;
    gap: 6px;
    align-items: center;
    min-height: 38px;
    padding: 0 12px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    user-select: none;
    transition:
      background-color 0.16s ease,
      color 0.16s ease;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.active {
      font-weight: 500;
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }

    &.is-drag-over {
      box-shadow: inset 0 2px 0 var(--el-color-primary);
    }
  }

  .tpl-folder-item {
    justify-content: space-between;
    padding-right: 6px;

    &:hover .tpl-folder-ops {
      opacity: 1;
    }
  }

  .tpl-folder-name,
  .tpl-item-name {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .tpl-folder-ops {
    display: inline-flex;
    flex-shrink: 0;
    gap: 2px;
    opacity: 0;
    transition: opacity 0.15s ease;
  }

  .tpl-mini-op {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    padding: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;

    &:hover {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    }

    &.is-danger:hover {
      color: var(--el-color-danger);
      background: color-mix(in srgb, var(--el-color-danger) 12%, transparent);
    }
  }

  .tpl-drag-grip {
    flex-shrink: 0;
    font-size: 13px;
    color: var(--el-text-color-placeholder);
    cursor: grab;
  }

  .tpl-pin-icon {
    flex-shrink: 0;
    font-size: 13px;
    color: var(--el-color-primary);
  }

  .tpl-col-empty {
    padding: 28px 12px;
    font-size: 12px;
    color: var(--el-text-color-placeholder);
    text-align: center;
  }

  .tpl-col-footer {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    border-top: 1px solid var(--el-border-color-extra-light);
  }

  .tpl-drag-hint {
    padding: 6px 8px 4px;
    font-size: 11px;
    color: var(--el-text-color-placeholder);
    text-align: center;
  }

  .tpl-col-add-btn {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    justify-content: center;
    height: 36px;
    font-size: 13px;
    color: var(--el-color-primary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-top: 1px solid var(--el-border-color-extra-light);
    transition: background-color 0.16s ease;

    &:hover {
      background: var(--el-color-primary-light-9);
    }
  }

  /* 右侧主编辑区 */
  .tpl-editor-main {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    background: var(--el-fill-color-lighter);
  }

  .tpl-main-topbar {
    display: flex;
    flex-shrink: 0;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px 8px;
  }

  .tpl-breadcrumb {
    display: flex;
    gap: 6px;
    align-items: center;
    font-size: 13px;
    color: var(--el-text-color-secondary);

    strong {
      font-weight: 500;
      color: var(--el-text-color-regular);
    }
  }

  .tpl-breadcrumb-sep {
    color: var(--el-text-color-placeholder);
  }

  .tpl-topbar-right {
    display: flex;
    gap: 12px;
    align-items: center;
  }

  .tpl-unsaved-badge {
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-warning);
  }

  .tpl-main-scroll {
    flex: 1;
    min-height: 0;
  }

  .tpl-main-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 4px 20px 20px;
  }

  .tpl-form-card {
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 8px;
  }

  .tpl-name-card {
    display: flex;
    align-items: stretch;
  }

  .tpl-field-label {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    width: 96px;
    padding: 0 14px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    border-right: 1px solid var(--el-border-color-extra-light);

    em {
      margin-left: 2px;
      font-style: normal;
      color: var(--el-color-danger);
    }
  }

  .tpl-name-input-wrap {
    flex: 1;
    min-width: 0;

    :deep(.el-input__wrapper) {
      height: 40px;
      background: transparent;
      border-radius: 0;
      box-shadow: none;

      &.is-focus {
        box-shadow: 0 0 0 1px var(--el-color-primary) inset;
      }
    }
  }

  .tpl-meta-card {
    display: flex;
    flex-direction: column;
  }

  .tpl-meta-row {
    display: flex;
    align-items: stretch;
    min-height: 38px;
    border-bottom: 1px solid var(--el-border-color-extra-light);

    &:last-child {
      border-bottom: 0;
    }
  }

  .tpl-meta-input {
    display: flex;
    flex: 1;
    align-items: center;
    min-width: 0;

    :deep(.el-input) {
      flex: 1;
    }

    :deep(.el-input__wrapper) {
      height: 38px;
      background: transparent;
      border-radius: 0;
      box-shadow: none;
    }
  }

  .tpl-meta-input-with-toggle {
    padding-right: 12px;
  }

  .tpl-system-toggle {
    display: inline-flex;
    flex-shrink: 0;
    gap: 4px;
    align-items: center;
    padding: 4px 8px;
    font-size: 12px;
    color: var(--el-color-primary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;
    transition: background-color 0.16s ease;

    &:hover {
      background: var(--el-color-primary-light-9);
    }
  }

  .tpl-rx-embed {
    min-width: 0;
  }

  .tpl-editor-footer {
    display: flex;
    flex-shrink: 0;
    justify-content: flex-end;
    padding: 12px 20px;
    background: var(--el-bg-color);
    border-top: 1px solid var(--el-border-color-lighter);
  }
</style>

<style lang="scss">
  .tpl-editor-dialog.el-dialog {
    overflow: hidden;
    border-radius: 10px;

    .el-dialog__header {
      padding: 14px 20px;
      margin-right: 0;
    }

    .el-dialog__title {
      font-size: 15px;
      font-weight: 600;
    }

    .el-dialog__body {
      padding: 0;
    }
  }
</style>
