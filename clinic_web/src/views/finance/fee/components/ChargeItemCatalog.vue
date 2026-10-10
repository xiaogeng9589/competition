<template>
  <aside class="charge-catalog">
    <header>收费项目</header>
    <ElScrollbar class="catalog-scroll" v-loading="loading">
      <div v-if="failed" class="catalog-error"
        ><span>收费项目加载失败</span
        ><ElButton link type="primary" @click="load">重新加载</ElButton></div
      >
      <ElEmpty
        v-else-if="!loading && !filtered.length"
        description="暂无匹配项目"
        :image-size="45"
      />
      <ElCollapse v-else v-model="expanded">
        <ElCollapseItem
          v-for="group in groups"
          :key="group.title"
          :name="group.title"
          :title="group.title"
        >
          <button
            v-for="item in group.items"
            :key="item.id"
            class="catalog-item"
            :disabled="disabled || adding"
            :title="item.name"
            @click="emit('add', item)"
            ><span>{{ item.name }}</span
            ><small>¥{{ Number(item.price).toFixed(2) }}</small></button
          >
          <div v-if="!group.items.length" class="category-empty">暂无项目</div>
        </ElCollapseItem>
      </ElCollapse>
    </ElScrollbar>
    <footer>{{ disabled ? '选择患者及就诊记录后可添加项目' : '点击项目加入当前收费单' }}</footer>
  </aside>
</template>
<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { fetchClinicServiceItems, type ClinicServiceItem } from '@/api/clinic-service-items'
  const props = defineProps<{ query: string; disabled: boolean; adding: boolean }>()
  const emit = defineEmits<{ add: [item: ClinicServiceItem] }>()
  const items = ref<ClinicServiceItem[]>([])
  const loading = ref(false)
  const failed = ref(false)
  const expanded = ref(['其他费用'])
  const filtered = computed(() =>
    items.value.filter(
      (item) => item.enabled && item.name.toLowerCase().includes(props.query.trim().toLowerCase())
    )
  )
  const groups = computed(() => [
    {
      title: '检查检验',
      items: filtered.value.filter((item) => ['检查', '检验'].includes(item.category))
    },
    {
      title: '治疗项目',
      items: filtered.value.filter((item) => item.category === '治疗理疗' && item.type !== '护理费')
    },
    {
      title: '理护项目',
      items: filtered.value.filter(
        (item) => item.type === '护理费' && !['检查', '检验'].includes(item.category)
      )
    },
    {
      title: '其他费用',
      items: filtered.value.filter(
        (item) => !['检查', '检验', '治疗理疗'].includes(item.category) && item.type !== '护理费'
      )
    }
  ])
  watch(
    () => props.query,
    () => {
      if (props.query.trim())
        expanded.value = groups.value
          .filter((group) => group.items.length)
          .map((group) => group.title)
    }
  )
  const load = async () => {
    loading.value = true
    failed.value = false
    try {
      items.value = (await fetchClinicServiceItems(true)).list || []
    } catch {
      failed.value = true
    } finally {
      loading.value = false
    }
  }
  onMounted(load)
</script>
<style scoped lang="scss">
  .charge-catalog {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    background: var(--el-bg-color);
  }
  header {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 60px;
    flex-shrink: 0;
    font-weight: 600;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .catalog-scroll {
    flex: 1;
    min-height: 0;
  }
  :deep(.el-collapse) {
    border: 0;
    padding: 0 12px;
  }
  :deep(.el-collapse-item__header) {
    min-height: 44px;
    height: auto;
    font-weight: 500;
  }
  :deep(.el-collapse-item__content) {
    padding: 4px 0 10px;
  }
  :deep(.el-collapse-item__wrap) {
    background: var(--el-fill-color-lighter);
  }
  .catalog-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 12px;
    width: 100%;
    border: 0;
    background: transparent;
    text-align: left;
    cursor: pointer;
    color: var(--el-text-color-primary);
    font-size: 13px;
  }
  .catalog-item:hover:not(:disabled) {
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }
  .catalog-item:disabled {
    cursor: default;
  }
  .catalog-item span {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .catalog-item small {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }
  .category-empty {
    padding: 12px;
    color: var(--el-text-color-placeholder);
  }
  footer {
    padding: 12px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .catalog-error {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    padding: 32px 8px;
  }
</style>
