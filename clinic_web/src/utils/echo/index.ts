import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// 将 Pusher 挂载到 window 对象
declare global {
  interface Window {
    Pusher: typeof Pusher
    Echo: Echo<'reverb'>
  }
}

window.Pusher = Pusher

// 动态获取当前访问的 host 与 port，确保 127.0.0.1 / localhost 及不同端口下均能正常连接网关
const currentHost = typeof window !== 'undefined' && window.location.hostname ? window.location.hostname : (import.meta.env.VITE_REVERB_HOST || 'localhost')
const currentPort = typeof window !== 'undefined' && window.location.port ? Number(window.location.port) : (import.meta.env.VITE_REVERB_PORT ? Number(import.meta.env.VITE_REVERB_PORT) : 80)
const isHttps = typeof window !== 'undefined' && window.location.protocol === 'https:'

// 创建 Echo 实例
const echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY || 'clinic-key',
  wsHost: currentHost,
  wsPort: currentPort,
  wssPort: currentPort,
  forceTLS: isHttps,
  enabledTransports: ['ws', 'wss'],
  disableStats: true,
  // 认证配置（如果需要私有频道）
  authEndpoint: '/broadcasting/auth',
  auth: {
    headers: {
      Authorization: `Bearer ${localStorage.getItem('devtoken') || ''}`
    }
  }
})

// 挂载到 window 对象，方便调试
window.Echo = echo

export function updateEchoAuthContext(workspace?: { type: string; id: number } | null): void {
  const connector = (echo as any).connector
  const auth = connector?.options?.auth || connector?.pusher?.config?.auth
  if (!auth) return

  auth.headers = {
    ...(auth.headers || {}),
    Authorization: `Bearer ${localStorage.getItem('devtoken') || ''}`
  }

  if (workspace) {
    auth.headers['X-Workspace-Type'] = workspace.type
    auth.headers['X-Workspace-Id'] = String(workspace.id)
  } else {
    delete auth.headers['X-Workspace-Type']
    delete auth.headers['X-Workspace-Id']
  }
}

export default echo
