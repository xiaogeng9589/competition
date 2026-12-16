<template>
  <section ref="editorElement" class="rx-editor" aria-label="开处方">
    <header v-if="!primarySectionKind" class="rx-toolbar art-card-xs">
      <strong>开处方</strong>
      <ElButton
        v-if="!templateMode"
        size="small"
        :disabled="readonly"
        title="处方模板"
        @click="showTemplates = true"
        >模板</ElButton
      >
      <ElButton
        v-if="!templateMode"
        class="icon-button"
        size="small"
        :disabled="readonly"
        title="暂存病历与处方"
        aria-label="暂存病历与处方"
        @click="emit('save')"
        ><ArtSvgIcon icon="ri:save-line"
      /></ElButton>
      <ElDropdown
        class="rx-types-dropdown"
        trigger="click"
        placement="bottom-end"
        :disabled="readonly"
        @command="(cmd: PrescriptionKind) => addSection(cmd)"
      >
        <ElButton
          size="small"
          class="rx-types-trigger"
          :disabled="readonly"
          title="添加处方或诊疗项目"
        >
          <ArtSvgIcon icon="ri:add-line" class="trigger-icon" />处方
          <ArtSvgIcon icon="ri:arrow-down-s-line" class="trigger-arrow" />
        </ElButton>
        <template #dropdown>
          <ElDropdownMenu class="rx-types-menu">
            <ElDropdownItem
              v-for="kind in kinds"
              :key="kind.key"
              :command="kind.key"
              :class="{ 'is-open': isKindOpen(kind.key) }"
            >
              <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />
              <span class="rx-type-item-label">{{ kind.label }}</span>
              <ArtSvgIcon
                v-if="isKindOpen(kind.key)"
                icon="ri:check-line"
                class="rx-type-item-check"
              />
            </ElDropdownItem>
          </ElDropdownMenu>
        </template>
      </ElDropdown>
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
        <header v-if="primarySectionKind?.key === kind.key" class="rx-toolbar rx-toolbar--unified">
          <div class="rx-section-title">
            <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />
            <strong>{{ kind.title }}</strong>
          </div>
          <template v-if="kind.key === 'herbal'">
            <ElTooltip
              :disabled="readonly"
              content="点击切换饮片 / 颗粒"
              placement="top"
              :show-after="200"
            >
              <ElSelect
                v-model="regimen.form"
                size="small"
                class="herb-form"
                :disabled="readonly"
                @change="handleHerbalFormChange"
                ><ElOption label="饮片" value="饮片" /><ElOption label="颗粒" value="颗粒"
              /></ElSelect>
            </ElTooltip>
            <div
              v-if="regimen.form === '饮片'"
              class="herb-process-group"
              role="group"
              aria-label="煎制方式"
            >
              <button
                v-for="mode in HERBAL_PROCESSING_OPTIONS"
                :key="mode"
                type="button"
                class="herb-process-pill"
                :class="{ 'is-active': activeProcessingMethod === mode }"
                :disabled="readonly"
                @click="setProcessingMethod(mode)"
              >
                {{ mode }}
              </button>
            </div>
          </template>
          <span class="toolbar-divider" aria-hidden="true" />
          <ElButton size="small" :disabled="readonly" title="处方模板" @click="showTemplates = true"
            >模板</ElButton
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
          <ElDropdown
            class="rx-types-dropdown"
            trigger="click"
            placement="bottom-end"
            :disabled="readonly"
            @command="(cmd: PrescriptionKind) => addSection(cmd)"
          >
            <ElButton
              size="small"
              class="rx-types-trigger"
              :disabled="readonly"
              title="添加处方或诊疗项目"
            >
              <ArtSvgIcon icon="ri:add-line" class="trigger-icon" />处方
              <ArtSvgIcon icon="ri:arrow-down-s-line" class="trigger-arrow" />
            </ElButton>
            <template #dropdown>
              <ElDropdownMenu class="rx-types-menu">
                <ElDropdownItem
                  v-for="itemKind in kinds"
                  :key="itemKind.key"
                  :command="itemKind.key"
                  :class="{ 'is-open': isKindOpen(itemKind.key) }"
                >
                  <ArtSvgIcon :icon="itemKind.icon" :class="['kind-icon', itemKind.key]" />
                  <span class="rx-type-item-label">{{ itemKind.label }}</span>
                  <ArtSvgIcon
                    v-if="isKindOpen(itemKind.key)"
                    icon="ri:check-line"
                    class="rx-type-item-check"
                  />
                </ElDropdownItem>
              </ElDropdownMenu>
            </template>
          </ElDropdown>
        </header>

        <header v-else class="rx-section-header">
          <div class="rx-section-title">
            <ArtSvgIcon :icon="kind.icon" :class="['kind-icon', kind.key]" />
            <strong>{{ kind.title }}</strong>
          </div>
          <template v-if="kind.key === 'herbal'">
            <ElTooltip
              :disabled="readonly"
              content="点击切换饮片 / 颗粒"
              placement="top"
              :show-after="200"
            >
              <ElSelect
                v-model="regimen.form"
                size="small"
                class="herb-form"
                :disabled="readonly"
                @change="handleHerbalFormChange"
                ><ElOption label="饮片" value="饮片" /><ElOption label="颗粒" value="颗粒"
              /></ElSelect>
            </ElTooltip>
            <div
              v-if="regimen.form === '饮片'"
              class="herb-process-group"
              role="group"
              aria-label="煎制方式"
            >
              <button
                v-for="mode in HERBAL_PROCESSING_OPTIONS"
                :key="mode"
                type="button"
                class="herb-process-pill"
                :class="{ 'is-active': activeProcessingMethod === mode }"
                :disabled="readonly"
                @click="setProcessingMethod(mode)"
              >
                {{ mode }}
              </button>
            </div>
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
            :class="{
              'herb-no-stock': herbalStockIssue(item),
              'herb-has-conflict': herbalConflictNames.has(item.name)
            }"
          >
            <div class="herb-main-col">
              <div class="herb-title-line">
                <strong class="herb-name" :title="item.name">{{ item.name }}</strong>
                <small v-if="item.spec" class="herb-spec">{{ item.spec }}</small>
              </div>
              <div
                v-if="
                  herbalStockIssue(item) || item.remark || (!readonly && regimen.form === '饮片')
                "
                class="herb-sub-line"
              >
                <span v-if="herbalStockIssue(item)" class="herb-stock-error" role="status">{{
                  herbalStockIssue(item)
                }}</span>
                <ElPopover
                  v-if="!readonly && regimen.form === '饮片'"
                  trigger="click"
                  placement="bottom-start"
                  :width="284"
                  :show-arrow="false"
                  popper-class="herb-footnote-popper"
                >
                  <template #reference>
                    <button
                      type="button"
                      class="herb-footnote-trigger"
                      :class="{ 'has-value': !!item.remark }"
                      :title="item.remark ? `煎法：${item.remark}（点击修改）` : '设置特殊煎法'"
                    >
                      {{ item.remark || '+ 煎法' }}
                    </button>
                  </template>
                  <div class="herb-footnote-panel">
                    <div class="herb-footnote-header">
                      <span>{{ item.name }} · 特殊煎法</span>
                      <button
                        v-if="item.remark"
                        type="button"
                        class="herb-footnote-clear"
                        @click="item.remark = ''"
                      >
                        清除
                      </button>
                    </div>
                    <div class="herb-footnote-grid">
                      <button
                        v-for="note in HERBAL_DECOCTION_FOOTNOTES"
                        :key="note"
                        type="button"
                        class="herb-footnote-option"
                        :class="{ 'is-active': item.remark === note }"
                        @click="item.remark = item.remark === note ? '' : note"
                      >
                        {{ note }}
                      </button>
                    </div>
                  </div>
                </ElPopover>
                <span v-else-if="item.remark" class="herb-footnote-pill">{{ item.remark }}</span>
              </div>
            </div>
            <ElTooltip
              :disabled="readonly"
              content="点击输入单剂用量"
              placement="top"
              :show-after="250"
            >
              <div
                class="herb-qty"
                :class="{ 'is-editable': !readonly }"
                @click="focusChildInput($event)"
              >
                <ElInputNumber
                  v-model="item.quantity"
                  :min="0.1"
                  :max="9999"
                  :step="1"
                  size="small"
                  controls-position="right"
                  :controls="false"
                  placeholder="用量"
                  :disabled="readonly"
                  :aria-label="`${item.name}数量`"
                  @focus="selectInputValue"
                  @keydown.enter.prevent="focusHerbalSearch"
                />
              </div>
            </ElTooltip>
            <div
              class="herb-unit-cell"
              :class="{
                'is-switchable': canSwitchHerbUnit(item) && !readonly,
                'is-split': item.isSplitSale
              }"
            >
              <ElDropdown
                v-if="canSwitchHerbUnit(item) && !readonly"
                trigger="click"
                placement="bottom-end"
                popper-class="rx-unit-dropdown"
                @command="selectHerbUnit(item, $event === 'split')"
              >
                <button
                  type="button"
                  class="herb-unit-trigger"
                  :aria-label="`${item.name}单位，当前${displayHerbUnit(item)}`"
                  title="点击切换整装 / 拆零单位"
                >
                  <span class="herb-unit">{{ displayHerbUnit(item) }}</span>
                </button>
                <template #dropdown>
                  <ElDropdownMenu>
                    <ElDropdownItem command="whole" :disabled="!item.isSplitSale">
                      <span class="rx-unit-option">
                        <span class="rx-unit-label">{{
                          item.originalUnit || item.unit || 'g'
                        }}</span>
                        <span class="rx-unit-badge">整装</span>
                        <span class="rx-unit-price">¥{{ Number(item.price || 0).toFixed(2) }}</span>
                      </span>
                    </ElDropdownItem>
                    <ElDropdownItem command="split" :disabled="Boolean(item.isSplitSale)">
                      <span class="rx-unit-option">
                        <span class="rx-unit-label">{{ item.minPackUnit }}</span>
                        <span class="rx-unit-badge is-split">拆零</span>
                        <span class="rx-unit-price"
                          >¥{{ Number(item.splitPrice || 0).toFixed(2) }}</span
                        >
                      </span>
                    </ElDropdownItem>
                  </ElDropdownMenu>
                </template>
              </ElDropdown>
              <span v-else class="herb-unit">{{ displayHerbUnit(item) }}</span>
              <button
                v-if="!readonly"
                type="button"
                class="herb-remove-btn"
                :aria-label="`移除${item.name}`"
                :title="`移除${item.name}`"
                @click.stop="removeLine(item)"
              >
                <ArtSvgIcon icon="ri:delete-bin-line" />
              </button>
            </div>
          </div>
        </div>

        <!-- 中药用法与剂数汇总栏（紧贴药格下方，搜索栏置于最底） -->
        <div
          v-if="kind.key === 'herbal'"
          class="herbal-regimen"
          :class="{ 'has-search': !readonly }"
        >
          <ElTooltip
            :disabled="readonly"
            content="点击输入中药剂数"
            placement="top"
            :show-after="250"
          >
            <label
              class="herbal-doses-label"
              :class="{ 'is-editable': !readonly }"
              @click="focusChildInput($event)"
            >
              <span>共</span>
              <span class="herbal-doses-box">
                <ElInputNumber
                  v-model="regimen.doses"
                  :min="1"
                  :max="99"
                  :controls="false"
                  :disabled="readonly"
                  aria-label="中药剂数"
                  @focus="selectInputValue"
                />
              </span>
              <span>剂</span>
            </label>
          </ElTooltip>
          <ElTooltip
            :disabled="readonly"
            content="点击选择服药方式"
            placement="top"
            :show-after="250"
          >
            <ElSelect v-model="regimen.usage" :disabled="readonly" aria-label="中药用法"
              ><ElOption v-for="v in ['煎服', '冲服', '外用']" :key="v" :label="v" :value="v"
            /></ElSelect>
          </ElTooltip>
          <ElTooltip
            :disabled="readonly"
            content="点击选择每日剂数"
            placement="top"
            :show-after="250"
          >
            <ElSelect
              v-model="regimen.dailyDoses"
              :disabled="readonly"
              aria-label="每日中药剂数"
              placeholder="每日剂数待核实"
              ><ElOption v-for="v in [1, 2]" :key="v" :label="`1日${v}剂`" :value="v"
            /></ElSelect>
          </ElTooltip>
          <ElTooltip
            :disabled="readonly"
            content="点击选择服用频次"
            placement="top"
            :show-after="250"
          >
            <ElSelect v-model="regimen.frequency" :disabled="readonly" aria-label="中药频次"
              ><ElOption v-for="v in ['1日1次', '1日2次', '1日3次']" :key="v" :label="v" :value="v"
            /></ElSelect>
          </ElTooltip>
          <ElTooltip
            v-if="regimen.usage !== '外用'"
            :disabled="readonly"
            content="点击选择每次服量"
            placement="top"
            :show-after="250"
          >
            <ElSelect
              v-model="regimen.volume"
              :disabled="readonly"
              aria-label="每次毫升数"
              placeholder="每次服量待核实"
              class="herbal-volume"
              ><ElOption v-for="v in volumeOptions" :key="v" :label="`每次${v}ml`" :value="v"
            /></ElSelect>
          </ElTooltip>
          <div class="herbal-summary">
            <span class="herbal-count">共 {{ herbalCount }} 味</span>
            <template v-if="herbQuantitySummary">
              <span class="herbal-sep">·</span>
              <span class="herbal-weight">单剂 {{ herbQuantitySummary }}</span>
            </template>
            <span v-if="herbalDoses > 1" class="herbal-unit-price">
              单剂 ¥{{ herbalAmount.toFixed(2) }}
            </span>
            <strong class="herbal-price">¥{{ herbalTotalAmount.toFixed(2) }}</strong>
          </div>
        </div>

        <!-- 中药加药搜索栏置于最底部，与其余处方板块统一 -->
        <div
          v-if="!readonly && kind.key === 'herbal'"
          class="rx-search herbal-search"
          :class="{ active: activeSearch === 'herbal' }"
        >
          <button
            type="button"
            class="search-leading"
            title="药品目录"
            aria-label="药品目录"
            @click.stop="openDrugCatalog('herbal')"
            ><ArtSvgIcon icon="ri:file-list-2-line"
          /></button>
          <ElInput
            ref="herbalSearchInputRef"
            :model-value="activeSearch === 'herbal' ? keyword : ''"
            placeholder="输入中药名称 / 编码 / 医保码搜索，回车添加后直接输入用量"
            @focus="openSearch('herbal', $event)"
            @click="openSearch('herbal', $event)"
            @update:model-value="searchChanged"
            @keydown.down.prevent="moveHighlight(1)"
            @keydown.up.prevent="moveHighlight(-1)"
            @keydown.enter.prevent="selectHighlighted"
            @keydown.esc="closeSearch()"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
        </div>

        <!-- 十八反 / 十九畏配伍禁忌实时提醒 -->
        <div
          v-if="kind.key === 'herbal' && herbalAlerts.length"
          class="herbal-safety-bar"
          role="alert"
        >
          <div
            v-for="alert in herbalAlerts"
            :key="`${alert.type}-${alert.herbs.join('-')}`"
            class="herbal-safety-item"
            :class="`is-${alert.level}`"
          >
            <ArtSvgIcon icon="ri:alarm-warning-fill" class="safety-icon" />
            <span class="safety-tag">{{ alert.type }}</span>
            <span>{{ alert.message }}</span>
          </div>
        </div>

        <div
          v-if="!readonly && kind.key !== 'infusion' && kind.key !== 'herbal'"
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
            placeholder="请输入药品名称、编码搜索"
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
              sectionLines(kind.key)
                .reduce((sum, item) => sum + linePrice(item), 0)
                .toFixed(2)
            }}
          </span>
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
                }}</small
                ><ElTag
                  v-if="isDrugAlreadyAdded(row, activeSearch)"
                  size="small"
                  type="info"
                  effect="plain"
                  class="result-added-tag"
                  >已添加</ElTag
                ></template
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
    <PrescriptionTemplateDialog
      v-if="!templateMode"
      v-model:visible="showTemplates"
      :editor-component="selfEditorComponent"
      :personal-store="personalTemplateStore"
      :clinic-store="clinicTemplateStore"
      :current-items="items"
      :current-services="services"
      :current-regimen="regimen"
      :applying-id="applyingTemplateId"
      @update:personal-store="updatePersonalTemplateStore"
      @update:clinic-store="updateClinicTemplateStore"
      @apply="applyTemplate"
    />
  </section>
