<!-- 患者咨询（AI 身边医生 · 极简对话抽屉） -->
<template>
  <div>
    <ElDrawer
      v-model="isDrawerVisible"
      :size="isMobile ? '100%' : 'min(1080px, 94vw)'"
      :with-header="false"
      :body-style="{ padding: 0 }"
    >
      <div class="ai-doctor-drawer">
        <div class="drawer-top-bar">
          <div class="drawer-title-group">
            <strong>患者咨询</strong>
            <span
              v-if="handoffStore.pendingCount > 0"
              class="drawer-pending-pill"
              :class="{ 'is-red-card': handoffStore.hasRedCard }"
            >
              {{ handoffStore.hasRedCard ? '急 · ' : '' }}{{ handoffStore.pendingCount }} 条待回复
            </span>
            <span v-else class="drawer-sub-text">AI 助手自动值守中</span>
          </div>

          <div class="drawer-top-actions">
            <ElButton
              :icon="Refresh"
              circle
              size="small"
              text
              :loading="handoffStore.listLoading"
              @click="handoffStore.refreshList(false)"
            />
            <ElButton :icon="Close" circle size="small" text @click="closeChat" />
          </div>
        </div>

        <PatientHandoffPane :is-mobile="isMobile" />
      </div>
    </ElDrawer>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, onUnmounted, ref } from 'vue'
  import { useWindowSize } from '@vueuse/core'
  import { Close, Refresh } from '@element-plus/icons-vue'
  import { usePatientHandoffStore } from '@/store/modules/patientHandoff'
  import { mittBus } from '@/utils/sys'
  import PatientHandoffPane from './PatientHandoffPane.vue'

  defineOptions({ name: 'ArtChatWindow' })

  const MOBILE_BREAKPOINT = 640
  const handoffStore = usePatientHandoffStore()
  const { width } = useWindowSize()

  const isDrawerVisible = ref(false)
  const isMobile = computed(() => width.value < MOBILE_BREAKPOINT)

  const openChat = async () => {
    isDrawerVisible.value = true
    await handoffStore.refreshList(false)
    if (handoffStore.sessions.length > 0) {
      const target =
        handoffStore.sessions.find((s) => s.needs_attention) ||
        handoffStore.sessions.find((s) => s.id === handoffStore.activeSessionId) ||
        handoffStore.sessions[0]
      await handoffStore.loadDetail(target.id)
    }
  }

  const closeChat = () => {
    isDrawerVisible.value = false
  }

  onMounted(() => {
    mittBus.on('openChat', openChat)
  })

  onUnmounted(() => {
    mittBus.off('openChat', openChat)
  })
</script>

<style scoped lang="scss">
  .ai-doctor-drawer {
    display: flex;
    flex-direction: column;
    width: 100%;
    height: 100%;
    color: var(--el-text-color-primary);
    background: var(--el-bg-color);
  }

  .drawer-top-bar {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: space-between;
    height: 52px;
    padding: 0 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .drawer-title-group {
    display: flex;
    gap: 10px;
    align-items: center;

    strong {
      font-size: 15px;
      font-weight: 700;
    }
  }

  .drawer-sub-text {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .drawer-pending-pill {
    padding: 2px 9px;
    font-size: 11px;
    font-weight: 600;
    color: #d97706;
    background: rgb(245 158 11 / 14%);
    border-radius: 999px;

    &.is-red-card {
      color: #fff;
      background: #ef4444;
    }
  }

  .drawer-top-actions {
    display: flex;
    gap: 4px;
    align-items: center;
  }
</style>
