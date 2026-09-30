<template>
  <div class="page-content">
    <ElCard v-loading="loading" shadow="never">
      <template #header>
        <div class="store-header">
          <span>平台门店概览</span>
          <ElTag type="success">单店演示</ElTag>
        </div>
      </template>
      <ElDescriptions v-if="store" :column="2" border>
        <ElDescriptionsItem label="门店名称">{{ store.primary_clinic?.name || store.name }}</ElDescriptionsItem>
        <ElDescriptionsItem label="负责人">{{ store.owner?.real_name || '-' }}</ElDescriptionsItem>
        <ElDescriptionsItem label="门店数量">{{ store.clinics_count }}</ElDescriptionsItem>
        <ElDescriptionsItem label="服务状态">
          {{ store.service_status === 'read_only' ? '只读' : '正常运行' }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="使用版本">{{ store.subscription?.edition?.name || '单店版' }}</ElDescriptionsItem>
        <ElDescriptionsItem label="有效期">
          {{ store.subscription?.expires_at || '长期有效' }}
        </ElDescriptionsItem>
      </ElDescriptions>
      <ElEmpty v-else-if="!loading" description="暂无门店数据" />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { fetchPlatformOrganizations, type PlatformOrganization } from '@/api/platform'

  defineOptions({ name: 'PlatformStore' })

  const loading = ref(false)
  const store = ref<PlatformOrganization | null>(null)

  onMounted(async () => {
    loading.value = true
    try {
      const response = await fetchPlatformOrganizations({ page: 1, size: 1 })
      store.value = response.list[0] || null
    } finally {
      loading.value = false
    }
  })
</script>

<style scoped lang="scss">
  .store-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
</style>
