import request from '@/utils/http'

/**
 * 获取同诊所员工列表
 */
export function fetchChatContacts() {
  return request.get({
    url: '/api/chat/contacts'
  })
}

/**
 * 获取活跃会话列表
 */
export function fetchChatConversations() {
  return request.get({
    url: '/api/chat/conversations'
  })
}

/**
 * 分页获取聊天记录
 * @param conversationId 会话ID
 * @param params 分页参数
 */
export function fetchChatMessages(conversationId: number, params?: any) {
  return request.get({
    url: `/api/chat/conversations/${conversationId}/messages`,
    params
  })
}

/**
 * 发送聊天消息
 * @param data { receiver_id, content, type }
 */
export function fetchSendChatMessage(data: { receiver_id: number; content: string; type?: string }) {
  return request.post({
    url: '/api/chat/messages',
    data
  })
}

/**
 * 标记会话已读
 * @param data { conversation_id }
 */
export function fetchMarkChatRead(conversationId: number) {
  return request.post({
    url: '/api/chat/messages/read',
    data: { conversation_id: conversationId }
  })
}
