<!-- 系统聊天窗口 -->
<template>
  <div>
    <ElDrawer
      v-model="isDrawerVisible"
      :size="isMobile ? '100%' : '800px'"
      :with-header="false"
      :body-style="{ padding: 0 }"
      @closed="handleDrawerClose"
    >
      <div class="flex h-full w-full bg-[var(--art-main-bg-color)]">
        <!-- 左侧会话列表 -->
        <div
          class="w-full sm:w-64 border-r-d flex flex-col h-full shrink-0 bg-[var(--art-main-bg-color)]"
          v-show="!isMobile || showFriendListOnMobile"
        >
          <div class="p-4 border-b-d flex flex-col gap-3 shrink-0">
            <div class="flex items-center justify-between">
              <span class="text-base font-medium">消息</span>
              <el-tooltip content="刷新消息" placement="bottom">
                <el-button
                  :icon="Refresh"
                  circle
                  size="small"
                  @click="chatStore.getConversations()"
                />
              </el-tooltip>
            </div>
            <!-- 搜索框 -->
            <el-input
              v-model="searchQuery"
              placeholder="搜索同事发起聊天..."
              :prefix-icon="Search"
              clearable
              size="small"
              @focus="isSearching = true"
              @blur="handleSearchBlur"
            />
          </div>

          <!-- 会话/搜索列表区 -->
          <ElScrollbar class="flex-1 app-scrollbar">
            <!-- 搜索结果 -->
            <div v-if="isSearching" class="bg-[#f5f5f5]">
              <div
                class="px-4 py-2 text-[11px] text-placeholder flex items-center justify-between border-b-d mb-1"
              >
                <span>同事列表 ({{ filteredContacts.length }})</span>
                <el-button link type="primary" size="small" @click="closeSearch"
                  >退出搜索</el-button
                >
              </div>
              <div
                v-for="contact in filteredContacts"
                :key="contact.id"
                class="group p-4 flex items-center gap-3 cursor-pointer transition-all hover:bg-[#ececec]"
                @click="selectContact(contact)"
              >
                <el-avatar :size="36" :src="contact.avatar">
                  {{ contact.real_name.charAt(0) }}
                </el-avatar>
                <div class="flex-1 min-w-0">
                  <div class="font-medium text-[14px] truncate">{{ contact.real_name }}</div>
                  <div class="text-[12px] text-placeholder truncate">@{{ contact.username }}</div>
                </div>
              </div>
              <div
                v-if="filteredContacts.length === 0"
                class="p-8 text-center text-placeholder text-xs"
              >
                未找到匹配的同事
              </div>
              <div class="border-b-d my-2 mx-4"></div>
            </div>

            <!-- 常规会话列表 -->
            <template v-if="!isSearching || searchQuery === ''">
              <div
                v-for="friend in friendList"
                :key="friend.id"
                class="group p-4 flex items-center gap-3 cursor-pointer transition-all hover:bg-[#ececec] active:bg-[#ececec]"
                :class="{ 'bg-chat-active': currentConversationId === friend.id }"
                @click="selectFriend(friend)"
              >
                <div class="relative shrink-0">
                  <el-avatar
                    :size="44"
                    :src="friend.other_user.avatar"
                    class="border-2 border-background"
                  >
                    {{ friend.other_user.name.charAt(0) }}
                  </el-avatar>
                  <!-- 未读角标 -->
                  <div
                    v-if="friend.unread_count > 0"
                    class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-danger text-white text-[10px] flex items-center justify-center rounded-full border-2 border-background font-bold"
                  >
                    {{ friend.unread_count > 99 ? '99+' : friend.unread_count }}
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between mb-1">
                    <span class="font-medium text-[15px] truncate">{{
                      friend.other_user.name
                    }}</span>
                    <span class="text-[11px] text-placeholder">{{
                      friend.last_message?.time
                    }}</span>
                  </div>
                  <div
                    class="text-[13px] text-secondary truncate pr-2 group-hover:text-primary transition-colors"
                  >
                    {{ friend.last_message?.content || '[开始聊天吧]' }}
                  </div>
                </div>
              </div>

              <!-- 无会话提示 -->
              <div
                v-if="friendList.length === 0 && !isSearching"
                class="p-8 text-center text-placeholder text-sm"
              >
                暂无会话，尝试搜索同事联系吧
              </div>
            </template>
          </ElScrollbar>
        </div>

        <!-- 右侧：详情对话层 -->
        <div
          v-if="currentFriend || pendingContact"
          class="flex-1 flex flex-col min-w-0 bg-background/50 overflow-hidden"
          v-show="!isMobile || !showFriendListOnMobile"
        >
          <div class="p-4 border-b-d flex items-center gap-3 shrink-0 h-[68px]">
            <button
              v-if="isMobile"
              class="p-2 -ml-2 hover:bg-secondary rounded-full transition-colors"
              @click="backToFriendList"
            >
              <i class="ri-arrow-left-s-line text-xl"></i>
            </button>
            <el-avatar :size="36" :src="currentFriend?.other_user.avatar || pendingContact?.avatar">
              {{ (currentFriend?.other_user.name || pendingContact?.real_name || '').charAt(0) }}
            </el-avatar>
            <div class="flex-1 min-w-0">
              <div class="font-semibold text-base truncate">{{
                currentFriend?.other_user.name || pendingContact?.real_name
              }}</div>
            </div>
            <ElIcon class="c-p hidden sm:block" :size="20" @click="closeChat">
              <Close />
            </ElIcon>
          </div>

          <!-- 消息记录区域 -->
          <ElScrollbar
            ref="messageContainer"
            class="flex-1 p-4 app-scrollbar"
            view-class="space-y-6"
          >
            <template v-if="currentMessages.length > 0">
              <div
                v-for="item in currentMessages"
                :key="item.id"
                class="flex flex-col"
                :class="item.sender_id == userStore.info.id ? 'items-end' : 'items-start'"
              >
                <div
                  class="flex gap-2 max-w-[85%] relative group-msg"
                  :class="item.sender_id == userStore.info.id ? 'flex-row-reverse' : 'flex-row'"
                >
                  <el-avatar
                    :size="36"
                    :src="
                      item.sender_id == userStore.info.id
                        ? userStore.info.avatar
                        : item.sender?.avatar || currentFriend?.other_user.avatar
                    "
                    class="shrink-0"
                  >
                    {{
                      (item.sender_id == userStore.info.id
                        ? userStore.info.real_name || '我'
                        : item.sender?.name || currentFriend?.other_user.name || ''
                      ).charAt(0)
                    }}
                  </el-avatar>
                  <div
                    class="p-3 rounded-2xl text-[14px] leading-relaxed shadow-sm break-all"
                    :class="
                      item.sender_id == userStore.info.id
                        ? 'bg-primary text-primary-foreground rounded-tr-none'
                        : 'bg-background border-d rounded-tl-none'
                    "
                  >
                    {{ item.content }}
                  </div>

                  <!-- 状态图标 (发送者可见，位于消息气泡外侧) -->
                  <div
                    v-if="
                      item.sender_id == userStore.info.id &&
                      item.status &&
                      item.status !== 'success'
                    "
                    class="flex items-center"
                  >
                    <ArtSvgIcon
                      v-if="item.status === 'sending'"
                      icon="ri:loader-2-line"
                      class="animate-spin text-placeholder text-sm"
                    />
                    <div
                      v-else-if="item.status === 'error'"
                      class="cursor-pointer hover:scale-110 transition-transform outline-none p-1"
                      @click.stop="handleResend(item)"
                    >
                      <el-tooltip content="发送失败，点击重试" placement="top">
                        <ArtSvgIcon icon="ri:error-warning-fill" class="text-danger text-lg" />
                      </el-tooltip>
                    </div>
                  </div>
                </div>
                <span class="text-[10px] text-placeholder mt-1 px-11">
                  {{ formatMessageTime(item.created_at) }}
                </span>
              </div>
            </template>
            <div
              v-else
              class="h-full flex flex-col justify-center items-center text-placeholder gap-2 opacity-50"
            >
              <ArtSvgIcon icon="ri:chat-voice-line" class="text-4xl" />
              <p>在此发起对话</p>
            </div>
          </ElScrollbar>

          <!-- 聊天输入区域 -->
          <div class="p-4 border-t-d shrink-0 bg-background">
            <div class="mb-3 flex items-center gap-4">
              <ArtSvgIcon
                icon="ri:image-line"
                class="c-p text-placeholder text-lg hover:text-primary transition-colors"
              />
              <ArtSvgIcon
                icon="ri:emotion-happy-line"
                class="c-p text-placeholder text-lg hover:text-primary transition-colors"
              />
              <ArtSvgIcon
                icon="ri:file-list-3-line"
                class="c-p text-placeholder text-lg hover:text-primary transition-colors"
              />
            </div>
            <div class="flex gap-3 items-end">
              <el-input
                v-model="messageText"
                type="textarea"
                :rows="3"
                placeholder="键入消息..."
                resize="none"
                class="flex-1"
                :input-style="{ height: '70px' }"
                @keyup.enter.prevent="sendMessage"
              />
              <el-button type="primary" :disabled="!messageText.trim()" @click="sendMessage">
                发送
              </el-button>
            </div>
          </div>
        </div>

        <!-- 空状态 -->
        <div
          v-else
          class="flex-1 flex flex-col justify-center items-center text-placeholder gap-4 bg-background/50"
          v-show="!isMobile || !showFriendListOnMobile"
        >
          <ArtSvgIcon icon="ri:chat-smile-2-line" class="text-6xl opacity-20" />
          <p>请选择一个会话开始聊条</p>
        </div>
      </div>
    </ElDrawer>
  </div>
