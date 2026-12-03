<template>
  <section ref="editorElement" class="rx-editor" aria-label="开处方">
    <header v-if="!primarySectionKind" :ref="setToolbarElement" class="rx-toolbar art-card-xs">
      <strong>开处方</strong>
      <ElButton size="small" :disabled="readonly" @click="showTemplates = true">处方模板</ElButton>
      <ElButton
        class="icon-button"
        size="small"
        :disabled="readonly"
        title="暂存病历与处方"
        aria-label="暂存病历与处方"
        @click="emit('save')"
        ><ArtSvgIcon icon="ri:save-line"
      /></ElButton>
      <div class="rx-types">
        <ElButton
          v-for="kind in compactToolbar ? [] : kinds"
          :key="kind.key"
          size="small"
          :class="{ 'is-open': isKindOpen(kind.key) }"
          :disabled="readonly"
          @click="addSection(kind.key)"
        >
          <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />{{ kind.label }}
        </ElButton>
        <ElDropdown v-if="!readonly && compactToolbar" trigger="click" @command="handleMenu">
          <ElButton text size="small" class="icon-button" aria-label="更多处方操作">
            <ArtSvgIcon icon="ri:more-2-fill" />
          </ElButton>
          <template #dropdown>
            <ElDropdownMenu>
              <ElDropdownItem v-for="kind in kinds" :key="kind.key" :command="kind.key">
                <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />{{ kind.label }}
              </ElDropdownItem>
            </ElDropdownMenu>
          </template>
        </ElDropdown>
      </div>
    </header>

    <template v-for="kind in visibleKinds" :key="kind.key">
      <ClinicServiceEditor
        v-if="kind.key === 'service'"
        v-model="services"
        class="rx-section"
        :readonly="readonly"
        @save="emit('save')"
        @clear="removeSection('service')"
      />
      <article
        v-else
        class="rx-section art-card-xs"
        :class="{
          'herbal-section': kind.key === 'herbal',
          'is-primary-section': primarySectionKind?.key === kind.key
        }"
      >
        <header
          v-if="primarySectionKind?.key === kind.key"
          :ref="setToolbarElement"
          class="rx-toolbar rx-toolbar--unified"
        >
          <div class="rx-section-title">
            <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />
            <strong>{{ kind.title }}</strong>
          </div>
          <template v-if="kind.key === 'herbal'">
            <ElSelect v-model="regimen.form" size="small" class="herb-form" :disabled="readonly"
              ><ElOption label="饮片" value="饮片" /><ElOption label="颗粒" value="颗粒"
            /></ElSelect>
            <ElCheckbox v-model="regimen.processing" :disabled="readonly">加工</ElCheckbox>
          </template>
          <span class="toolbar-divider" aria-hidden="true" />
          <ElButton size="small" :disabled="readonly" @click="showTemplates = true"
            >处方模板</ElButton
          >
          <ElButton
            class="icon-button"
            size="small"
            :disabled="readonly"
            title="暂存病历与处方"
            aria-label="暂存病历与处方"
            @click="emit('save')"
            ><ArtSvgIcon icon="ri:save-line"
          /></ElButton>
          <ElButton
            v-if="!readonly"
            class="icon-button"
            size="small"
            :aria-label="`删除${kind.title}`"
            :title="`删除${kind.title}`"
            @click="removeSection(kind.key)"
            ><ArtSvgIcon icon="ri:delete-bin-line"
          /></ElButton>
          <div class="rx-types">
            <ElButton
              v-for="itemKind in compactToolbar ? [] : kinds"
              :key="itemKind.key"
              size="small"
              :class="{ 'is-open': isKindOpen(itemKind.key) }"
              :disabled="readonly"
              @click="addSection(itemKind.key)"
            >
              <ArtSvgIcon :icon="itemKind.icon" :class="['kind-icon', itemKind.key]" />{{
                itemKind.label
              }}
            </ElButton>
            <ElDropdown v-if="!readonly && compactToolbar" trigger="click" @command="handleMenu">
              <ElButton text size="small" class="icon-button" aria-label="更多处方操作">
                <ArtSvgIcon icon="ri:more-2-fill" />
              </ElButton>
              <template #dropdown>
                <ElDropdownMenu>
                  <ElDropdownItem
                    v-for="itemKind in kinds"
                    :key="itemKind.key"
                    :command="itemKind.key"
                  >
                    <ArtSvgIcon :icon="itemKind.icon" :class="['kind-icon', itemKind.key]" />{{
                      itemKind.label
                    }}
                  </ElDropdownItem>
                </ElDropdownMenu>
              </template>
            </ElDropdown>
          </div>
        </header>

        <header v-else class="rx-section-header">
          <div class="rx-section-title">
            <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />
            <strong>{{ kind.title }}</strong>
          </div>
          <template v-if="kind.key === 'herbal'">
            <ElSelect v-model="regimen.form" size="small" class="herb-form" :disabled="readonly"
              ><ElOption label="饮片" value="饮片" /><ElOption label="颗粒" value="颗粒"
            /></ElSelect>
            <ElCheckbox v-model="regimen.processing" :disabled="readonly">加工</ElCheckbox>
          </template>
          <div class="section-actions" v-if="!readonly">
            <ElButton
              text
              size="small"
              class="icon-button"
              :aria-label="`删除${kind.title}`"
              :title="`删除${kind.title}`"
              @click="removeSection(kind.key)"
              ><ArtSvgIcon icon="ri:delete-bin-line"
            /></ElButton>
          </div>
        </header>

        <slot v-if="kind.key === 'herbal'" name="herbal-details" />

        <PrescriptionDrugRows
          v-if="
            !['herbal', 'service', 'infusion'].includes(kind.key) && sectionLines(kind.key).length
          "
          v-model="items"
          :kind="kind.key"
          :readonly="readonly"
        />

        <InfusionPrescriptionRows
          v-if="kind.key === 'infusion'"
          v-model="items"
          :readonly="readonly"
          @open-catalog="(group, groupRegimen) => openDrugCatalog('infusion', group, groupRegimen)"
        >
          <template #search="{ group, regimen: groupRegimen }">
            <div
              class="rx-search infusion-search"
              :class="{ active: activeSearch === 'infusion' && infusionGroup === group }"
            >
              <ElInput
                :model-value="activeSearch === 'infusion' && infusionGroup === group ? keyword : ''"
                placeholder="请输入药品名称、药品编码或医保码搜索"
                :aria-label="`第${group}组药品搜索`"
                @focus="searchInfusionGroup(group, groupRegimen, $event)"
                @click="searchInfusionGroup(group, groupRegimen, $event)"
                @update:model-value="searchChanged"
                @keydown.down.prevent="moveHighlight(1)"
                @keydown.up.prevent="moveHighlight(-1)"
                @keydown.enter.prevent="selectHighlighted"
                @keydown.esc="closeSearch()"
              >
                <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
              </ElInput>
            </div>
          </template>
          <template #total>
            <span class="section-amount"
              >¥{{
                sectionLines('infusion')
                  .reduce((sum, item) => sum + linePrice(item), 0)
                  .toFixed(2)
              }}</span
            >
          </template>
        </InfusionPrescriptionRows>

        <div
          v-if="kind.key === 'herbal' && sectionLines(kind.key).length"
          class="rx-lines herb-lines"
        >
          <div
            v-for="item in sectionLines(kind.key)"
            :key="items.indexOf(item)"
            class="rx-line herb-cell"
            :class="{ 'herb-no-stock': herbalStockIssue(item) }"
          >
            <div class="herb-cell-head">
              <strong class="herb-name" :title="item.name">{{ item.name }}</strong>
              <button
                v-if="!readonly"
                type="button"
                class="herb-remove-btn"
                :aria-label="`移除${item.name}`"
                :title="`移除${item.name}`"
                @click="removeLine(item)"
              >
                <ArtSvgIcon icon="ri:close-line" />
              </button>
            </div>
            <div class="herb-cell-foot">
              <div class="herb-meta">
                <span v-if="herbalStockIssue(item)" class="herb-stock-error" role="status">{{
                  herbalStockIssue(item)
                }}</span>
                <small v-if="item.spec">{{ item.spec }}</small>
                <small v-if="item.remark">{{ item.remark }}</small>
              </div>
              <div class="herb-qty">
                <ElInputNumber
                  v-model="item.quantity"
                  :min="0.001"
                  :precision="3"
                  :max="9999"
                  size="small"
                  controls-position="right"
                  :controls="false"
                  placeholder="用量"
                  :disabled="readonly"
                  :aria-label="`${item.name}数量`"
                />
                <span class="herb-unit">{{ item.isSplitSale ? item.minPackUnit : item.unit }}</span>
              </div>
            </div>
          </div>
        </div>
        <div v-if="kind.key === 'herbal'" class="herbal-regimen">
          <label
            >共
            <ElInputNumber
              v-model="regimen.doses"
              :min="1"
              :max="99"
              :controls="false"
              :disabled="readonly"
              aria-label="中药剂数"
            />
            剂</label
          >
          <ElSelect v-model="regimen.usage" :disabled="readonly" aria-label="中药用法"
            ><ElOption v-for="v in ['煎服', '冲服', '外用']" :key="v" :label="v" :value="v"
          /></ElSelect>
          <ElSelect
            v-model="regimen.dailyDoses"
            :disabled="readonly"
            aria-label="每日中药剂数"
            placeholder="每日剂数待核实"
            ><ElOption v-for="v in [1, 2]" :key="v" :label="`1日${v}剂`" :value="v"
          /></ElSelect>
          <ElSelect v-model="regimen.frequency" :disabled="readonly" aria-label="中药频次"
            ><ElOption v-for="v in ['1日1次', '1日2次', '1日3次']" :key="v" :label="v" :value="v"
          /></ElSelect>
          <ElSelect
            v-model="regimen.volume"
            :disabled="readonly"
            aria-label="每次毫升数"
            placeholder="每次服量待核实"
            class="herbal-volume"
            ><ElOption v-for="v in volumeOptions" :key="v" :label="`每次${v}ml`" :value="v"
          /></ElSelect>
          <span class="herbal-total">总克数 {{ herbWeight }} g</span>
        </div>

        <div
          v-if="!readonly && kind.key !== 'infusion'"
          class="rx-search"
          :class="{ active: activeSearch === kind.key }"
        >
          <button
            type="button"
            class="search-leading"
            title="药品目录"
            aria-label="药品目录"
            @click.stop="openDrugCatalog(kind.key)"
            ><ArtSvgIcon icon="ri:file-list-2-line"
          /></button>
          <ElInput
            :model-value="activeSearch === kind.key ? keyword : ''"
            :placeholder="
              kind.key === 'herbal' ? '药品名称 | 药品编码 | 医保码' : '请输入药品名称、编码搜索'
            "
            @focus="openSearch(kind.key, $event)"
            @click="openSearch(kind.key, $event)"
            @update:model-value="searchChanged"
            @keydown.down.prevent="moveHighlight(1)"
            @keydown.up.prevent="moveHighlight(-1)"
            @keydown.enter.prevent="selectHighlighted"
            @keydown.esc="closeSearch()"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
          <span class="section-amount">
            ¥{{
              (kind.key === 'herbal'
                ? herbalAmount
                : sectionLines(kind.key).reduce((sum, item) => sum + linePrice(item), 0)
              ).toFixed(2)
            }}
          </span>
        </div>
        <div v-if="readonly && kind.key === 'herbal'" class="herbal-readonly-total">
          ¥{{ herbalAmount.toFixed(2) }}
        </div>
      </article>
    </template>

    <Teleport to="body">
      <section
        v-if="activeSearch && !readonly && searchPanel.width && searchPanel.height"
        ref="searchPanelElement"
        class="rx-search-popper"
        aria-label="处方搜索结果"
        :style="{
          left: `${searchPanel.left}px`,
          top: `${searchPanel.top}px`,
          width: `${searchPanel.width}px`,
          maxHeight: `${searchPanel.height}px`,
          zIndex: searchZIndex
        }"
        @keydown.esc.stop="closeSearch()"
      >
        <div v-loading="loading" class="search-results">
          <div v-if="searchError" class="search-message"
            >{{ searchError }}
            <ElButton link type="primary" @click="loadResults">重试</ElButton></div
          >
          <ElTable
            v-else
            :data="results"
            :max-height="searchTableHeight"
            @mousedown.prevent
            size="small"
            :row-class-name="resultRowClass"
            @row-click="selectResult"
            @cell-mouse-enter="(row) => (highlighted = results.indexOf(row))"
          >
            <ElTableColumn
              :label="activeSearch === 'service' ? '项目名称' : '药品名称'"
              :min-width="searchColumnWidth('name')"
              show-overflow-tooltip
              ><template #default="{ row }"
                ><span>{{ row.name }}</span
                ><small class="result-spec">{{
                  row.spec || row.category?.name || row.service?.category
                }}</small></template
              ></ElTableColumn
            >
            <ElTableColumn
              v-if="activeSearch !== 'service'"
              prop="medicare_code"
              label="医保码"
              :min-width="searchColumnWidth('medicare')"
              show-overflow-tooltip
              ><template #default="{ row }">{{
                row.medicare_code || row.medicine?.medical_insurance_code || '—'
              }}</template></ElTableColumn
            >
            <ElTableColumn
              v-if="activeSearch !== 'service'"
              prop="manufacturer"
              label="厂家"
              :min-width="searchColumnWidth('manufacturer')"
              show-overflow-tooltip
            />
            <ElTableColumn
              v-if="activeSearch !== 'service'"
              label="库存"
              :width="searchColumnWidth('stock')"
              align="right"
              show-overflow-tooltip
              ><template #default="{ row }"
                >{{ Number(row.stock || 0) }}{{ row.unit }}</template
              ></ElTableColumn
            >
            <ElTableColumn
              label="价格"
              :width="searchColumnWidth('price')"
              align="right"
              show-overflow-tooltip
              ><template #default="{ row }">{{
                Number(row.sell_price || 0).toFixed(2)
              }}</template></ElTableColumn
            >
            <ElTableColumn
              v-if="activeSearch !== 'service'"
              label="最近效期"
              :width="searchColumnWidth('expiry')"
              show-overflow-tooltip
              ><template #default="{ row }">{{
                row.nearest_expiry_date?.slice(0, 10) || '—'
              }}</template></ElTableColumn
            >
            <template #empty>{{ loading ? '正在加载…' : '没有匹配的项目' }}</template>
          </ElTable>
          <ElPagination
            v-if="showSearchPagination"
            small
            :current-page="page"
            :page-size="pageSize"
            :total="total"
            layout="prev, pager, next"
            @current-change="changePage"
          />
        </div>
      </section>
    </Teleport>

    <DrugCatalogDialog
      v-model="showDrugCatalog"
      :initial-group="drugCatalogInitialGroup"
      :existing-drug-ids="items.flatMap((item) => (item.drugId ? [item.drugId] : []))"
      :existing-service-ids="services.map((item) => item.id)"
      @add="addCatalogDrugs"
    />
    <ElDialog v-model="showTemplates" title="处方模板" width="520px" append-to-body>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><div class="template-create"
          ><ElInput v-model="templateName" placeholder="模板名称" maxlength="40" /><ElButton
            :disabled="!items.length || !templateName.trim()"
            @click="saveTemplate"
            >将当前药品存为模板</ElButton
          ></div
        >
        <ElEmpty
          v-if="!templates.length"
          description="暂无模板，可将当前药品处方保存为模板"
          :image-size="60"
        />
        <div v-for="(entry, index) in templates" :key="index" class="template-entry"
          ><span>{{ entry.name }} · {{ entry.items.length }} 种药品</span
          ><ElButton link type="primary" :loading="applyingTemplate" @click="applyTemplate(entry)"
            >添加</ElButton
          ><ElButton link type="danger" @click="deleteTemplate(index)">删除</ElButton></div
        ></ElScrollbar
      >
    </ElDialog>
  </section>
