<template>
  <div class="page-content !border-0 !bg-transparent min-h-screen flex-cc">
    <div class="flex-cc max-md:!block max-md:text-center">
      <ThemeSvg :src="data.imgUrl" size="100%" class="!w-100" />
      <div class="ml-15 w-75 max-md:mx-auto max-md:mt-10 max-md:w-full max-md:text-center">
        <p class="text-xl leading-7 text-g-600 max-md:text-lg">{{ data.desc }}</p>
        <div class="mt-5 flex gap-3 max-md:justify-center">
          <ElButton type="primary" size="large" @click="backHome" v-ripple>{{ data.btnText }}</ElButton>
          <ElButton type="primary" plain size="large" class="!ml-0 !bg-transparent" @click="backLogin">
            {{ $t('exceptionPage.backToLogin') }}
          </ElButton>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { useCommon } from '@/hooks/core/useCommon'
  import { useUserStore } from '@/store/modules/user'
  import { useWorktabStore } from '@/store/modules/worktab'
  import { StorageConfig } from '@/utils/storage/storage-config'

  interface ExceptionData {
    /** 标题 */
    title: string
    /** 描述 */
    desc: string
    /** 按钮文本 */
    btnText: string
    /** 图片地址 */
    imgUrl: string
  }

  withDefaults(
    defineProps<{
      data: ExceptionData
    }>(),
    {}
  )

  const { homePath } = useCommon()

  const backLogin = () => {
    useUserStore().logOut({ navigate: false })
    useWorktabStore().clearAll()
    localStorage.removeItem('devtoken')
    localStorage.removeItem(StorageConfig.LAST_USER_ID_KEY)
    Object.keys(localStorage)
      .filter((key) => /^sys-v.*-(?:userStore|workspaceStore|worktabStore)$/.test(key))
      .forEach((key) => localStorage.removeItem(key))

    // 清除当前站点可由前端访问的 Cookie，包括设置在子路径上的 Cookie。
    const paths = ['/']
    const segments = window.location.pathname.split('/').filter(Boolean)
    for (let i = 1; i <= segments.length; i++) {
      paths.push(`/${segments.slice(0, i).join('/')}`)
    }
    document.cookie.split(';').forEach((cookie) => {
      const name = cookie.split('=')[0]?.trim()
      if (!name) return
      paths.forEach((path) => {
        document.cookie = `${name}=; Max-Age=0; path=${path}`
      })
    })

    const base = window.location.origin + (window.location.pathname || '/')
    window.location.replace(`${base}#/user/login`)
  }

  const backHome = () => {
    // 使用 window.location 强制刷新页面并跳转首页
    const base = window.location.origin + (window.location.pathname || '/')
    window.location.href = `${base}#${homePath.value}`
    window.location.reload()
  }
</script>