</template>

<script setup lang="ts">
  import { nextTick, ref, computed, watch, onMounted, onUnmounted } from 'vue'
  import { useWindowSize } from '@vueuse/core'
  import {
    useChatStore,
    type ChatConversation,
    type ChatContact,
    type ChatMessage
  } from '@/store/modules/chat'
  import { useUserStore } from '@/store/modules/user'
  import { Close, Refresh, Search } from '@element-plus/icons-vue'
  import { mittBus } from '@/utils/sys'
  import dayjs from 'dayjs'
  import 'dayjs/locale/zh-cn'

  dayjs.locale('zh-cn')

  defineOptions({ name: 'ArtChatWindow' })

  // 常量定义
  const MOBILE_BREAKPOINT = 640
  const SCROLL_DELAY = 100

  // 状态管理
  const chatStore = useChatStore()
  const userStore = useUserStore()
  const { width } = useWindowSize()

  // 响应式状态
  const isDrawerVisible = ref(false)
  const showFriendListOnMobile = ref(true)
  const messageText = ref('')
  const messageContainer = ref<import('element-plus').ScrollbarInstance | null>(null)

  // 搜索相关状态
  const searchQuery = ref('')
  const isSearching = ref(false)
  const pendingContact = ref<ChatContact | null>(null) // 选中的但尚未建立会话的联系人

  // 计算属性
  const isMobile = computed(() => width.value < MOBILE_BREAKPOINT)
  const friendList = computed(() => chatStore.conversations)
  const currentConversationId = computed(() => chatStore.currentConversationId)
  const currentFriend = computed(() => {
    return friendList.value.find((f) => f.id === currentConversationId.value)
  })

  const currentMessages = computed(() => {
    if (currentConversationId.value) {
      return chatStore.messagesMap[currentConversationId.value] || []
    }
    // 处理未建立正式会话的新聊天
    if (pendingContact.value) {
      return chatStore.messagesMap[0] || []
    }
    return []
  })

  /**
   * 搜索过滤后的同事列表
   */
  const filteredContacts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase()
    if (!q) return chatStore.contacts
    return chatStore.contacts.filter(
      (c) => c.real_name.toLowerCase().includes(q) || c.username.toLowerCase().includes(q)
    )
  })

  // 监听当前消息变化，自动滚动并标记已读
  watch(
    () => currentMessages.value.length,
    (newLen, oldLen) => {
      if (newLen > oldLen && isDrawerVisible.value) {
        // 如果当前抽屉开启且正在对话，标记已读
        if (currentConversationId.value) {
          chatStore.markAsRead(currentConversationId.value)
        }
        scrollToBottom()
      }
    }
  )

  /**
   * 格式化消息时间
   */
  const formatMessageTime = (time: string) => {
    if (!time) return ''
    const d = dayjs(time)
    const now = dayjs()

    if (d.isSame(now, 'day')) {
      return `今天 ${d.format('HH:mm:ss')}`
    }
    if (d.isSame(now.subtract(1, 'day'), 'day')) {
      return `昨天 ${d.format('HH:mm:ss')}`
    }
    if (d.isSame(now, 'year')) {
      return d.format('MM-DD HH:mm:ss')
    }
    return d.format('YYYY-MM-DD HH:mm:ss')
  }

  // 方法
  const scrollToBottom = () => {
    nextTick(() => {
      setTimeout(() => {
        if (messageContainer.value) {
          messageContainer.value.setScrollTop(messageContainer.value.wrapRef?.scrollHeight || 0)
        }
      }, SCROLL_DELAY)
    })
  }

  const selectFriend = async (friend: ChatConversation) => {
    pendingContact.value = null
    chatStore.currentConversationId = friend.id
    if (isMobile.value) {
      showFriendListOnMobile.value = false
    }

    // 获取消息并标记已读
    await chatStore.getMessages(friend.id)
    await chatStore.markAsRead(friend.id)

    scrollToBottom()
  }

  /**
   * 选中联系人发起聊天
   */
  const selectContact = async (contact: ChatContact) => {
    // 检查是否已经存在与该用户的会话
    const existingConv = chatStore.getConversationByUserId(contact.id)
    if (existingConv) {
      selectFriend(existingConv)
      closeSearch()
    } else {
      // 标记为等待建立会话状态
      pendingContact.value = contact
      chatStore.currentConversationId = null
      if (isMobile.value) {
        showFriendListOnMobile.value = false
      }
      closeSearch()
    }
  }

  const closeSearch = () => {
    isSearching.value = false
    searchQuery.value = ''
  }

  const handleSearchBlur = () => {
    // 延迟关闭以便点击搜索结果时能先触发 click 事件
    setTimeout(() => {
      closeSearch()
    }, 200)
  }

  const handleDrawerClose = () => {
    closeSearch()
    pendingContact.value = null
  }

  const backToFriendList = () => {
    showFriendListOnMobile.value = true
  }

  const sendMessage = async () => {
    const text = messageText.value.trim()
    if (!text) return

    let receiverId: number | undefined

    if (currentFriend.value) {
      receiverId = currentFriend.value.other_user.id
    } else if (pendingContact.value) {
      receiverId = pendingContact.value.id
    }

    if (!receiverId) return

    messageText.value = '' // 先清空输入框提升体验

    try {
      const msg = await chatStore.sendMessage(receiverId, text)
      // 发送成功后，如果是新会话，我们需要切换到新生成的会话ID
      if (pendingContact.value) {
        pendingContact.value = null
        chatStore.currentConversationId = msg.conversation_id
      }
      scrollToBottom()
    } catch (error) {
      console.error('发送消息失败:', error)
    }
  }

  /**
   * 重新发送消息
   */
  const handleResend = async (item: ChatMessage) => {
    let receiverId: number | undefined
    if (currentFriend.value) {
      receiverId = currentFriend.value.other_user.id
    } else if (pendingContact.value) {
      receiverId = pendingContact.value.id
    }

    if (!receiverId) return

    try {
      await chatStore.resendMessage(item, receiverId)
      scrollToBottom()
    } catch (error) {
      console.error('重发失败:', error)
    }
  }

  const openChat = async () => {
    isDrawerVisible.value = true
    if (isMobile.value) {
      showFriendListOnMobile.value = true
    }

    // 获取最新会话列表和联系人列表
    await Promise.all([chatStore.getConversations(), chatStore.getContacts()])
    scrollToBottom()
  }

  const closeChat = () => {
    isDrawerVisible.value = false
  }

  // 生命周期
  onMounted(() => {
    mittBus.on('openChat', openChat)
  })

  onUnmounted(() => {
    mittBus.off('openChat', openChat)
  })
</script>

<style scoped lang="scss">
  .border-r-d {
    border-right: 1px solid var(--el-border-color-lighter);
  }

  .border-b-d {
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .border-t-d {
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .bg-chat-active {
    background-color: #f5f5f5;
  }

  .text-placeholder {
    color: var(--el-text-color-placeholder);
  }

  .shrink-0 {
    flex-shrink: 0;
  }
</style>