</template>

<script setup lang="ts">
  import { herbalStockIssue } from '../utils/aiHerbalPrescription'
  import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
  import { ElMessage, ElMessageBox, useZIndex } from 'element-plus'
  import { useElementSize, useEventListener, useResizeObserver } from '@vueuse/core'
  import { fetchGetDrugList, fetchGetDrugDetail } from '@/api/drug'
  import { fetchClinicServiceItems } from '@/api/clinic-service-items'
  import DrugCatalogDialog from './DrugCatalogDialog.vue'
  import ClinicServiceEditor from '@/components/business/clinic-service-editor/index.vue'
  import PrescriptionDrugRows from './PrescriptionDrugRows.vue'
  import InfusionPrescriptionRows from './InfusionPrescriptionRows.vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    prescriptionKind,
    type PrescriptionKind,
    type PrescriptionLine,
    type PrescriptionService,
    type HerbalRegimen,
    type InfusionRegimen,
    type DrugResult,
    type CatalogEntry
  } from './prescriptionTypes'

  const props = defineProps<{ readonly: boolean }>()
  const editorElement = ref<HTMLElement>()
  const toolbarElement = ref<HTMLElement>()
  const setToolbarElement = (el: unknown) => {
    if (el instanceof HTMLElement) toolbarElement.value = el
  }
  const { width: toolbarWidth } = useElementSize(toolbarElement)
  const compactToolbar = computed(() => toolbarWidth.value > 0 && toolbarWidth.value <= 680)
  const emit = defineEmits<{ save: []; 'clear-herbal': [] }>()
  const items = defineModel<PrescriptionLine[]>({ required: true })
  const services = defineModel<PrescriptionService[]>('services', { required: true })
  const regimen = defineModel<HerbalRegimen>('regimen', { required: true })
  const showDrugCatalog = ref(false)
  const drugCatalogInitialGroup = ref('western')
  function openDrugCatalog(
    initialGroup = 'western',
    group?: number,
    groupRegimen?: InfusionRegimen
  ) {
    if (props.readonly) return
    closeSearch()
    drugCatalogInitialGroup.value = initialGroup
    if (initialGroup === 'infusion' && group != null) {
      infusionGroup.value = group
      if (groupRegimen) infusionRegimen.value = { ...groupRegimen }
    }
    showDrugCatalog.value = true
  }
  function addCatalogDrugs(entries: CatalogEntry[]) {
    if (props.readonly) return
    const drugs = entries.filter(
      (row) =>
        !row.service &&
        Number(row.stock || 0) > 0 &&
        !items.value.some((item) => item.drugId === row.id)
    )
    const projectRows = entries.filter(
      (row) => row.service?.enabled && !services.value.some((item) => item.id === row.id)
    )
    const newLines = drugs.map((drug) => {
      const line = toLine(drug, drug.catalogKind)
      if (drug.catalogKind === 'infusion') {
        const first = sectionLines('infusion').find(
          (item) => (item.groupNo || 1) === infusionGroup.value
        )
        const groupRegimen = first || infusionRegimen.value
        Object.assign(line, {
          usage: groupRegimen.usage || '静脉滴注',
          frequency: groupRegimen.frequency || '每天1次',
          days: groupRegimen.days || 1,
          dropRate: groupRegimen.dropRate || '60 滴/分钟'
        })
      }
      return line
    })
    items.value = [...items.value, ...newLines]
    services.value = [
      ...services.value,
      ...projectRows.map((row) => ({ ...row.service!, quantity: 1 }))
    ]
    showDrugCatalog.value = false
    if (drugs.length || projectRows.length)
      ElMessage.success(`已添加${drugs.length}种药品、${projectRows.length}项项目`)
  }
  const kinds: { key: PrescriptionKind; label: string; title: string; icon: string }[] = [
    { key: 'western', label: '成药', title: '成药处方', icon: 'ri:capsule-fill' },
    { key: 'infusion', label: '输注', title: '输注处方', icon: 'ri:syringe-fill' },
    { key: 'herbal', label: '中药', title: '中药处方', icon: 'ri:leaf-fill' },
    { key: 'external', label: '外治', title: '外治处方', icon: 'ri:heart-pulse-fill' },
    { key: 'service', label: '项目', title: '诊疗项目', icon: 'ri:hand-heart-fill' }
  ]
  const shown = ref<PrescriptionKind[]>(['western'])
  const visibleKinds = computed(() =>
    kinds.filter(
      (k) =>
        shown.value.includes(k.key) ||
        sectionLines(k.key).length ||
        (k.key === 'service' && services.value.length)
    )
  )
  const primarySectionKind = computed(() => {
    const first = visibleKinds.value[0]
    return first && first.key !== 'service' ? first : null
  })
  const isKindOpen = (kind: PrescriptionKind) => visibleKinds.value.some((k) => k.key === kind)
  const sectionLines = (kind: PrescriptionKind) =>
    items.value.filter((item) => prescriptionKind(item) === kind)
  const volumeOptions = computed(() =>
    [
      ...new Set(
        [50, 100, 150, 200, 250, 300, regimen.value.volume].filter(
          (value): value is number => typeof value === 'number'
        )
      )
    ].sort((a, b) => a - b)
  )
  const herbWeight = computed(() =>
    sectionLines('herbal').reduce((sum, item) => sum + (item.quantity || 0), 0)
  )
  const linePrice = (item: PrescriptionLine) =>
    (item.isSplitSale ? item.splitPrice || 0 : item.price || 0) * (item.quantity || 0)
  const herbalAmount = computed(() =>
    sectionLines('herbal').reduce((sum, item) => sum + linePrice(item), 0)
  )
  const addSection = (kind: PrescriptionKind) => {
    if (!shown.value.includes(kind)) shown.value.push(kind)
  }
  const removeLine = (item: PrescriptionLine) => {
    items.value = items.value.filter((line) => line !== item)
  }
  async function removeSection(kind: PrescriptionKind) {
    if (kind === 'service' && services.value.some((s) => s.feeId))
      return ElMessage.warning('已录入费用的诊疗项目请到收费板块处理')
    if (sectionLines(kind).length || (kind === 'service' && services.value.length)) {
      try {
        await ElMessageBox.confirm('删除该板块及其中已选择的项目？', '删除处方板块', {
          type: 'warning'
        })
      } catch {
        return
      }
    }
    items.value = items.value.filter((item) => prescriptionKind(item) !== kind)
    if (kind === 'herbal') emit('clear-herbal')
    if (kind === 'service') services.value = []
    shown.value = shown.value.filter((key) => key !== kind)
    closeSearch()
  }
  function handleMenu(command: string) {
    if (props.readonly) return
    const kind = kinds.find((item) => item.key === command)
    if (kind) addSection(kind.key)
  }

  const infusionGroup = ref(1)
  const infusionRegimen = ref<InfusionRegimen>({})
  function searchInfusionGroup(group: number, regimen: InfusionRegimen, event: Event) {
    if (props.readonly) return
    infusionGroup.value = group
    infusionRegimen.value = { ...regimen }
    openSearch('infusion', event)
  }
  const activeSearch = ref<PrescriptionKind | null>(null)
  const keyword = ref(''),
    searchError = ref('')
  const results = ref<DrugResult[]>([])
  const loading = ref(false),
    page = ref(1),
    total = ref(0),
    highlighted = ref(0)
  const pageSize = 30
  const searchPanelElement = ref<HTMLElement>()
  const activeSearchAnchor = ref<HTMLElement>()
  const searchViewport = computed(() =>
    editorElement.value?.closest<HTMLElement>('.medical-cards-wrapper')
  )
  const searchPanel = reactive({ left: 0, top: 0, width: 0, height: 0 })
  const searchZIndex = ref(0)
  const { nextZIndex } = useZIndex()
  const showSearchPagination = computed(
    () => activeSearch.value !== 'service' && total.value > pageSize
  )
  const searchTableHeight = computed(() =>
    Math.max(0, searchPanel.height - 2 - (showSearchPagination.value ? 40 : 0))
  )
  const searchColumnWidths = {
    name: 200,
    medicare: 90,
    manufacturer: 120,
    stock: 80,
    price: 70,
    expiry: 112
  }
  const preferredDrugResultWidth = Object.values(searchColumnWidths).reduce(
    (sum, width) => sum + width,
    0
  )
  const searchColumnWidth = (column: keyof typeof searchColumnWidths) => {
    const preferredTableWidth =
      activeSearch.value === 'service'
        ? searchColumnWidths.name + searchColumnWidths.price
        : preferredDrugResultWidth
    // 外框两侧各占 1px，列宽向下取整后由弹性列分配余量。
    const availableWidth = Math.max(1, searchPanel.width - 2)
    return Math.max(
      1,
      Math.floor(searchColumnWidths[column] * Math.min(1, availableWidth / preferredTableWidth))
    )
  }
  function updateSearchPanel(reserveRoom = false) {
    const anchor = activeSearchAnchor.value
    if (!anchor || !editorElement.value) return
    const editor = editorElement.value.getBoundingClientRect()
    const viewport = searchViewport.value?.getBoundingClientRect()
    const { clientWidth, clientHeight } = document.documentElement
    const left = Math.max(8, Math.ceil(editor.left))
    const right = Math.min(clientWidth - 8, Math.floor(editor.right))
    const viewportTop = Math.max(0, viewport?.top ?? 0)
    const bottom = Math.min(clientHeight, Math.floor(viewport?.bottom ?? clientHeight)) - 8
    let anchorBottom = anchor.getBoundingClientRect().bottom
    if (reserveRoom) {
      const scrollWrap = searchViewport.value?.querySelector<HTMLElement>(
        ':scope > .el-scrollbar__wrap'
      )
      const minResultHeight = Math.min(200, Math.max(0, (bottom - viewportTop) / 2))
      const missingRoom = Math.ceil(anchorBottom + 6 + minResultHeight - bottom)
      if (scrollWrap && missingRoom > 0) {
        scrollWrap.scrollTop += missingRoom
        anchorBottom = anchor.getBoundingClientRect().bottom
      }
    }
    const top = Math.ceil(anchorBottom + 6)
    Object.assign(searchPanel, {
      left,
      top,
      width: Math.max(0, right - left),
      height: anchorBottom > viewportTop ? Math.max(0, Math.min(320, bottom - top)) : 0
    })
  }
  useResizeObserver(
    () => [editorElement.value, searchViewport.value, activeSearchAnchor.value],
    () => updateSearchPanel()
  )
  useEventListener(window, 'resize', () => updateSearchPanel())
  useEventListener(
    window,
    'scroll',
    (event) => {
      if (event.target instanceof Node && searchPanelElement.value?.contains(event.target)) return
      updateSearchPanel()
    },
    { capture: true, passive: true }
  )
  let requestId = 0
  let disposed = false
  let searchTimer: ReturnType<typeof setTimeout> | undefined
  function closeSearch() {
    const focused = document.activeElement
    if (
      focused instanceof HTMLElement &&
      editorElement.value?.contains(focused) &&
      focused.closest('.rx-search')
    ) {
      focused.blur()
    }
    activeSearch.value = null
    activeSearchAnchor.value = undefined
    requestId++
    clearTimeout(searchTimer)
    loading.value = false
  }
  function openSearch(kind: PrescriptionKind, event: Event) {
    const anchor =
      event.target instanceof Element ? event.target.closest<HTMLElement>('.rx-search') : null
    if (props.readonly || !anchor || activeSearchAnchor.value === anchor) return
    clearTimeout(searchTimer)
    activeSearch.value = kind
    activeSearchAnchor.value = anchor
    keyword.value = ''
    page.value = 1
    total.value = 0
    searchZIndex.value = nextZIndex()
    updateSearchPanel(true)
    loadResults()
  }
  function searchChanged(value: string) {
    keyword.value = value
    page.value = 1
    requestId++
    results.value = []
    loading.value = true
    clearTimeout(searchTimer)
    searchTimer = setTimeout(loadResults, 300)
  }
  async function loadResults() {
    const kind = activeSearch.value
    if (!kind) return
    const id = ++requestId
    loading.value = true
    searchError.value = ''
    results.value = []
    try {
      let rows: DrugResult[], count: number
      if (kind === 'service') {
        const response = await fetchClinicServiceItems(true)
        rows = response.list
          .filter((s) => s.name.includes(keyword.value.trim()))
          .map((s) => ({ id: s.id, name: s.name, sell_price: s.price, service: s }))
        count = rows.length
      } else {
        const response = await fetchGetDrugList({
          page: page.value,
          size: pageSize,
          status: 1,
          keyword: keyword.value.trim() || undefined,
          prescription_kind: kind
        })
        rows = response.list as DrugResult[]
        count = response.total || 0
      }
      if (id !== requestId) return
      results.value = rows
      total.value = count
      highlighted.value = 0
    } catch {
      if (id === requestId) searchError.value = '加载失败，请重试'
    } finally {
      if (id === requestId) loading.value = false
    }
  }
  function changePage(value: number) {
    page.value = value
    loadResults()
  }
  function moveHighlight(delta: number) {
    highlighted.value = Math.max(0, Math.min(results.value.length - 1, highlighted.value + delta))
  }
  function selectHighlighted() {
    const row = results.value[highlighted.value]
    if (row) selectResult(row)
  }
  const resultRowClass = ({ row, rowIndex }: { row: DrugResult; rowIndex: number }) =>
    `${rowIndex === highlighted.value ? 'rx-highlight' : ''} ${!row.service && Number(row.stock || 0) <= 0 ? 'rx-unavailable' : ''}`
  function toLine(drug: DrugResult, kind: PrescriptionKind): PrescriptionLine {
    const herbal = kind === 'herbal'
    return {
      drugId: drug.id,
      name: drug.name,
      spec: drug.spec || '',
      quantity: herbal ? 10 : 1,
      unit: herbal ? 'g' : drug.unit || '盒',
      originalUnit: drug.unit || '盒',
      price: Number(drug.sell_price || 0),
      stock: Number(drug.stock || 0),
      categoryName: herbal ? '中草药' : drug.category?.name,
      prescriptionKind: kind,
      usage: kind === 'infusion' ? '静脉滴注' : drug.usage || '',
      dosage: drug.dosage || '',
      dosageUnit: drug.min_pack_unit || drug.unit || '',
      groupNo: kind === 'infusion' ? infusionGroup.value : 0,
      dropRate: kind === 'infusion' ? '60 滴/分钟' : undefined,
      skinTest: '',
      remark: '',
      frequency: kind === 'infusion' ? '每天1次' : drug.frequency || '',
      days: kind === 'infusion' ? 1 : 3,
      medicare_type: drug.medicare_type,
      allowSplitSale: drug.allow_split_sale === 1,
      splitPrice: Number(drug.split_price || 0),
      minPackQty: drug.min_pack_qty || 1,
      minPackUnit: drug.min_pack_unit || '片',
      isSplitSale: false
    }
  }
  function selectResult(drug: DrugResult) {
    if (props.readonly || !activeSearch.value || loading.value) return
    if (drug.service) {
      if (services.value.some((s) => s.id === drug.id))
        return ElMessage.info('已添加该项目，请调整次数')
      services.value = [...services.value, { ...drug.service, quantity: 1 }]
    } else {
      if (Number(drug.stock || 0) <= 0) return ElMessage.warning('该药品暂无库存')
      if (
        items.value.some(
          (item) =>
            item.drugId === drug.id &&
            (activeSearch.value !== 'infusion' ||
              (prescriptionKind(item) === 'infusion' &&
                (item.groupNo || 1) === infusionGroup.value))
        )
      )
        return ElMessage.info('已添加该药品，请调整数量')
      const line = toLine(drug, activeSearch.value)
      if (activeSearch.value === 'infusion') {
        const first = sectionLines('infusion').find(
          (item) => (item.groupNo || 1) === infusionGroup.value
        )
        const groupRegimen = first || infusionRegimen.value
        Object.assign(line, {
          usage: groupRegimen.usage || '静脉滴注',
          frequency: groupRegimen.frequency || '每天1次',
          days: groupRegimen.days || 1,
          dropRate: groupRegimen.dropRate || '60 滴/分钟'
        })
      }
      items.value = [...items.value, line]
    }
    closeSearch()
  }
  const isInsideSearch = (target: EventTarget | null) =>
    target instanceof Element &&
    (searchPanelElement.value?.contains(target) ||
      (editorElement.value?.contains(target) && target.closest('.rx-search')))

  useEventListener(document, 'pointerdown', (event) => {
    if (activeSearch.value && !isInsideSearch(event.target)) closeSearch()
  })
  useEventListener(document, 'focusin', (event) => {
    if (activeSearch.value && !isInsideSearch(event.target)) closeSearch()
  })

  watch(
    () => props.readonly,
    () => {
      closeSearch()
      if (props.readonly) showDrugCatalog.value = false
    }
  )
  onBeforeUnmount(() => {
    disposed = true
    closeSearch()
  })

  interface SavedTemplate {
    name: string
    items: PrescriptionLine[]
  }
  const workspace = useWorkspaceStore()
  const templateKey = computed(() => `prescription_templates_${workspace.type}_${workspace.id}`)
  const templates = ref<SavedTemplate[]>([])
  const showTemplates = ref(false),
    templateName = ref(''),
    applyingTemplate = ref(false)
  watch(showTemplates, (value) => {
    if (value) {
      try {
        templates.value = JSON.parse(localStorage.getItem(templateKey.value) || '[]')
      } catch {
        templates.value = []
      }
    }
  })
  function persistTemplates() {
    localStorage.setItem(templateKey.value, JSON.stringify(templates.value))
  }
  function saveTemplate() {
    templates.value.push({
      name: templateName.value.trim(),
      items: JSON.parse(JSON.stringify(items.value))
    })
    try {
      persistTemplates()
      templateName.value = ''
      ElMessage.success('模板已保存在此浏览器')
    } catch {
      templates.value.pop()
      ElMessage.error('模板保存失败')
    }
  }
  function deleteTemplate(index: number) {
    templates.value.splice(index, 1)
    persistTemplates()
  }
  async function applyTemplate(entry: SavedTemplate) {
    if (applyingTemplate.value) return
    applyingTemplate.value = true
    try {
      const pending = entry.items.filter(
        (line) => line.drugId && !items.value.some((item) => item.drugId === line.drugId)
      )
      const fresh = await Promise.all(
        pending.map(async (line) => {
          const drug = (await fetchGetDrugDetail(line.drugId!)) as DrugResult & { status: number }
          if (!drug.status || Number(drug.stock || 0) <= 0)
            throw new Error(`${line.name}已下架或无库存`)
          return {
            ...toLine(drug, prescriptionKind(line)),
            quantity: line.quantity,
            usage: line.usage,
            dosage: line.dosage,
            dosageUnit: line.dosageUnit,
            groupNo: line.groupNo,
            dropRate: line.dropRate,
            skinTest: line.skinTest,
            remark: line.remark,
            frequency: line.frequency,
            days: line.days
          }
        })
      )
      if (disposed) return
      items.value = [...items.value, ...fresh]
      showTemplates.value = false
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '模板药品加载失败')
    } finally {
      applyingTemplate.value = false
    }
  }
