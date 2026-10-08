<template>
  <div class="service-page">
    <div class="catalog-header app-tab-header">
      <ElScrollbar
        class="category-tabs app-scrollbar"
        role="tablist"
        aria-label="诊疗项目分类"
        view-style="display: flex"
      >
        <button
          v-for="category in categories"
          :key="category"
          type="button"
          role="tab"
          :aria-selected="activeCategory === category"
          :class="{ active: activeCategory === category }"
          @click="selectCategory(category)"
          >{{ category }}</button
        >
      </ElScrollbar>
      <ElButton
        v-if="canEdit && activeCategory !== '诊查费'"
        type="primary"
        :icon="Plus"
        @click="open()"
        >新建</ElButton
      >
    </div>

    <div class="catalog-body">
      <DoctorConsultationFees v-if="activeCategory === '诊查费'" />
      <template v-else>
        <div class="search-row">
          <ElInput
            v-model="searchText"
            clearable
            :placeholder="activeCategory === '套餐' ? '套餐名称 | 包含项目' : '项目名称 | 收费类别'"
            aria-label="搜索诊疗项目"
            @keyup.enter="applySearch"
            @clear="applySearch"
          />
          <ElButton type="primary" plain @click="applySearch">搜索</ElButton>
        </div>

        <ElAlert
          v-if="loadError"
          title="诊疗项目加载失败"
          type="error"
          :closable="false"
          class="load-error"
        >
          <template #default
            ><ElButton link type="primary" @click="load">重新加载</ElButton></template
          >
        </ElAlert>

        <ElTable
          v-loading="loading"
          :data="pageItems"
          :empty-text="appliedSearch ? '没有匹配的记录' : '暂无诊疗项目'"
          class="catalog-table"
        >
          <ElTableColumn
            :label="activeCategory === '套餐' ? '套餐名称' : '项目名称'"
            min-width="190"
          >
            <template #default="{ row }">
              <ElButton v-if="canEdit" link type="primary" class="name-link" @click="open(row)">{{
                row.name
              }}</ElButton>
              <span v-else>{{ row.name }}</span>
            </template>
          </ElTableColumn>
          <ElTableColumn :label="activeCategory === '套餐' ? '售价' : '参考价格'" min-width="130">
            <template #default="{ row }">¥{{ Number(row.price).toFixed(2) }}</template>
          </ElTableColumn>
          <ElTableColumn v-if="activeCategory === '套餐'" label="包含内容" min-width="320">
            <template #default="{ row }">{{ packageDescription(row) }}</template>
          </ElTableColumn>
          <template v-else>
            <ElTableColumn prop="type" label="收费类别" min-width="115" />
            <ElTableColumn prop="duration_minutes" label="预计时长（分钟）" min-width="145" />
          </template>
          <ElTableColumn label="状态" min-width="85">
            <template #default="{ row }"
              ><ElTag :type="row.enabled ? 'success' : 'info'">{{
                row.enabled ? '在用' : '停用'
              }}</ElTag></template
            >
          </ElTableColumn>
          <ElTableColumn v-if="canEdit" label="操作" width="125" align="right">
            <template #default="{ row }"
              ><ElButton link type="primary" @click="open(row)">编辑</ElButton
              ><ElButton link type="danger" @click="remove(row)">删除</ElButton></template
            >
          </ElTableColumn>
        </ElTable>

        <div v-if="filteredItems.length > pageSize" class="pagination-row">
          <ElPagination
            v-model:current-page="currentPage"
            :page-size="pageSize"
            :total="filteredItems.length"
            layout="prev, pager, next"
          />
        </div>
      </template>
    </div>

    <ElDialog
      v-model="visible"
      :title="
        editingId
          ? `编辑${form.category === '套餐' ? '套餐' : '诊疗项目'}`
          : `新建${form.category === '套餐' ? '套餐' : '诊疗项目'}`
      "
      width="min(620px, 94vw)"
      destroy-on-close
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="100px" :model="form">
          <ElFormItem label="分类" required>
            <ElSelect v-model="form.category" style="width: 100%" @change="onFormCategoryChange">
              <ElOption
                v-for="category in categories.filter((category) => category !== '诊查费')"
                :key="category"
                :label="category"
                :value="category"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem :label="form.category === '套餐' ? '套餐名称' : '项目名称'" required
            ><ElInput v-model="form.name" maxlength="80" show-word-limit
          /></ElFormItem>
          <ElFormItem v-if="form.category !== '套餐'" label="收费类别" required>
            <ElSelect v-model="form.type" style="width: 100%"
              ><ElOption label="诊疗费" value="诊疗费" /><ElOption
                label="检查费"
                value="检查费" /><ElOption label="护理费" value="护理费"
            /></ElSelect>
          </ElFormItem>
          <ElFormItem :label="form.category === '套餐' ? '售价' : '参考价格'" required
            ><ElInputNumber
              v-model="form.price"
              :min="0"
              :max="99999999.99"
              :precision="2"
              style="width: 100%"
          /></ElFormItem>
          <ElFormItem v-if="form.category !== '套餐'" label="预计时长" required
            ><ElInputNumber v-model="form.duration_minutes" :min="5" :max="480" :step="5" /><span
              class="unit"
              >分钟</span
            ></ElFormItem
          >
          <ElFormItem v-else label="包含内容" required>
            <div class="package-editor">
              <div v-for="(part, index) in form.package_items" :key="index" class="package-part">
                <ElSelect
                  v-model="part.service_item_id"
                  filterable
                  placeholder="选择项目"
                  class="part-select"
                >
                  <ElOption
                    v-for="item in packageChoices"
                    :key="item.id"
                    :label="item.name"
                    :value="item.id"
                    :disabled="
                      form.package_items.some(
                        (other, otherIndex) =>
                          otherIndex !== index && other.service_item_id === item.id
                      )
                    "
                  />
                </ElSelect>
                <ElInputNumber v-model="part.quantity" :min="1" :max="99" class="part-quantity" />
                <ElButton type="danger" link @click="form.package_items.splice(index, 1)"
                  >移除</ElButton
                >
              </div>
              <ElButton
                :disabled="form.package_items.length >= packageChoices.length"
                @click="form.package_items.push({ service_item_id: 0, quantity: 1 })"
                >添加项目</ElButton
              >
            </div>
          </ElFormItem>
          <ElFormItem label="状态"
            ><ElSwitch v-model="form.enabled" active-text="在用" inactive-text="停用"
          /></ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer
        ><ElButton @click="visible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="save">保存</ElButton></template
      >
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { Plus } from '@element-plus/icons-vue'
  import DoctorConsultationFees from './components/DoctorConsultationFees.vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import {
    createClinicServiceItem,
    deleteClinicServiceItem,
    fetchClinicServiceItems,
    updateClinicServiceItem,
    type ClinicServiceItem,
    type ClinicServiceItemInput,
    type ServiceItemCategory
  } from '@/api/clinic-service-items'

  defineOptions({ name: 'ClinicServiceItems' })
  const categories: ServiceItemCategory[] = ['诊查费', '检验', '检查', '治疗理疗', '其他', '套餐']
  const activeCategory = ref<ServiceItemCategory>('诊查费')
  const items = ref<ClinicServiceItem[]>([])
  const canEdit = ref(false)
  const loading = ref(false)
  const loadError = ref(false)
  const saving = ref(false)
  const visible = ref(false)
  const editingId = ref<number | null>(null)
  const searchText = ref('')
  const appliedSearch = ref('')
  const currentPage = ref(1)
  const pageSize = 10
  const blank = (category: ServiceItemCategory): ClinicServiceItemInput => ({
    name: '',
    type:
      category === '检查' || category === '检验'
        ? '检查费'
        : category === '治疗理疗'
          ? '护理费'
          : '诊疗费',
    category,
    package_items: [],
    price: 0,
    duration_minutes: 30,
    enabled: true
  })
  const form = reactive<ClinicServiceItemInput>(blank(activeCategory.value))

  const packageDescription = (row: ClinicServiceItem) =>
    (row.package_items || [])
      .map(
        (part) =>
          `${items.value.find((item) => item.id === part.service_item_id)?.name || part.name || '已删除项目'}×${part.quantity}`
      )
      .join('、') || '—'
  const filteredItems = computed(() =>
    items.value.filter((item) => {
      if (item.category !== activeCategory.value) return false
      const keyword = appliedSearch.value.toLowerCase()
      return (
        !keyword ||
        [item.name, item.type, item.category, packageDescription(item)].some((value) =>
          value.toLowerCase().includes(keyword)
        )
      )
    })
  )
  const pageItems = computed(() =>
    filteredItems.value.slice((currentPage.value - 1) * pageSize, currentPage.value * pageSize)
  )
  const packageChoices = computed(() => items.value.filter((item) => item.category !== '套餐'))

  const selectCategory = (category: ServiceItemCategory) => {
    activeCategory.value = category
    currentPage.value = 1
    searchText.value = ''
    appliedSearch.value = ''
  }
  const applySearch = () => {
    appliedSearch.value = searchText.value.trim()
    currentPage.value = 1
  }
  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      const [data, settings] = await Promise.all([fetchClinicServiceItems(), fetchClinicSettings()])
      items.value = data.list || []
      canEdit.value = settings.can_edit
      currentPage.value = Math.min(
        currentPage.value,
        Math.max(1, Math.ceil(filteredItems.value.length / pageSize))
      )
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  const open = (row?: ClinicServiceItem) => {
    editingId.value = row?.id ?? null
    Object.assign(
      form,
      row
        ? {
            name: row.name,
            type: row.type,
            category: row.category,
            package_items: (row.package_items || []).map((part) => ({ ...part })),
            price: Number(row.price),
            duration_minutes: row.duration_minutes,
            enabled: row.enabled
          }
        : blank(activeCategory.value)
    )
    visible.value = true
  }
  const onFormCategoryChange = (category: ServiceItemCategory) => {
    form.type = blank(category).type
    if (category !== '套餐') form.package_items = []
  }
  const save = async () => {
    if (!form.name.trim()) return ElMessage.warning('请填写名称')
    if (
      form.category === '套餐' &&
      (!form.package_items?.length || form.package_items.some((part) => !part.service_item_id))
    )
      return ElMessage.warning('请选择套餐包含的项目')
    saving.value = true
    try {
      const data = {
        ...form,
        name: form.name.trim(),
        package_items:
          form.category === '套餐'
            ? form.package_items.map(({ service_item_id, quantity }) => ({
                service_item_id,
                quantity
              }))
            : []
      }
      if (editingId.value) await updateClinicServiceItem(editingId.value, data)
      else await createClinicServiceItem(data)
      ElMessage.success('保存成功')
      visible.value = false
      activeCategory.value = form.category
      await load()
    } finally {
      saving.value = false
    }
  }
  const remove = async (row: ClinicServiceItem) => {
    try {
      await ElMessageBox.confirm(
        `删除“${row.name}”？已产生的收费记录不会受影响。`,
        '删除诊疗项目',
        { type: 'warning' }
      )
      await deleteClinicServiceItem(row.id)
      ElMessage.success('已删除')
      await load()
    } catch {
      /* Canceled or handled by request layer. */
    }
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .service-page {
    min-height: 100%;
    background: var(--el-bg-color);
  }
  .catalog-header {
    position: sticky;
    z-index: 2;
    top: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 48px;
    padding: 0 20px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    background: var(--el-bg-color);
  }
  .category-tabs {
    display: flex;
    align-items: stretch;
    gap: 24px;
    min-width: 0;
    overflow: hidden;
  }
  .category-tabs button {
    position: relative;
    flex: 0 0 auto;
    padding: 14px 0 12px;
    border: 0;
    background: transparent;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    font-size: 14px;
  }
  .category-tabs button.active {
    color: var(--el-text-color-primary);
    font-weight: 600;
  }
  .category-tabs button.active::after {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 3px;
    border-radius: 2px;
    background: var(--el-color-primary);
    content: '';
  }
  .catalog-header > .el-button {
    flex: 0 0 auto;
  }
  .catalog-body {
    padding: 28px 20px 24px;
  }
  .search-row {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
  }
  .search-row .el-input {
    width: min(100%, 324px);
  }
  .load-error {
    margin-bottom: 16px;
  }
  .catalog-table {
    width: 100%;
  }
  .name-link {
    font-weight: 400;
  }
  .pagination-row {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
  }
  .package-editor {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
    width: 100%;
  }
  .package-part {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
  }
  .part-select {
    flex: 1;
    min-width: 0;
  }
  .part-quantity {
    width: 110px;
  }
  .unit {
    margin-left: 8px;
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }
  @media (max-width: 700px) {
    .catalog-header {
      padding: 0 12px;
    }
    .category-tabs {
      gap: 16px;
    }
    .catalog-body {
      padding: 20px 12px;
    }
    .package-part {
      flex-wrap: wrap;
    }
  }
</style>
