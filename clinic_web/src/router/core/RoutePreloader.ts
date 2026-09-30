/**
 * 路由组件预加载器
 *
 * 只预加载页面组件代码，不挂载组件，因此不会触发页面 setup/onMounted 中的数据请求。
 *
 * @module router/core/RoutePreloader
 */

import type { Router } from 'vue-router'

type RouteComponentLoader = () => Promise<unknown>

const PRELOAD_BATCH_SIZE = 4
const PRELOAD_IDLE_DELAY = 120

const preloadedLoaders = new WeakSet<RouteComponentLoader>()
const queuedLoaders = new Set<RouteComponentLoader>()
let isDraining = false

/**
 * 将当前已注册路由的懒加载组件加入预加载队列。
 */
export function preloadRouteComponents(router: Router): void {
  if (typeof window === 'undefined') {
    return
  }

  collectLazyComponentLoaders(router).forEach((loader) => {
    if (!preloadedLoaders.has(loader) && !queuedLoaders.has(loader)) {
      queuedLoaders.add(loader)
    }
  })

  if (!isDraining && queuedLoaders.size > 0) {
    isDraining = true
    scheduleDrain()
  }
}

function collectLazyComponentLoaders(router: Router): RouteComponentLoader[] {
  return router
    .getRoutes()
    .flatMap((route) => Object.values(route.components ?? {}))
    .filter(isLazyComponentLoader)
}

function isLazyComponentLoader(component: unknown): component is RouteComponentLoader {
  return typeof component === 'function' && component.length === 0
}

function scheduleDrain(): void {
  const run = () => {
    void drainQueue()
  }

  if ('requestIdleCallback' in window) {
    window.requestIdleCallback(run, { timeout: 2000 })
    return
  }

  globalThis.setTimeout(run, PRELOAD_IDLE_DELAY)
}

async function drainQueue(): Promise<void> {
  const batch = Array.from(queuedLoaders).slice(0, PRELOAD_BATCH_SIZE)
  batch.forEach((loader) => queuedLoaders.delete(loader))

  await Promise.allSettled(batch.map(preloadComponent))

  if (queuedLoaders.size > 0) {
    scheduleDrain()
    return
  }

  isDraining = false
}

async function preloadComponent(loader: RouteComponentLoader): Promise<void> {
  if (preloadedLoaders.has(loader)) {
    return
  }

  try {
    await loader()
    preloadedLoaders.add(loader)
  } catch (error) {
    console.warn('[RoutePreloader] 页面组件预加载失败:', error)
  }
}