</script>

<style scoped lang="scss">
  :deep(.tcm-prescription-section) {
    padding: 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  :deep(.tcm-formula-header) {
    display: flex;
    gap: 12px;
    margin-bottom: 8px;
    font-weight: 600;
  }
  :deep(.tcm-herb-list) {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 8px;
  }
  :deep(.herb-main) {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  :deep(.herb-effect),
  :deep(.herb-count) {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  :deep(.tcm-meta) {
    margin-top: 10px;
    font-size: 13px;
  }
  .rx-editor {
    flex-shrink: 0;
    min-width: 0;
  }
  .rx-toolbar {
    box-sizing: border-box;
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 6px 12px;
    margin-bottom: 12px;
    background: var(--el-bg-color);
  }
  .rx-toolbar--unified {
    margin-bottom: 0;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border-bottom: 1px solid var(--el-border-color-lighter);
    border-radius: inherit;
    border-bottom-right-radius: 0;
    border-bottom-left-radius: 0;
  }
  .rx-section-title {
    display: inline-flex;
    flex-shrink: 0;
    gap: 6px;
    align-items: center;
    color: var(--el-text-color-primary);

    .kind-icon {
      margin-right: 0;
    }

    strong {
      font-size: 14px;
      font-weight: 600;
      line-height: 1.4;
      white-space: nowrap;
    }
  }
  .toolbar-divider {
    flex-shrink: 0;
    width: 1px;
    height: 14px;
    margin: 0 2px;
    background: var(--el-border-color-lighter);
  }
  .rx-toolbar :deep(.el-button) {
    --el-button-text-color: var(--el-text-color-regular);
    --el-button-border-color: transparent;
    --el-button-bg-color: transparent;
    --el-button-hover-text-color: var(--el-color-primary);
    --el-button-hover-border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    --el-button-hover-bg-color: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    --el-button-active-text-color: var(--el-color-primary);
    --el-button-active-border-color: var(--el-color-primary);
    --el-button-active-bg-color: color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    color: var(--el-button-text-color);
    background-color: var(--el-button-bg-color);
    border-color: var(--el-button-border-color);
  }
  .rx-toolbar :deep(.el-button.is-open) {
    color: var(--el-color-primary);
    background-color: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-color: color-mix(in srgb, var(--el-color-primary) 26%, transparent);
  }
  .rx-toolbar :deep(.el-button:not(.is-disabled):hover),
  .rx-toolbar :deep(.el-button:not(.is-disabled):focus-visible) {
    border-color: color-mix(in srgb, var(--el-color-primary) 42%, transparent);
  }
  .rx-toolbar strong {
    font-size: 14px;
    white-space: nowrap;
  }
  .rx-types {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    flex-shrink: 0;
    gap: 6px;
    margin-left: auto;
  }
  .rx-editor :deep(.el-button + .el-button) {
    margin-left: 0;
  }
  .kind-icon {
    margin-right: 6px;
    font-size: 15px;
  }
  .western {
    color: var(--el-color-primary);
  }
  .infusion {
    color: var(--el-color-primary-light-3);
  }
  .herbal {
    color: var(--el-color-success);
  }
  .external {
    color: var(--el-color-danger);
  }
  .service {
    color: var(--el-color-warning);
  }
  .rx-section {
    margin-bottom: 12px;
    overflow: hidden;
    background: var(--el-bg-color);
  }
  // 处方表格由单元格绘制边界，控件不再叠加独立的边框或焦点描边。
  .rx-section :deep(.el-input__wrapper),
  .rx-section :deep(.el-select__wrapper) {
    box-sizing: border-box;
    height: 100%;
    min-height: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    outline: none !important;
    box-shadow: none !important;
    background: transparent;
  }
  .rx-section :deep(.el-input__wrapper:hover),
  .rx-section :deep(.el-input__wrapper.is-focus),
  .rx-section :deep(.el-select__wrapper:hover),
  .rx-section :deep(.el-select__wrapper.is-focused) {
    background: var(--el-color-primary-light-9);
  }
  .rx-section :deep(.el-input-number .el-input) {
    height: 100%;
  }
  .rx-section-header {
    box-sizing: border-box;
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 6px 12px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border-bottom: 1px solid var(--el-border-color-lighter);
    font-size: 14px;
  }
  .section-actions {
    display: flex;
    gap: 4px;
    margin-left: auto;
  }
  .icon-button {
    min-width: 26px;
    padding: 4px;
    color: var(--el-text-color-secondary);
  }
  .herb-form {
    width: 64px;
    margin: 0 6px;
  }
  .herbal-regimen {
    display: flex;
    align-items: stretch;
    flex-wrap: wrap;
    min-height: 40px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    // 与上一排药品格底线重合，补齐末排空白区，保持单像素分隔。
    box-shadow: 0 -1px 0 var(--el-border-color-lighter);
    font-size: 13px;
  }
  .herbal-regimen > label {
    display: flex;
    align-items: center;
    padding: 0 12px;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .herbal-regimen > .el-select {
    width: 92px;
    height: 40px;
    border-right: 1px solid var(--el-border-color-lighter);
  }
  .herbal-regimen :deep(.el-select__wrapper) {
    min-height: 39px;
    padding: 0 8px;
    gap: 4px;
    font-size: 12px;
    box-shadow: none;
    background: transparent;
  }
  .herbal-regimen .el-input-number {
    width: 42px;
    height: auto;
    align-self: stretch;
  }
  .herbal-regimen :deep(.el-input-number.is-without-controls .el-input__wrapper) {
    padding: 0 2px;
    box-shadow: none;
    background: transparent;
  }
  .herbal-total {
    align-self: center;
    margin-left: auto;
    padding: 8px 12px;
    font-weight: 600;
    color: color-mix(in srgb, var(--el-color-primary) 75%, var(--el-text-color-primary));
  }
  .rx-search {
    display: flex;
    min-width: 0;
    min-height: 39px;
    border-radius: 0;
    overflow: hidden;
  }
  .rx-search > .el-input {
    height: auto;
    align-self: stretch;
  }
  .infusion-search {
    width: 100%;
    border-radius: 0;
  }
  .section-amount {
    align-self: center;
    flex-shrink: 0;
    margin-left: auto;
    padding: 0 12px;
    font-size: 13px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    color: color-mix(in srgb, var(--el-color-danger) 78%, var(--el-text-color-primary));
  }
  .search-leading {
    display: flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
    flex: 0 0 40px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
    color: var(--el-text-color-secondary);
    border-right: 1px solid var(--el-border-color-lighter);
    &:hover,
    &:focus-visible {
      color: var(--el-color-primary);
      background: var(--el-fill-color-light);
    }
  }
  .rx-search :deep(.el-input__wrapper) {
    border-radius: 0;
    padding: 0 12px;
    box-shadow: none;
    background: transparent;
    min-height: 39px;
  }
  .rx-search.active :deep(.el-input__wrapper),
  .rx-search :deep(.el-input__wrapper:hover) {
    background: var(--el-color-primary-light-9);
  }
  .rx-lines {
    display: flex;
    flex-direction: column;
  }
  .herb-lines {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
  .herbal-section {
    container-type: inline-size;
  }
  .herb-lines .herb-cell {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: space-between;
    gap: 6px;
    min-width: 0;
    min-height: 64px;
    padding: 8px 10px 8px 12px;
    border-right: 1px solid var(--el-border-color-lighter);
    transition: background 0.16s ease;

    &:nth-child(4n) {
      border-right: 0;
    }

    &:hover {
      background: color-mix(in srgb, var(--el-color-primary) 3%, transparent);
    }

    .herb-cell-head {
      display: flex;
      gap: 6px;
      align-items: center;
      justify-content: space-between;
      min-width: 0;
    }

    .herb-name {
      flex: 1;
      min-width: 0;
      overflow: hidden;
      font-size: 13px;
      font-weight: 500;
      line-height: 1.4;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .herb-remove-btn {
      display: inline-flex;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      width: 20px;
      height: 20px;
      padding: 0;
      font-size: 13px;
      color: var(--el-text-color-placeholder);
      cursor: pointer;
      background: transparent;
      border: 0;
      border-radius: 50%;
      outline: none;
      opacity: 0.48;
      transition:
        opacity 0.16s ease,
        color 0.16s ease,
        background 0.16s ease;

      &:hover,
      &:focus-visible {
        color: var(--el-color-danger);
        background: var(--el-color-danger-light-9);
        opacity: 1;
      }
    }

    &:hover .herb-remove-btn,
    &:focus-within .herb-remove-btn {
      color: var(--el-text-color-secondary);
      opacity: 1;
    }

    .herb-cell-foot {
      display: flex;
      gap: 6px;
      align-items: center;
      justify-content: space-between;
      min-width: 0;
    }

    .herb-meta {
      display: flex;
      flex: 1;
      flex-wrap: wrap;
      gap: 2px 6px;
      align-items: center;
      min-width: 0;

      small {
        font-size: 11px;
        line-height: 1.3;
        color: var(--el-text-color-secondary);
        overflow-wrap: anywhere;
      }
    }

    .herb-qty {
      display: inline-flex;
      flex-shrink: 0;
      gap: 3px;
      align-items: center;
    }

    .el-input-number {
      width: 56px;
      height: 24px;
    }

    :deep(.el-input__wrapper) {
      height: 24px;
      padding: 0 4px;
      background: transparent;
      box-shadow: none;
    }

    :deep(.el-input__inner) {
      font-size: 13px;
      font-variant-numeric: tabular-nums;
      text-align: right;
    }

    .herb-unit {
      flex-shrink: 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }
  .herb-stock-error {
    display: block;
    color: var(--el-color-danger);
    font-size: 11px;
    line-height: 1.4;
  }
  .herb-no-stock .herb-name {
    color: var(--el-color-danger);
  }
  .herb-no-stock {
    background: var(--el-color-danger-light-9);
  }
  .herb-warning {
    flex-shrink: 0;
    color: var(--el-color-warning);
  }
  .herbal-section .rx-search > .el-input {
    flex: 0 1 76%;
    min-width: 0;
  }
  .herbal-readonly-total {
    padding: 10px 12px;
    text-align: right;
    font-size: 13px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: color-mix(in srgb, var(--el-color-danger) 78%, var(--el-text-color-primary));
  }
  .herbal-regimen > .herbal-volume {
    width: 116px;
  }
  .herbal-regimen > label {
    padding: 0 10px;
  }
  .herbal-regimen > .el-select:not(.herbal-volume) {
    width: 84px;
  }
  @container (max-width: 640px) {
    .herbal-section .rx-search > .el-input {
      flex: 1;
    }
    .herb-lines {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .herb-lines .herb-cell:nth-child(2n) {
      border-right: 0;
    }
  }
  @container (max-width: 360px) {
    .herb-lines {
      grid-template-columns: minmax(0, 1fr);
    }
    .herb-lines .herb-cell {
      border-right: 0;
    }
  }
  .rx-line {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    font-size: 13px;
  }
  .line-name {
    flex: 1;
    min-width: 0;
  }
  .line-name strong {
    font-weight: 500;
  }
  .line-name small {
    display: block;
    color: var(--el-text-color-secondary);
  }
  .rx-line .el-input-number {
    width: 90px;
    flex-shrink: 0;
  }
  .line-price {
    min-width: 58px;
    text-align: right;
  }

  .rx-total {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding: 0 12px 12px;
    color: var(--el-text-color-secondary);
  }
  .rx-total strong {
    color: var(--el-color-danger);
  }
  .template-create,
  .template-entry {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }
  .template-entry > span {
    flex: 1;
  }
  @media (max-width: 760px) {
    .rx-toolbar {
      flex-wrap: wrap;
    }
    .rx-types {
      margin-left: 0;
      width: 100%;
    }
    .rx-line {
      flex-wrap: wrap;
    }
    .herbal-total {
      margin-left: 0;
    }
  }
</style>

<style lang="scss">
  .rx-search-popper {
    position: fixed;
    box-sizing: border-box;
    overflow: hidden;
    background-color: var(--el-bg-color-overlay);
    border: 1px solid var(--art-card-border, var(--el-border-color-light));
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    box-shadow: var(--el-box-shadow);
  }
  .rx-search-popper .el-scrollbar__wrap {
    overscroll-behavior: contain;
  }
  .rx-search-popper .el-table {
    --el-table-header-bg-color: var(--el-fill-color-light);
    --el-table-row-hover-bg-color: var(--el-color-primary-light-8);
    border: 0 !important;
    border-radius: 0 !important;
    font-size: 13px;
  }
  .rx-search-popper .el-table .el-table__cell {
    padding: 9px 0;
    border-bottom: none;
  }
  .rx-search-popper .rx-highlight {
    --el-table-tr-bg-color: var(--el-color-primary-light-8);
  }
  .rx-search-popper .el-table__row.rx-unavailable {
    color: var(--el-text-color-placeholder);
    cursor: not-allowed;
  }
  .rx-search-popper .el-table__row {
    cursor: pointer;
  }
  .rx-search-popper .result-spec {
    margin-left: 6px;
    color: var(--el-text-color-secondary);
  }
  .rx-search-popper .search-message {
    padding: 24px;
    text-align: center;
    color: var(--el-text-color-secondary);
  }
  .rx-search-popper .el-pagination {
    justify-content: flex-end;
    padding: 6px 10px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
</style>
