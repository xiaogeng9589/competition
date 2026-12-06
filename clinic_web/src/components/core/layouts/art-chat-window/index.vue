<!-- 患者咨询（手机截图式列表 + 分离式右侧对话框） -->
<template>
  <Teleport to="body">
    <Transition name="chat-overlay-fade">
      <div
        v-if="isOverlayVisible"
        class="chat-floating-backdrop"
        role="dialog"
        aria-modal="true"
        aria-label="患者咨询"
        @click.self="closeChat"
      >
        <div class="chat-floating-stage" @click.self="closeChat">
          <PatientHandoffPane :is-compact="isCompact" @close="closeChat" />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
  import { computed, onMounted, onUnmounted, ref } from 'vue'
  import { useWindowSize } from '@vueuse/core'
  import { usePatientHandoffStore } from '@/store/modules/patientHandoff'
  import { mittBus } from '@/utils/sys'
  import PatientHandoffPane from './PatientHandoffPane.vue'

  defineOptions({ name: 'ArtChatWindow' })

  const COMPACT_BREAKPOINT = 860
  const handoffStore = usePatientHandoffStore()
  const { width } = useWindowSize()

  const isOverlayVisible = ref(false)
  const isCompact = computed(() => width.value < COMPACT_BREAKPOINT)

  const openChat = async () => {
    // 初始仅弹出左侧手机样式患者列表，点击具体患者后再在右侧弹出分离的对话框
    handoffStore.clearActive()
    isOverlayVisible.value = true
    await handoffStore.refreshList(false)
  }

  const closeChat = () => {
    isOverlayVisible.value = false
    handoffStore.clearActive()
  }

  const handleKeydown = (event: KeyboardEvent) => {
    if (event.key !== 'Escape' || !isOverlayVisible.value) return
    if (handoffStore.activeSessionId !== null) {
      handoffStore.clearActive()
    } else {
      closeChat()
    }
  }

  onMounted(() => {
    mittBus.on('openChat', openChat)
    window.addEventListener('keydown', handleKeydown)
  })

  onUnmounted(() => {
    mittBus.off('openChat', openChat)
    window.removeEventListener('keydown', handleKeydown)
  })
</script>

<style scoped lang="scss">
  .chat-floating-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2600;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgb(15 23 42 / 34%);
    backdrop-filter: blur(4px);
  }

  .chat-floating-stage {
    display: flex;
    align-items: center;
    justify-content: center;
    max-width: 100%;
    max-height: 100%;
  }

  .chat-overlay-fade-enter-active,
  .chat-overlay-fade-leave-active {
    transition: opacity 0.2s ease;
  }

  .chat-overlay-fade-enter-from,
  .chat-overlay-fade-leave-to {
    opacity: 0;
  }

  @media (width <= 640px) {
    .chat-floating-backdrop {
      padding: 12px;
    }
  }
</style>
