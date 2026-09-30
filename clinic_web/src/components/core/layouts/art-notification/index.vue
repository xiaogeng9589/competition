<!-- 通知组件 -->
<template>
  <div
    class="art-notification-panel art-card-sm !shadow-xl"
    :style="{
      transform: show ? 'scaleY(1)' : 'scaleY(0.9)',
      opacity: show ? 1 : 0
    }"
    v-show="visible"
    @click.stop
  >
    <div class="flex-cb px-3.5 mt-3.5">
      <span class="text-base font-medium text-g-800">{{ $t('notice.title') }}</span>
      <span
        class="text-xs text-g-800 px-1.5 py-1 c-p select-none rounded hover:bg-g-200"
        @click="handleMarkAllRead"
      >
        {{ $t('notice.btnRead') }}
      </span>
    </div>

    <!-- 通知列表 -->
    <div class="w-full h-[calc(100%-65px)]">
      <div class="h-[calc(100%-60px)] overflow-y-scroll scrollbar-thin">
        <ul v-if="notificationStore.notifications.length > 0">
          <li
            v-for="item in notificationStore.notifications"
            :key="item.id"
            class="box-border flex items-start px-3.5 py-3.5 c-p last:border-b-0 hover:bg-g-200/60 transition-colors group"
            :class="{ 'opacity-50': item.is_read }"
            @click="openDetail(item)"
          >
            <!-- 左侧圆点 + 图标 -->
            <div class="relative shrink-0">
              <div
                v-if="!item.is_read"
                class="absolute -top-0.5 -left-0.5 size-2 bg-danger rounded-full z-10"
              ></div>
              <div
                class="size-9 leading-9 text-center rounded-lg flex-cc"
                :class="[getLevelStyle(item.level).iconClass]"
              >
                <ArtSvgIcon class="text-lg !bg-transparent" :icon="getLevelStyle(item.level).icon" />
              </div>
            </div>

            <!-- 内容区 -->
            <div class="flex-1 min-w-0 ml-3">
              <h4 class="text-sm font-normal leading-5.5 text-g-900 truncate">{{ item.title }}</h4>
              <p class="mt-0.5 text-xs text-g-500 line-clamp-1">{{ item.content }}</p>
              <div class="mt-1 flex items-center gap-2">
                <span v-if="item.sender" class="text-xs text-g-400">{{ item.sender.real_name }}</span>
                <span class="text-xs text-g-400">{{ formatTime(item.created_at) }}</span>
              </div>
            </div>

            <!-- 右侧操作按钮 -->
            <div
              class="shrink-0 ml-2 flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity"
              @click.stop
            >
              <ElTooltip :content="item.is_read ? '标记未读' : '标记已读'" placement="top">
                <div
                  class="size-7 flex-cc rounded hover:bg-g-300/60 c-p"
                  @click="handleToggleRead(item)"
                >
                  <ArtSvgIcon
                    :icon="item.is_read ? 'ri:mail-unread-line' : 'ri:mail-check-line'"
                    class="text-sm text-g-500"
                  />
                </div>
              </ElTooltip>
            </div>
          </li>
        </ul>

        <!-- 空状态 -->
        <div
          v-else
          class="flex flex-col items-center justify-center h-full text-g-500 !bg-transparent pb-10"
        >
          <ArtSvgIcon icon="system-uicons:inbox" class="text-5xl" />
          <p class="mt-3.5 text-xs !bg-transparent">暂无通知</p>
        </div>
      </div>

      <div class="relative box-border w-full px-3.5">
        <ElButton v-if="false" class="w-full mt-3" @click="handleViewAll" v-ripple>
          {{ $t('notice.viewAll') }}
        </ElButton>
      </div>
    </div>

    <div class="h-25"></div>
  </div>

  <!-- 通知详情弹窗 -->
  <ElDialog
    v-model="detailVisible"
    :title="currentNotification?.title"
    width="480px"
    :close-on-click-modal="true"
    class="notification-detail-dialog"
    append-to-body
  >
    <template v-if="currentNotification">
      <div class="flex items-center gap-2 mb-4">
        <div
          class="size-8 leading-8 text-center rounded-lg flex-cc shrink-0"
          :class="[getLevelStyle(currentNotification.level).iconClass]"
        >
          <ArtSvgIcon class="text-base !bg-transparent" :icon="getLevelStyle(currentNotification.level).icon" />
        </div>
        <ElTag
          :type="levelTagType(currentNotification.level)"
          size="small"
          effect="light"
        >
          {{ levelLabel(currentNotification.level) }}
        </ElTag>
        <span class="text-xs text-g-400 ml-auto">{{ formatTime(currentNotification.created_at) }}</span>
      </div>

      <div class="text-sm text-g-700 leading-6 whitespace-pre-wrap">
        {{ currentNotification.content }}
      </div>

      <div v-if="currentNotification.sender" class="mt-4 pt-3 border-t border-g-200 flex items-center gap-2">
        <ArtSvgIcon icon="ri:user-3-line" class="text-sm text-g-400" />
        <span class="text-xs text-g-400">发送人：{{ currentNotification.sender.real_name }}</span>
      </div>
    </template>

    <template #footer>
      <div class="flex justify-end gap-2">
        <ElButton
          size="default"
          @click="handleToggleReadFromDialog"
        >
          {{ currentNotification?.is_read ? '标记为未读' : '标记为已读' }}
        </ElButton>
        <ElButton type="primary" @click="detailVisible = false">关闭</ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, watch } from 'vue'
  import { useI18n } from 'vue-i18n'
  import { useNotificationStore, type NotificationItem } from '@/store/modules/notification'
  import dayjs from 'dayjs'
  import relativeTime from 'dayjs/plugin/relativeTime'
  import 'dayjs/locale/zh-cn'

  dayjs.extend(relativeTime)
  dayjs.locale('zh-cn')

  defineOptions({ name: 'ArtNotification' })

  interface LevelStyle {
    icon: string
    iconClass: string
  }

  const { t } = useI18n()
  const notificationStore = useNotificationStore()

  const props = defineProps<{
    value: boolean
  }>()

  const emit = defineEmits<{
    'update:value': [value: boolean]
  }>()

  const show = ref(false)
  const visible = ref(false)

  // 详情弹窗
  const detailVisible = ref(false)
  const currentNotification = ref<NotificationItem | null>(null)

  // 级别 → 图标样式映射
  const levelStyleMap: Record<string, LevelStyle> = {
    info: {
      icon: 'ri:notification-3-line',
      iconClass: 'bg-theme/12 text-theme'
    },
    success: {
      icon: 'ri:checkbox-circle-line',
      iconClass: 'bg-success/12 text-success'
    },
    warning: {
      icon: 'ri:alert-line',
      iconClass: 'bg-warning/12 text-warning'
    },
    error: {
      icon: 'ri:error-warning-line',
      iconClass: 'bg-danger/12 text-danger'
    }
  }

  const defaultStyle: LevelStyle = {
    icon: 'ri:notification-3-line',
    iconClass: 'bg-theme/12 text-theme'
  }

  const getLevelStyle = (level: string): LevelStyle => {
    return levelStyleMap[level] || defaultStyle
  }

  /** 级别 → Tag 类型映射 */
  const levelTagType = (level: string): 'primary' | 'success' | 'warning' | 'danger' | 'info' => {
    const map: Record<string, 'primary' | 'success' | 'warning' | 'danger' | 'info'> = {
      info: 'info', success: 'success', warning: 'warning', error: 'danger'
    }
    return map[level] || 'info'
  }

  /** 级别 → 中文标签 */
  const levelLabel = (level: string): string => {
    const map: Record<string, string> = {
      info: '通知', success: '成功', warning: '警告', error: '紧急'
    }
    return map[level] || '通知'
  }

  /** 格式化时间为相对时间 */
  const formatTime = (time: string): string => {
    return dayjs(time).fromNow()
  }

  /** 动画管理 */
  const showNotice = (open: boolean) => {
    if (open) {
      visible.value = true
      notificationStore.getNotifications()
      setTimeout(() => {
        show.value = true
      }, 5)
    } else {
      show.value = false
      setTimeout(() => {
        visible.value = false
      }, 350)
    }
  }

  /** 打开详情弹窗 */
  const openDetail = (item: NotificationItem) => {
    currentNotification.value = item
    detailVisible.value = true
    // 如果未读，打开时自动标记已读
    if (!item.is_read) {
      notificationStore.toggleRead(item.id)
    }
  }

  /** 列表中切换已读/未读 */
  const handleToggleRead = async (item: NotificationItem) => {
    await notificationStore.toggleRead(item.id)
  }

  /** 弹窗中切换已读/未读 */
  const handleToggleReadFromDialog = async () => {
    if (currentNotification.value) {
      await notificationStore.toggleRead(currentNotification.value.id)
    }
  }

  /** 全部已读 */
  const handleMarkAllRead = async () => {
    await notificationStore.markAllAsRead()
  }

  /** 查看全部 */
  const handleViewAll = () => {
    emit('update:value', false)
    console.log('查看全部通知')
  }

  // 监听属性变化
  watch(
    () => props.value,
    (newValue) => {
      showNotice(newValue)
    }
  )
</script>

<style scoped>
  @reference '@styles/core/tailwind.css';

  .art-notification-panel {
    @apply absolute 
    top-14.5 
    right-5 
    w-90 
    h-125 
    overflow-hidden 
    transition-all 
    duration-300
    origin-top 
    will-change-[top,left] 
    max-[640px]:top-[65px]
    max-[640px]:right-0
    max-[640px]:w-full 
    max-[640px]:h-[80vh];
  }

  .scrollbar-thin::-webkit-scrollbar {
    width: 5px !important;
  }

  .dark .scrollbar-thin::-webkit-scrollbar-track {
    background-color: var(--default-box-color);
  }

  .dark .scrollbar-thin::-webkit-scrollbar-thumb {
    background-color: #222 !important;
  }
</style>
