import App from './App.vue'
import { createApp } from 'vue'
import { initStore } from './store'                 // Store
import { initRouter } from './router'               // Router
import language from './locales'                    // 国际化
import '@styles/core/tailwind.css'                  // tailwind
import '@styles/index.scss'                         // 样式
import '@utils/sys/console.ts'                      // 控制台输出内容
import '@utils/ui/iconify-loader'                   // 离线图标加载器
import { setupHybridDropdowns } from '@utils/ui/hybrid-dropdown'
import { setupGlobDirectives } from './directives'
import { setupErrorHandle } from './utils/sys/error-handle'
import '@/utils/echo'                               // WebSocket Echo

document.addEventListener(
  'touchstart',
  function () {},
  { passive: false }
)

const hideAppLoading = () => {
  const loading = document.getElementById('app-loading')
  if (!loading) return

  loading.classList.add('app-loading--hide')
  window.setTimeout(() => {
    loading.remove()
  }, 380)
}

const app = createApp(App)
initStore(app)
initRouter(app)
setupGlobDirectives(app)
setupErrorHandle(app)
setupHybridDropdowns()

app.use(language)
app.mount('#app')

requestAnimationFrame(hideAppLoading)
window.setTimeout(hideAppLoading, 5000)
