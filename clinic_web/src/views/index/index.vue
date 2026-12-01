<!-- 布局容器 -->
<template>
  <div class="app-layout" :class="{ 'is-fullscreen': isFullscreen, 'is-dark-shell': isDark }">
    <ArtDarkShellBackdrop :is-dark="isDark" />

    <div id="app-header">
      <ArtHeaderBar />
    </div>

    <div class="app-body">
      <aside id="app-custom-sidebar">
        <ArtCustomSidebar />
      </aside>

      <aside id="app-system-sidebar">
        <ArtSidebarMenu />
      </aside>

      <main id="app-main">
        <div id="app-content">
          <ArtPageContent />
        </div>
      </main>
    </div>

    <div id="app-global">
      <ArtGlobalComponent />
    </div>
  </div>
</template>

<script setup lang="ts">
  import { useFullscreen } from '@vueuse/core'
  import { storeToRefs } from 'pinia'
  import { useSettingStore } from '@/store/modules/setting'
  import ArtDarkShellBackdrop from '@/components/core/layouts/art-dark-shell-backdrop/index.vue'
  import ArtCustomSidebar from '@/components/core/layouts/art-menus/art-custom-sidebar/index.vue'
  import ArtSidebarMenu from '@/components/core/layouts/art-menus/art-sidebar-menu/index.vue'

  defineOptions({ name: 'AppLayout' })

  const { isFullscreen } = useFullscreen()
  const { isDark } = storeToRefs(useSettingStore())
</script>

<style lang="scss" scoped>
  @use './style';
</style>
