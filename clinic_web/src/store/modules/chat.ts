import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { useUserStore } from './user'
import { useWorkspaceStore } from './workspace'
import {
  fetchChatContacts,
  fetchChatConversations,
  fetchChatMessages,
  fetchSendChatMessage,
  fetchMarkChatRead
} from '@/api/chat'

export interface ChatMessage {
  id: number
  conversation_id: number
  sender_id: number
  content: string
  type: 'text' | 'image' | 'file'
  is_read: boolean
  created_at: string
  status?: 'sending' | 'success' | 'error' // 消息发送状态
  tempId?: string // 临时ID用于乐观UI更新
  sender?: {
    id: number
    name: string
    avatar: string
  }
}

export interface ChatConversation {
  id: number
  other_user: {
    id: number
    name: string
    avatar: string
    is_online: boolean
  }
  last_message: {
    content: string
    time: string
    type: string
  } | null
  unread_count: number
  updated_at: string
}

export interface ChatContact {
  id: number
  real_name: string
  username: string
  avatar: string
  role_id: number
}

export const useChatStore = defineStore('chatStore', () => {
  const contacts = ref<ChatContact[]>([])
  const conversations = ref<ChatConversation[]>([])
  const messagesMap = ref<Record<number, ChatMessage[]>>({})
  const currentConversationId = ref<number | null>(null)

  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()

  // 计算属性：全局总未读数
  const totalUnreadCount = computed(() => {
    return conversations.value.reduce((total, conv) => total + conv.unread_count, 0)
  })

  /**
   * 初始化 Echo 监听
   */
  function setupEcho(userId: number | string, clinicId: number | null) {
    if (!window.Echo || !clinicId) return

    const channelName = `workspace.clinic.${clinicId}.chat.${userId}`
    window.Echo.private(channelName).listen('.chat.message_sent', (e: any) => {
      handleIncomingMessage(e.message)
    })

    getConversations()
  }

  /**
   * 停止 Echo 监听
   */
  function leaveEcho(userId: number | string, clinicId: number | null) {
    if (window.Echo && clinicId) {
      window.Echo.leave(`workspace.clinic.${clinicId}.chat.${userId}`)
    }
  }

  watch(
    () => [userStore.info.id, workspaceStore.current?.clinic_id] as const,
    ([newId, newClinicId], previous) => {
      const [oldId, oldClinicId] = previous || []
      if (oldId) leaveEcho(oldId, oldClinicId ?? null)
      if (newId) setupEcho(newId, newClinicId ?? null)
    },
    { immediate: true }
  )

  async function getContacts() {
    const res = await fetchChatContacts()
    contacts.value = res as ChatContact[]
  }

  async function getConversations() {
    const res = await fetchChatConversations()
    conversations.value = res as ChatConversation[]
  }

  async function getMessages(conversationId: number) {
    const res = await fetchChatMessages(conversationId)
    const data = (res as any).data || []
    messagesMap.value[conversationId] = data
  }

  /**
   * 发送消息 (支持乐观UI更新)
   */
  async function sendMessage(
    receiverId: number,
    content: string,
    type: 'text' | 'image' | 'file' = 'text'
  ) {
    const tempId = `temp_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`
    const convId = currentConversationId.value || 0 // 假设已经选择了会话，对于新会话逻辑在外部处理

    // 1. 创建乐观 UI 消息对象
    const optimisticMessage: ChatMessage = {
      id: -1, // 临时 ID
      tempId,
      conversation_id: convId,
      sender_id: userStore.info.id || 0,
      content,
      type,
      is_read: false,
      created_at: new Date().toISOString(),
      status: 'sending'
    }

    // 2. 将消息加入列表
    if (!messagesMap.value[convId]) {
      messagesMap.value[convId] = []
    }
    messagesMap.value[convId].push(optimisticMessage)

    try {
      // 3. 执行 API 调用
      const res = await fetchSendChatMessage({ receiver_id: receiverId, content, type })
      const newMessage = res as ChatMessage
      const realConvId = newMessage.conversation_id

      // 4. 更新乐观消息为真实消息
      if (messagesMap.value[realConvId]) {
        const index = messagesMap.value[realConvId].findIndex((m) => m.tempId === tempId)
        if (index !== -1) {
          messagesMap.value[realConvId][index] = { ...newMessage, status: 'success' }
        } else {
          // 如果原来的 tempId 没找到（可能是跨会话了），则直接 push
          messagesMap.value[realConvId].push({ ...newMessage, status: 'success' })
        }
      }

      await getConversations()
      return newMessage
    } catch (error) {
      // 5. 标记发送失败
      const targetConvId = convId
      if (messagesMap.value[targetConvId]) {
        const index = messagesMap.value[targetConvId].findIndex((m) => m.tempId === tempId)
        if (index !== -1) {
          messagesMap.value[targetConvId][index].status = 'error'
        }
      }
      throw error
    }
  }

  /**
   * 重新发送消息
   */
  async function resendMessage(message: ChatMessage, receiverId: number) {
    if (message.status !== 'error') return

    message.status = 'sending'
    const tempId = message.tempId
    const convId = message.conversation_id

    try {
      const res = await fetchSendChatMessage({
        receiver_id: receiverId,
        content: message.content,
        type: message.type
      })
      const newMessage = res as ChatMessage

      if (messagesMap.value[convId]) {
        const index = messagesMap.value[convId].findIndex((m) => m.tempId === tempId)
        if (index !== -1) {
          messagesMap.value[convId][index] = { ...newMessage, status: 'success' }
        }
      }

      await getConversations()
    } catch (error) {
      message.status = 'error'
      throw error
    }
  }

  async function markAsRead(conversationId: number) {
    await fetchMarkChatRead(conversationId)
    const conv = conversations.value.find((c) => c.id === conversationId)
    if (conv) {
      conv.unread_count = 0
    }
  }

  function getConversationByUserId(userId: number) {
    return conversations.value.find((c) => c.other_user.id === userId)
  }

  function handleIncomingMessage(message: ChatMessage) {
    const convId = message.conversation_id

    if (messagesMap.value[convId]) {
      const exists = messagesMap.value[convId].some((m) => m.id === message.id)
      if (!exists) {
        messagesMap.value[convId].push({ ...message, status: 'success' })
      }
    }

    const convIndex = conversations.value.findIndex((c) => c.id === convId)
    if (convIndex !== -1) {
      const conv = conversations.value[convIndex]
      conv.last_message = {
        content: message.content,
        time: new Date(message.created_at).toLocaleTimeString([], {
          hour: '2-digit',
          minute: '2-digit'
        }),
        type: message.type
      }

      if (currentConversationId.value !== convId) {
        conv.unread_count++
      }

      conversations.value.splice(convIndex, 1)
      conversations.value.unshift(conv)
    } else {
      getConversations()
    }
  }

  function clearWorkspaceState() {
    contacts.value = []
    conversations.value = []
    messagesMap.value = {}
    currentConversationId.value = null
  }

  return {
    contacts,
    conversations,
    messagesMap,
    currentConversationId,
    totalUnreadCount,
    getContacts,
    getConversations,
    getMessages,
    sendMessage,
    resendMessage,
    markAsRead,
    handleIncomingMessage,
    getConversationByUserId,
    clearWorkspaceState
  }
})