</template>

<script setup lang="ts">
  import { herbalStockIssue } from '../utils/aiHerbalPrescription'
  import { computed, getCurrentInstance, onBeforeUnmount, reactive, ref, watch, type Component } from 'vue'
  import { ElMessage, ElMessageBox, useZIndex } from 'element-plus'
  import { useEventListener, useResizeObserver } from '@vueuse/core'
  import { fetchGetDrugList, fetchGetDrugDetail } from '@/api/drug'
  import { fetchClinicServiceItems } from '@/api/clinic-service-items'
  import DrugCatalogDialog from './DrugCatalogDialog.vue'
  import PrescriptionTemplateDialog from './PrescriptionTemplateDialog.vue'
  import {
    DEFAULT_CLINIC_FOLDERS,
    DEFAULT_PERSONAL_FOLDERS,
    buildDefaultClinicTemplates,
    buildDefaultPersonalTemplates,
    type PrescriptionTemplateRecord,
    type ScopeTemplateStore
  } from '../config/prescriptionTemplates'
  import ClinicServiceEditor from '@/components/business/clinic-service-editor/index.vue'
  import PrescriptionDrugRows from './PrescriptionDrugRows.vue'
  import InfusionPrescriptionRows from './InfusionPrescriptionRows.vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useUserStore } from '@/store/modules/user'
  import {
    HERBAL_DECOCTION_FOOTNOTES,
    HERBAL_PROCESSING_OPTIONS,
    detectHerbalConflicts,
    formatHerbWeight,
    type HerbalProcessingMethod
  } from '../utils/herbalSafety'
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

  const props = withDefaults(defineProps<{ readonly: boolean; templateMode?: boolean }>(), {
    templateMode: false
  })
  const selfEditorComponent = getCurrentInstance()?.type as Component | undefined
  const editorElement = ref<HTMLElement>()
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
          usage: first?.usage || line.usage || groupRegimen.usage || '静脉滴注',
          frequency: first?.frequency || line.frequency || groupRegimen.frequency || '每天1次',
          days: first?.days || line.days || groupRegimen.days || 1,
          dropRate: first?.dropRate || groupRegimen.dropRate || '60 滴/分钟'
        })
      }
      return line
    })
    items.value = [...items.value, ...newLines]
    services.value = [
      ...services.value,
      ...projectRows.map((row) => ({
        ...row.service!,
        quantity: 1,
        frequency: '1日1次',
        days: 1,
        remark: ''
      }))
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
  const shown = ref<PrescriptionKind[]>(props.templateMode ? [] : ['western'])
  const visibleKinds = computed(() =>
    kinds.filter(
      (k) =>
        shown.value.includes(k.key) ||
        sectionLines(k.key).length ||
        (k.key === 'service' && services.value.length)
    )
  )
  const primarySectionKind = computed(() => {
    if (props.templateMode) return null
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
  const herbalLines = computed(() => sectionLines('herbal'))
  const herbalCount = computed(() => herbalLines.value.length)
  const herbalDoses = computed(() => Math.max(1, Number(regimen.value.doses || 1)))
  const herbQuantitySummary = computed(() => {
    const totals = new Map<string, number>()
    for (const item of herbalLines.value) {
      const qty = Number(item.quantity || 0)
      if (!Number.isFinite(qty) || qty <= 0) continue
      const unit = displayHerbUnit(item)
      totals.set(unit, (totals.get(unit) || 0) + qty)
    }
    return [...totals.entries()]
      .map(([unit, total]) => `${formatHerbWeight(total)}${unit}`)
      .join(' + ')
  })
  const linePrice = (item: PrescriptionLine) =>
    (item.isSplitSale ? item.splitPrice || 0 : item.price || 0) * (item.quantity || 0)
  const herbalAmount = computed(() =>
    herbalLines.value.reduce((sum, item) => sum + linePrice(item), 0)
  )
  const herbalTotalAmount = computed(() => herbalAmount.value * herbalDoses.value)
  const herbalAlerts = computed(() => detectHerbalConflicts(herbalLines.value))
  const herbalConflictNames = computed(() => {
    const names = new Set<string>()
    herbalAlerts.value.forEach((alert) => {
      names.add(alert.herbs[0])
      names.add(alert.herbs[1])
    })
    return names
  })
  const activeProcessingMethod = computed<HerbalProcessingMethod>(() => {
    if (regimen.value.processingMethod) return regimen.value.processingMethod
    return regimen.value.processing ? '代煎' : '自煎'
  })
  function setProcessingMethod(mode: HerbalProcessingMethod) {
    if (props.readonly) return
    regimen.value.processingMethod = mode
    regimen.value.processing = mode !== '自煎'
  }
  function handleHerbalFormChange(form: string) {
    if (form === '颗粒') {
      regimen.value.usage = '冲服'
      regimen.value.processingMethod = '自煎'
      regimen.value.processing = false
    } else if (form === '饮片' && regimen.value.usage === '冲服') {
      regimen.value.usage = '煎服'
    }
  }
  const herbalSearchInputRef = ref<any>()
  function focusHerbalSearch() {
    const target = Array.isArray(herbalSearchInputRef.value)
      ? herbalSearchInputRef.value[0]
      : herbalSearchInputRef.value
    target?.focus?.()
  }
  function focusLastHerbQty() {
    nextTick(() => {
      const inputs = editorElement.value?.querySelectorAll<HTMLInputElement>(
        '.herb-lines .herb-qty input'
      )
      const last = inputs?.[inputs.length - 1]
      if (last) {
        last.focus()
        last.select()
      }
    })
  }
  function focusChildInput(event: MouseEvent) {
    if (props.readonly) return
    const container = event.currentTarget as HTMLElement | null
    const input = container?.querySelector<HTMLInputElement>('input')
    if (input && document.activeElement !== input) {
      input.focus()
      input.select()
    }
  }
  function selectInputValue(event: FocusEvent) {
    const target = event.target as HTMLInputElement | null
    target?.select?.()
  }
  function displayHerbUnit(item: PrescriptionLine): string {
    return (item.isSplitSale ? item.minPackUnit : item.unit) || item.originalUnit || 'g'
  }
  function canSwitchHerbUnit(item: PrescriptionLine): boolean {
    const baseUnit = item.originalUnit || item.unit || 'g'
    return Boolean(item.allowSplitSale && item.minPackUnit && item.minPackUnit !== baseUnit)
  }
  function selectHerbUnit(item: PrescriptionLine, isSplit: boolean) {
    if (props.readonly || !canSwitchHerbUnit(item)) return
    item.isSplitSale = isSplit
    item.unit = isSplit ? item.minPackUnit : item.originalUnit || item.unit || 'g'
  }

  let syncingHerbalUnits = false
  async function syncHerbalInventoryUnits() {
    if (props.readonly || syncingHerbalUnits) return
    const targetIds = [
      ...new Set(
        herbalLines.value
          .map((item) => item.drugId)
          .filter((id): id is number => typeof id === 'number' && id > 0)
      )
    ]
    if (!targetIds.length) return
    syncingHerbalUnits = true
    try {
      const res = await fetchGetDrugList({
        prescription_kind: 'herbal',
        status: 1,
        page: 1,
        size: 200
      })
      if (disposed) return
      const drugMap = new Map<number, DrugResult>(
        ((res?.list || []) as DrugResult[]).map((drug) => [drug.id, drug])
      )
      for (const item of herbalLines.value) {
        if (!item.drugId) continue
        const drug = drugMap.get(item.drugId)
        if (!drug) continue
        const invUnit = drug.unit || 'g'
        const allowSplit = drug.allow_split_sale === 1
        const minPackUnit = drug.min_pack_unit || invUnit
        item.originalUnit = invUnit
        item.allowSplitSale = allowSplit
        item.minPackUnit = minPackUnit
        item.minPackQty = drug.min_pack_qty || 1
        item.splitPrice = Number(drug.split_price || 0)
        if (item.isSplitSale && allowSplit && minPackUnit && minPackUnit !== invUnit) {
          item.unit = minPackUnit
        } else {
          item.isSplitSale = false
          item.unit = invUnit
        }
        item.dosageUnit = drug.dosage_unit || drug.medicine?.default_dosage_unit || item.unit
      }
    } catch {
      // 忽略静默同步失败，保留已有单位
    } finally {
      syncingHerbalUnits = false
    }
  }

  const herbalDrugIdsKey = computed(() =>
    herbalLines.value
      .map((item) => item.drugId || '')
      .filter(Boolean)
      .join(',')
  )
  watch(
    () => [props.readonly, herbalDrugIdsKey.value],
    ([isReadonly, key]) => {
      if (!isReadonly && key) void syncHerbalInventoryUnits()
    },
    { immediate: true }
  )
  onActivated(() => {
    if (!props.readonly && herbalDrugIdsKey.value) void syncHerbalInventoryUnits()
  })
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
  function isDrugAlreadyAdded(row: DrugResult, kind: PrescriptionKind | null): boolean {
    if (!kind) return false
    if (row.service) return services.value.some((s) => s.id === row.id)
    if (kind === 'infusion') {
      return items.value.some(
        (item) =>
          item.drugId === row.id &&
          prescriptionKind(item) === 'infusion' &&
          (item.groupNo || 1) === infusionGroup.value
      )
    }
    return items.value.some((item) => item.drugId === row.id)
  }
  function selectedDrugIdsForSearch(kind: PrescriptionKind): number[] {
    const matched =
      kind === 'infusion'
        ? items.value.filter(
            (item) =>
              prescriptionKind(item) === 'infusion' && (item.groupNo || 1) === infusionGroup.value
          )
        : items.value
    return [...new Set(matched.flatMap((item) => (item.drugId ? [item.drugId] : [])))]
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
        const deprioritizeIds = selectedDrugIdsForSearch(kind)
        const response = await fetchGetDrugList({
          page: page.value,
          size: pageSize,
          status: 1,
          keyword: keyword.value.trim() || undefined,
          prescription_kind: kind,
          deprioritize_ids: deprioritizeIds.length ? deprioritizeIds.join(',') : undefined
        })
        rows = response.list as DrugResult[]
        count = response.total || 0
      }
      if (id !== requestId) return
      rows = [...rows].sort(
        (a, b) => Number(isDrugAlreadyAdded(a, kind)) - Number(isDrugAlreadyAdded(b, kind))
      )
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
    `${rowIndex === highlighted.value ? 'rx-highlight' : ''} ${!row.service && Number(row.stock || 0) <= 0 ? 'rx-unavailable' : ''} ${isDrugAlreadyAdded(row, activeSearch.value) ? 'rx-added' : ''}`
  const DAILY_FREQUENCY_MAP: Record<string, number> = {
    每日一次: 1,
    每天1次: 1,
    '1日1次': 1,
    睡前: 1,
    每日两次: 2,
    每天2次: 2,
    '1日2次': 2,
    每日三次: 3,
    每天3次: 3,
    '1日3次': 3,
    每日四次: 4,
    每天4次: 4
  }
  function estimateDefaultQuantity(
    drug: DrugResult,
    kind: PrescriptionKind,
    dosage: string,
    dosageUnit: string,
    frequency: string,
    days: number
  ): number {
    if (kind === 'herbal') {
      const herbGrams = Number(dosage)
      return Number.isFinite(herbGrams) && herbGrams > 0 ? herbGrams : 10
    }
    if (kind === 'infusion') return 1
    const doseNum = Number(dosage)
    const dailyTimes = DAILY_FREQUENCY_MAP[frequency]
    const minPackQty = Number(drug.min_pack_qty || 0)
    const minPackUnit = drug.min_pack_unit || ''
    if (
      Number.isFinite(doseNum) &&
      doseNum > 0 &&
      dailyTimes &&
      days > 0 &&
      minPackQty > 1 &&
      minPackUnit &&
      dosageUnit === minPackUnit
    ) {
      const needed = Math.max(1, Math.ceil((doseNum * dailyTimes * days) / minPackQty))
      const stockCap = Math.floor(Number(drug.stock || 0))
      return stockCap > 0 ? Math.min(needed, stockCap) : needed
    }
    return 1
  }
  function toLine(drug: DrugResult, kind: PrescriptionKind): PrescriptionLine {
    const herbal = kind === 'herbal'
    const resolvedUsage =
      kind === 'infusion'
        ? drug.usage || drug.medicine?.default_usage || '静脉滴注'
        : herbal
          ? drug.usage || drug.medicine?.default_usage || '煎服'
          : drug.usage || drug.medicine?.default_usage || (kind === 'external' ? '外用' : '')
    const resolvedDosage = String(drug.dosage || drug.medicine?.default_dosage || '')
    const resolvedDosageUnit =
      drug.dosage_unit ||
      drug.medicine?.default_dosage_unit ||
      (herbal ? drug.unit || 'g' : '') ||
      (drug.min_pack_unit && drug.min_pack_unit !== '盒' ? drug.min_pack_unit : '') ||
      drug.min_pack_unit ||
      drug.unit ||
      ''
    const resolvedFrequency =
      kind === 'infusion'
        ? drug.frequency || drug.medicine?.default_frequency || '每天1次'
        : herbal
          ? drug.frequency || drug.medicine?.default_frequency || '1日2次'
          : drug.frequency || drug.medicine?.default_frequency || ''
    const resolvedDays =
      Number(drug.default_days || drug.medicine?.default_days) || (kind === 'infusion' ? 1 : 3)
    const resolvedRemark = drug.remark || drug.medicine?.default_remark || ''
    return {
      drugId: drug.id,
      name: drug.name,
      spec: drug.spec || '',
      quantity: estimateDefaultQuantity(
        drug,
        kind,
        resolvedDosage,
        resolvedDosageUnit,
        resolvedFrequency,
        resolvedDays
      ),
      unit: drug.unit || (herbal ? 'g' : '盒'),
      originalUnit: drug.unit || (herbal ? 'g' : '盒'),
      price: Number(drug.sell_price || 0),
      stock: Number(drug.stock || 0),
      categoryName: herbal ? '中草药' : drug.category?.name,
      prescriptionKind: kind,
      usage: resolvedUsage,
      dosage: resolvedDosage,
      dosageUnit: resolvedDosageUnit,
      groupNo: kind === 'infusion' ? infusionGroup.value : 0,
      dropRate: kind === 'infusion' ? '60 滴/分钟' : undefined,
      skinTest: '',
      remark: resolvedRemark,
      frequency: resolvedFrequency,
      days: resolvedDays,
      medicare_type: drug.medicare_type,
      allowSplitSale: drug.allow_split_sale === 1,
      splitPrice: Number(drug.split_price || 0),
      minPackQty: drug.min_pack_qty || 1,
      minPackUnit: drug.min_pack_unit || (herbal ? drug.unit || 'g' : '片'),
      isSplitSale: false
    }
  }
  function selectResult(drug: DrugResult) {
    if (props.readonly || !activeSearch.value || loading.value) return
    if (drug.service) {
      if (services.value.some((s) => s.id === drug.id))
        return ElMessage.info('已添加该项目，请调整次数')
      services.value = [
        ...services.value,
        { ...drug.service, quantity: 1, frequency: '1日1次', days: 1, remark: '' }
      ]
    } else {
      if (!props.templateMode && Number(drug.stock || 0) <= 0)
        return ElMessage.warning('该药品暂无库存')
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
          usage: first?.usage || line.usage || groupRegimen.usage || '静脉滴注',
          frequency: first?.frequency || line.frequency || groupRegimen.frequency || '每天1次',
          days: first?.days || line.days || groupRegimen.days || 1,
          dropRate: first?.dropRate || groupRegimen.dropRate || '60 滴/分钟'
        })
      }
      const addedKind = activeSearch.value
      items.value = [...items.value, line]
      closeSearch()
      if (addedKind === 'herbal') focusLastHerbQty()
      return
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

  const workspace = useWorkspaceStore()
  const userStore = useUserStore()
  const personalTemplateKey = computed(
    () =>
      `prescription_templates_v3_personal_${workspace.type}_${workspace.id}_${userStore.info?.id || 'default'}`
  )
  const clinicTemplateKey = computed(
    () => `prescription_templates_v3_clinic_${workspace.type}_${workspace.id}`
  )
  const legacyV2TemplateKey = computed(
    () => `prescription_templates_v2_${workspace.type}_${workspace.id}`
  )
  const legacyTemplateKey = computed(
    () => `prescription_templates_${workspace.type}_${workspace.id}`
  )
  const personalTemplateStore = ref<ScopeTemplateStore>({
    folders: DEFAULT_PERSONAL_FOLDERS.map((f) => ({ ...f })),
    templates: buildDefaultPersonalTemplates()
  })
  const clinicTemplateStore = ref<ScopeTemplateStore>({
    folders: DEFAULT_CLINIC_FOLDERS.map((f) => ({ ...f })),
    templates: buildDefaultClinicTemplates()
  })
  const showTemplates = ref(false)
  const applyingTemplateId = ref<string | null>(null)

  function cloneScopeStore(store: ScopeTemplateStore): ScopeTemplateStore {
    return {
      folders: store.folders.map((f) => ({ ...f })),
      templates: store.templates.map((t) => ({
        ...t,
        items: t.items.map((item) => ({ ...item })),
        services: t.services ? t.services.map((s) => ({ ...s })) : undefined,
        herbalRegimen: t.herbalRegimen ? { ...t.herbalRegimen } : undefined
      }))
    }
  }

  function migrateLegacyCustomTemplates(): PrescriptionTemplateRecord[] {
    const migrated: PrescriptionTemplateRecord[] = []
    const seenNames = new Set<string>()
    try {
      const v2Raw = JSON.parse(localStorage.getItem(legacyV2TemplateKey.value) || '[]')
      if (Array.isArray(v2Raw)) {
        v2Raw
          .filter((entry: any) => entry?.name && entry?.category === 'custom' && Array.isArray(entry?.items))
          .forEach((entry: any, idx: number) => {
            if (seenNames.has(entry.name)) return
            seenNames.add(entry.name)
            const hasHerbal = entry.items.some((i: any) => i.kind === 'herbal')
            migrated.push({
              id: entry.id || `legacy-v2-${idx}`,
              scope: 'personal',
              folderId: hasHerbal ? 'pf-tcm' : 'pf-default',
              name: entry.name,
              medicineSystem: hasHerbal ? 'tcm' : 'western',
              indication: entry.indication || '',
              applicableDisease: '',
              modification: '',
              items: entry.items.map((i: any) => ({ ...i }))
            })
          })
      }
    } catch {
      // ignore invalid legacy v2 storage
    }
    try {
      const legacy = JSON.parse(localStorage.getItem(legacyTemplateKey.value) || '[]')
      if (Array.isArray(legacy)) {
        legacy
          .filter((entry: any) => entry?.name && Array.isArray(entry?.items))
          .forEach((entry: any, idx: number) => {
            if (seenNames.has(entry.name)) return
            seenNames.add(entry.name)
            const hasHerbal = entry.items.some((i: any) => prescriptionKind(i) === 'herbal')
            migrated.push({
              id: `legacy-${idx}-${entry.name}`,
              scope: 'personal',
              folderId: hasHerbal ? 'pf-tcm' : 'pf-default',
              name: entry.name,
              medicineSystem: hasHerbal ? 'tcm' : 'western',
              indication: entry.indication || '',
              applicableDisease: '',
              modification: '',
              items: entry.items.map((line: PrescriptionLine) => ({
                drugId: line.drugId,
                drugName: line.name,
                spec: line.spec || '',
                kind: prescriptionKind(line),
                quantity: line.quantity || 1,
                unit: line.unit || (prescriptionKind(line) === 'herbal' ? 'g' : '盒'),
                usage: line.usage,
                dosage: line.dosage ? Number(line.dosage) || line.dosage : undefined,
                dosageUnit: line.dosageUnit,
                frequency: line.frequency,
                days: line.days,
                remark: line.remark
              }))
            })
          })
      }
    } catch {
      // ignore invalid legacy storage
    }
    return migrated
  }

  function loadTemplatesFromStorage() {
    if (props.templateMode) return
    try {
      const savedPersonal = localStorage.getItem(personalTemplateKey.value)
      if (savedPersonal) {
        const parsed = JSON.parse(savedPersonal) as ScopeTemplateStore
        if (Array.isArray(parsed?.folders) && Array.isArray(parsed?.templates)) {
          personalTemplateStore.value = parsed
        }
      } else {
        const migrated = migrateLegacyCustomTemplates()
        personalTemplateStore.value = {
          folders: DEFAULT_PERSONAL_FOLDERS.map((f) => ({ ...f })),
          templates: [...migrated, ...buildDefaultPersonalTemplates()]
        }
        localStorage.setItem(
          personalTemplateKey.value,
          JSON.stringify(personalTemplateStore.value)
        )
      }
    } catch {
      personalTemplateStore.value = {
        folders: DEFAULT_PERSONAL_FOLDERS.map((f) => ({ ...f })),
        templates: buildDefaultPersonalTemplates()
      }
    }

    try {
      const savedClinic = localStorage.getItem(clinicTemplateKey.value)
      if (savedClinic) {
        const parsed = JSON.parse(savedClinic) as ScopeTemplateStore
        if (Array.isArray(parsed?.folders) && Array.isArray(parsed?.templates)) {
          clinicTemplateStore.value = parsed
        }
      } else {
        clinicTemplateStore.value = {
          folders: DEFAULT_CLINIC_FOLDERS.map((f) => ({ ...f })),
          templates: buildDefaultClinicTemplates()
        }
        localStorage.setItem(clinicTemplateKey.value, JSON.stringify(clinicTemplateStore.value))
      }
    } catch {
      clinicTemplateStore.value = {
        folders: DEFAULT_CLINIC_FOLDERS.map((f) => ({ ...f })),
        templates: buildDefaultClinicTemplates()
      }
    }
  }

  watch(showTemplates, (value) => {
    if (value) loadTemplatesFromStorage()
  })

  function updatePersonalTemplateStore(next: ScopeTemplateStore) {
    personalTemplateStore.value = cloneScopeStore(next)
    try {
      localStorage.setItem(personalTemplateKey.value, JSON.stringify(personalTemplateStore.value))
    } catch {
      ElMessage.error('个人模板保存失败')
    }
  }

  function updateClinicTemplateStore(next: ScopeTemplateStore) {
    clinicTemplateStore.value = cloneScopeStore(next)
    try {
      localStorage.setItem(clinicTemplateKey.value, JSON.stringify(clinicTemplateStore.value))
    } catch {
      ElMessage.error('诊所通用模板保存失败')
    }
  }

  async function applyTemplate(template: PrescriptionTemplateRecord) {
    if (applyingTemplateId.value) return
    applyingTemplateId.value = template.id
    try {
      const added: PrescriptionLine[] = []
      const skipped: string[] = []
      for (const spec of template.items || []) {
        const res = await fetchGetDrugList({ keyword: spec.drugName, status: 1, page: 1, size: 10 })
        const list = (res?.list || []) as (DrugResult & { status?: number })[]
        const drug =
          (spec.drugId ? list.find((d) => d.id === spec.drugId && Number(d.stock || 0) > 0) : null) ||
          list.find((d) => d.name === spec.drugName && Number(d.stock || 0) > 0) ||
          list.find((d) => d.name.includes(spec.drugName) && Number(d.stock || 0) > 0) ||
          list.find((d) => Number(d.stock || 0) > 0)
        if (!drug) {
          skipped.push(spec.drugName)
          continue
        }
        if (
          items.value.some((existing) => existing.drugId === drug.id) ||
          added.some((existing) => existing.drugId === drug.id)
        ) {
          continue
        }
        const base = toLine(drug, spec.kind)
        added.push({
          ...base,
          quantity: spec.quantity || base.quantity,
          usage: spec.usage || base.usage,
          dosage: spec.dosage !== undefined && spec.dosage !== '' ? String(spec.dosage) : base.dosage,
          dosageUnit:
            spec.kind === 'herbal' ? base.dosageUnit : spec.dosageUnit || base.dosageUnit,
          frequency: spec.frequency || base.frequency,
          days: spec.days || base.days,
          groupNo: spec.groupNo ?? base.groupNo,
          dropRate: spec.dropRate || base.dropRate,
          skinTest: spec.skinTest || base.skinTest,
          remark: spec.remark || base.remark
        })
      }

      const addedServices: PrescriptionService[] = []
      if (template.services?.length) {
        try {
          const svcRes = await fetchClinicServiceItems(true)
          const svcList = svcRes?.list || []
          for (const svc of template.services) {
            const matched =
              (svc.id ? svcList.find((s) => s.id === svc.id) : null) ||
              svcList.find((s) => s.name === svc.name)
            if (!matched) continue
            if (
              services.value.some((s) => s.id === matched.id) ||
              addedServices.some((s) => s.id === matched.id)
            ) {
              continue
            }
            addedServices.push({
              ...matched,
              quantity: svc.quantity || 1,
              frequency: svc.frequency || '1日1次',
              days: svc.days || 1,
              remark: svc.remark || ''
            })
          }
        } catch {
          // 忽略服务项拉取异常
        }
      }

      if (disposed) return
      if (!added.length && !addedServices.length) {
        ElMessage.warning(
          skipped.length
            ? `模板药品在本院暂无可用库存：${skipped.join('、')}`
            : '该模板中的项目均已在当前处方中'
        )
        return
      }
      if (added.length) {
        items.value = [...items.value, ...added]
        const hasHerbal = added.some((line) => prescriptionKind(line) === 'herbal')
        if (hasHerbal && template.herbalRegimen) {
          regimen.value = {
            ...regimen.value,
            ...template.herbalRegimen
          }
        }
      }
      if (addedServices.length) {
        services.value = [...services.value, ...addedServices]
      }
      showTemplates.value = false
      const totalCount = added.length + addedServices.length
      if (skipped.length) {
        ElMessage.warning(
          `已带入 ${totalCount} 项，以下药品在本院暂无库存已跳过：${skipped.join('、')}`
        )
      } else {
        ElMessage.success(`已带入「${template.name}」（共 ${totalCount} 项）`)
      }
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '模板药品加载失败')
    } finally {
      applyingTemplateId.value = null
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
    flex-wrap: wrap;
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
  .rx-toolbar :deep(.el-button:not(.is-disabled):not(.icon-button):hover),
  .rx-toolbar :deep(.el-button:not(.is-disabled):not(.icon-button):focus-visible) {
    border-color: color-mix(in srgb, var(--el-color-primary) 42%, transparent);
  }
  .rx-toolbar strong {
    font-size: 14px;
    white-space: nowrap;
  }
  .rx-types-dropdown {
    flex-shrink: 0;
    margin-left: auto;
  }
  .rx-types-trigger {
    padding: 5px 8px !important;
    border-color: color-mix(in srgb, var(--el-color-primary) 26%, transparent) !important;
    background-color: color-mix(in srgb, var(--el-color-primary) 8%, transparent) !important;
    color: var(--el-color-primary) !important;
  }
  .trigger-icon {
    margin-right: 3px;
    font-size: 14px;
  }
  .trigger-arrow {
    margin-left: 2px;
    font-size: 14px;
    opacity: 0.78;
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
  .rx-editor :deep(.el-button.icon-button) {
    --el-button-hover-text-color: var(--el-color-primary);
    --el-button-hover-border-color: transparent;
    --el-button-hover-bg-color: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    --el-button-active-text-color: var(--el-color-primary);
    --el-button-active-border-color: transparent;
    --el-button-active-bg-color: color-mix(in srgb, var(--el-color-primary) 18%, transparent);
    width: 28px;
    height: 28px;
    min-width: 28px;
    padding: 0;
    color: var(--el-text-color-secondary);
    border-color: transparent;
    border-radius: 50%;
    transition:
      color 0.18s ease,
      background-color 0.18s ease;
  }
  .rx-editor :deep(.el-button.icon-button:not(.is-disabled):hover),
  .rx-editor :deep(.el-button.icon-button:not(.is-disabled):focus-visible) {
    color: var(--el-color-primary);
    background-color: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-color: transparent;
  }
  .herb-form {
    width: 66px;
    height: 26px;
    margin: 0 2px;
    overflow: hidden;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 6px;
    transition:
      background-color 0.15s ease,
      border-color 0.15s ease;

    &:hover:not(.is-disabled),
    &:focus-within:not(.is-disabled) {
      background: var(--el-color-primary-light-9);
      border-color: color-mix(in srgb, var(--el-color-primary) 36%, transparent);

      :deep(.el-select__selected-item),
      :deep(.el-select__caret) {
        color: var(--el-color-primary);
      }
    }

    :deep(.el-select__wrapper) {
      padding: 0 6px 0 8px;
      background: transparent !important;
    }
  }
  .herb-process-group {
    display: inline-flex;
    align-items: center;
    padding: 2px;
    background: var(--el-fill-color-light);
    border-radius: 7px;
  }
  .herb-process-pill {
    padding: 2px 8px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 5px;
    transition: all 0.15s ease;

    &:hover:not(:disabled) {
      color: var(--el-text-color-primary);
    }

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 2px rgb(15 23 42 / 8%);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }
  .herbal-search {
    transition: background-color 0.15s ease;

    &:hover,
    &.active {
      background: var(--el-color-primary-light-9);

      :deep(.el-input__prefix) {
        color: var(--el-color-primary);
      }

      .herbal-search-tip {
        color: var(--el-color-primary);
      }
    }
  }
  .herbal-search-tip {
    align-self: center;
    flex-shrink: 0;
    padding: 0 12px;
    font-size: 11px;
    color: var(--el-text-color-placeholder);
    white-space: nowrap;
    transition: color 0.15s ease;
  }
  .herbal-regimen {
    display: flex;
    align-items: stretch;
    flex-wrap: wrap;
    min-height: 40px;
    font-size: 13px;
    // 与上一排药品格底线重合，补齐末排空白区，保持单像素分隔。
    box-shadow: 0 -1px 0 var(--el-border-color-lighter);

    &.has-search {
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
  }
  .herbal-regimen > .herbal-doses-label {
    position: relative;
    display: flex;
    align-items: center;
    padding: 0 10px;
    border-right: 1px solid var(--el-border-color-lighter);
    transition: background-color 0.15s ease;

    &.is-editable {
      cursor: text;

      &::after {
        position: absolute;
        inset: 0;
        pointer-events: none;
        content: '';
        border: 1px solid transparent;
        transition: border-color 0.15s ease;
      }

      &:hover,
      &:focus-within {
        background: var(--el-color-primary-light-9);

        &::after {
          border-color: var(--el-color-primary);
        }
      }

      &:focus-within :deep(.el-input__inner) {
        font-weight: 600;
        color: var(--el-color-primary);
      }
    }
  }
  .herbal-doses-box {
    display: inline-flex;
    align-items: center;
    height: 26px;
    margin: 0 3px;
  }
  .herbal-regimen > .el-select {
    width: 92px;
    height: 40px;
    border-right: 1px solid var(--el-border-color-lighter);

    &:hover:not(.is-disabled) {
      :deep(.el-select__selected-item),
      :deep(.el-select__caret) {
        color: var(--el-color-primary);
      }
    }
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
    width: 34px;
    height: 24px;
  }
  .herbal-regimen :deep(.el-input-number.is-without-controls .el-input__wrapper) {
    padding: 0 2px;
    box-shadow: none;
    background: transparent !important;
  }
  .herbal-regimen :deep(.el-input-number .el-input__inner) {
    font-size: 13px;
    font-weight: 500;
    font-variant-numeric: tabular-nums;
    text-align: center;
  }
  .herbal-summary {
    display: inline-flex;
    flex-shrink: 0;
    gap: 6px;
    align-items: center;
    padding: 6px 12px;
    margin-left: auto;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
  }
  .herbal-count,
  .herbal-weight {
    font-weight: 500;
    color: var(--el-text-color-regular);
  }
  .herbal-sep {
    opacity: 0.45;
  }
  .herbal-unit-price {
    padding-left: 4px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }
  .herbal-price {
    padding-left: 4px;
    font-size: 14px;
    font-weight: 700;
    color: color-mix(in srgb, var(--el-color-danger) 82%, var(--el-text-color-primary));
  }
  .herbal-safety-bar {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 12px;
    border-top: 1px solid var(--el-border-color-lighter);
    background: color-mix(in srgb, var(--el-color-danger) 5%, transparent);
  }
  .herbal-safety-item {
    display: flex;
    gap: 6px;
    align-items: center;
    font-size: 12px;
    line-height: 1.5;

    &.is-danger {
      color: var(--el-color-danger);

      .safety-tag {
        color: #fff;
        background: var(--el-color-danger);
      }
    }

    &.is-warning {
      color: var(--el-color-warning);

      .safety-tag {
        color: #fff;
        background: var(--el-color-warning);
      }
    }

    .safety-icon {
      flex-shrink: 0;
      font-size: 14px;
    }

    .safety-tag {
      flex-shrink: 0;
      padding: 0 5px;
      font-size: 11px;
      font-weight: 600;
      border-radius: 4px;
    }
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
    flex-direction: row;
    align-items: stretch;
    justify-content: space-between;
    gap: 0;
    min-width: 0;
    min-height: 58px;
    padding: 0;
    border-right: 1px solid var(--el-border-color-lighter);
    transition: background 0.16s ease;

    &:nth-child(4n) {
      border-right: 0;
    }

    &:hover,
    &:focus-within {
      background: var(--el-color-primary-light-9);
    }

    .herb-main-col {
      display: flex;
      flex: 1;
      flex-direction: column;
      gap: 2px;
      justify-content: center;
      min-width: 0;
      padding: 8px 6px 8px 12px;
    }

    .herb-title-line {
      display: flex;
      gap: 5px;
      align-items: baseline;
      min-width: 0;
    }

    .herb-name {
      overflow: hidden;
      font-size: 13px;
      font-weight: 500;
      line-height: 1.4;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .herb-spec {
      flex-shrink: 0;
      font-size: 11px;
      line-height: 1.3;
      color: var(--el-text-color-secondary);
    }

    .herb-sub-line {
      display: flex;
      flex-wrap: wrap;
      gap: 2px 6px;
      align-items: center;
      min-width: 0;
    }

    .herb-qty {
      box-sizing: border-box;
      display: flex;
      flex-shrink: 0;
      align-items: stretch;
      align-self: stretch;
      width: 50px;
      background: transparent;
      border: 1px solid transparent;
      border-radius: 0;
      transition:
        background-color 0.15s ease,
        border-color 0.15s ease;

      &.is-editable {
        cursor: text;
      }
    }

    &:hover:not(:has(.herb-unit-cell.is-switchable:hover)):not(
        :has(.herb-unit-cell.is-switchable:focus-within)
      )
      .herb-qty.is-editable,
    .herb-qty.is-editable:hover,
    .herb-qty.is-editable:focus-within {
      background: var(--el-bg-color);
      border-color: var(--el-color-primary);
    }

    .herb-qty.is-editable:focus-within :deep(.el-input__inner) {
      font-weight: 600;
      color: var(--el-color-primary);
    }

    .el-input-number {
      width: 100%;
      height: auto;
      align-self: stretch;
    }

    :deep(.el-input),
    :deep(.el-input__wrapper) {
      height: 100%;
      padding: 0 2px;
      background: transparent !important;
      border-radius: 0 !important;
      box-shadow: none;
    }

    :deep(.el-input__inner) {
      font-size: 13px;
      font-weight: 500;
      font-variant-numeric: tabular-nums;
      text-align: center;
    }

    .herb-unit-cell {
      box-sizing: border-box;
      position: relative;
      display: flex;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      align-self: stretch;
      min-width: 34px;
      padding: 0 4px;
      background: transparent;
      border: 1px solid transparent;
      border-radius: 0;
      transition:
        background-color 0.15s ease,
        border-color 0.15s ease;

      &.is-switchable:hover,
      &.is-switchable:focus-within {
        background: var(--el-bg-color);
        border-color: var(--el-color-primary);

        .herb-unit {
          color: var(--el-color-primary);
        }
      }

      &.is-split .herb-unit {
        font-weight: 600;
        color: var(--el-color-primary);
      }

      :deep(.el-dropdown) {
        display: flex;
        align-items: stretch;
        justify-content: stretch;
        width: 100%;
        height: 100%;
      }
    }

    .herb-unit-trigger {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      height: 100%;
      padding: 0;
      cursor: pointer;
      background: transparent;
      border: 0;
      outline: none;
    }

    .herb-unit {
      flex-shrink: 0;
      font-size: 13px;
      white-space: nowrap;
      color: var(--el-text-color-regular);
      transition: color 0.15s ease;
    }

    .herb-remove-btn {
      position: absolute;
      top: 2px;
      right: 2px;
      display: inline-flex;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      width: 18px;
      height: 18px;
      padding: 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
      cursor: pointer;
      background: var(--el-bg-color);
      border: 0;
      border-radius: 3px;
      outline: none;
      opacity: 0;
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
      opacity: 1;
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
  .herb-has-conflict {
    background: color-mix(in srgb, var(--el-color-warning) 8%, transparent);

    .herb-name {
      color: var(--el-color-danger);
    }
  }
  .herb-footnote-trigger {
    padding: 0 5px;
    font-size: 11px;
    line-height: 18px;
    color: var(--el-text-color-placeholder);
    cursor: pointer;
    background: transparent;
    border: 1px dashed transparent;
    border-radius: 4px;
    opacity: 0;
    transition: all 0.15s ease;

    &.has-value {
      font-weight: 500;
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 10%, transparent);
      border-color: color-mix(in srgb, var(--el-color-success) 28%, transparent);
      opacity: 1;
    }

    &:hover,
    &:focus-visible {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 30%, transparent);
      opacity: 1;
    }
  }
  .herb-cell:hover .herb-footnote-trigger,
  .herb-cell:focus-within .herb-footnote-trigger {
    opacity: 1;
  }
  .herb-footnote-pill {
    padding: 0 5px;
    font-size: 11px;
    line-height: 18px;
    color: var(--el-color-success);
    background: color-mix(in srgb, var(--el-color-success) 10%, transparent);
    border-radius: 4px;
  }
  .herb-warning {
    flex-shrink: 0;
    color: var(--el-color-warning);
  }
  .herbal-section .herbal-search > .el-input {
    flex: 1;
    min-width: 0;
  }
  .herbal-section .herbal-search-tip {
    @container (max-width: 560px) {
      display: none;
    }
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
    .rx-types-dropdown {
      margin-left: auto;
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
  .rx-types-menu {
    min-width: 120px;

    .el-dropdown-menu__item {
      gap: 8px;
      font-size: 13px;

      &.is-open {
        color: var(--el-color-primary);
        font-weight: 500;
      }
    }

    .kind-icon {
      font-size: 15px;
      margin-right: 0;

      &.western {
        color: var(--el-color-primary);
      }

      &.infusion {
        color: var(--el-color-primary-light-3);
      }

      &.herbal {
        color: var(--el-color-success);
      }

      &.external {
        color: var(--el-color-danger);
      }

      &.service {
        color: var(--el-color-warning);
      }
    }

    .rx-type-item-label {
      flex: 1;
    }

    .rx-type-item-check {
      margin-left: 8px;
      font-size: 14px;
      color: var(--el-color-primary);
    }
  }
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
  .rx-search-popper .el-table__row.rx-added {
    opacity: 0.62;
  }
  .rx-search-popper .el-table__row {
    cursor: pointer;
  }
  .rx-search-popper .result-spec {
    margin-left: 6px;
    color: var(--el-text-color-secondary);
  }
  .rx-search-popper .result-added-tag {
    margin-left: 6px;
    vertical-align: middle;
  }
  .rx-unit-dropdown .rx-unit-option {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    min-width: 52px;
    font-size: 13px;
  }
  .rx-unit-dropdown .rx-unit-label {
    font-weight: 500;
  }
  .rx-unit-dropdown .rx-unit-badge {
    padding: 0 5px;
    font-size: 11px;
    line-height: 18px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border-radius: 4px;

    &.is-split {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }
  }
  .rx-unit-dropdown .rx-unit-price {
    margin-left: auto;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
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
  .el-popover.herb-footnote-popper {
    padding: 12px;
    border-color: var(--art-card-border, var(--el-border-color-light));
    border-radius: calc(var(--custom-radius) / 2 + 4px);
  }
  .herb-footnote-panel {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .herb-footnote-header {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-primary);

    > span {
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }
  .herb-footnote-clear {
    flex-shrink: 0;
    padding: 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;

    &:hover {
      color: var(--el-color-danger);
    }
  }
  .herb-footnote-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 7px;
  }
  .herb-footnote-option {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 30px;
    padding: 0 6px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    white-space: nowrap;
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 1px solid transparent;
    border-radius: 6px;
    transition: all 0.14s ease;

    &:hover {
      color: var(--el-color-primary);
      border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    }

    &.is-active {
      font-weight: 600;
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 12%, transparent);
      border-color: color-mix(in srgb, var(--el-color-success) 38%, transparent);
    }
  }
</style>
