<!-- 登录页面 -->
<template>
  <div class="flex w-full h-screen">
    <LoginLeftView />

    <div class="relative flex-1">
      <AuthTopBar />

      <div class="auth-right-wrap">
        <div class="form">
          <h3 class="title">{{ $t('login.title') }}</h3>
          <p class="sub-title">{{ $t('login.subTitle') }}</p>
          <ElForm
            ref="formRef"
            :model="formData"
            :rules="rules"
            :key="formKey"
            @keyup.enter="handleSubmit"
            style="margin-top: 25px"
          >
            <div v-if="showDevQuickLogin" class="dev-quick-login">
              <div class="dev-quick-login__header">
                <span>{{ $t('login.quickLogin.label') }}</span>
                <ElTag size="small" type="warning" effect="plain">DEMO</ElTag>
              </div>
              <ElSelect
                v-model="selectedDevAccount"
                class="w-full"
                :placeholder="$t('login.quickLogin.placeholder')"
                @change="handleDevAccountChange"
              >
                <ElOption
                  v-for="account in devAccounts"
                  :key="account.username"
                  :label="account.label"
                  :value="account.username"
                >
                  <div class="dev-account-option">
                    <span>{{ account.label }}</span>
                    <span>{{ account.username }}</span>
                  </div>
                </ElOption>
              </ElSelect>
              <p>{{ $t('login.quickLogin.hint') }}</p>
            </div>

            <ElFormItem prop="username">
              <ElInput
                class="custom-height"
                :placeholder="$t('login.placeholder.username')"
                v-model.trim="formData.username"
              />
            </ElFormItem>
            <ElFormItem prop="password">
              <ElInput
                class="custom-height"
                :placeholder="$t('login.placeholder.password')"
                v-model.trim="formData.password"
                type="password"
                autocomplete="off"
                show-password
              />
            </ElFormItem>

            <!-- 推拽验证 -->
            <div class="relative pb-5 mt-6">
              <div
                class="relative z-[2] overflow-hidden select-none rounded-lg border border-transparent tad-300"
                :class="{ '!border-[#FF4E4F]': !isPassing && isClickPass }"
              >
                <ArtDragVerify
                  ref="dragVerify"
                  v-model:value="isPassing"
                  :text="$t('login.sliderText')"
                  textColor="var(--art-gray-700)"
                  :successText="$t('login.sliderSuccessText')"
                  progressBarBg="var(--main-color)"
                  :background="isDark ? '#26272F' : '#F1F1F4'"
                  handlerBg="var(--default-box-color)"
                />
              </div>
              <p
                class="absolute top-0 z-[1] px-px mt-2 text-xs text-[#f56c6c] tad-300"
                :class="{ 'translate-y-10': !isPassing && isClickPass }"
              >
                {{ $t('login.placeholder.slider') }}
              </p>
            </div>

            <div class="flex-cb mt-2 text-sm">
              <ElCheckbox v-model="formData.rememberPassword">{{
                $t('login.rememberPwd')
              }}</ElCheckbox>
              <RouterLink class="text-theme" :to="{ name: 'ForgetPassword' }">{{
                $t('login.forgetPwd')
              }}</RouterLink>
            </div>

            <div style="margin-top: 30px">
              <ElButton
                class="w-full custom-height"
                type="primary"
                @click="handleSubmit"
                :loading="loading"
                v-ripple
              >
                {{ $t('login.btnText') }}
              </ElButton>
            </div>
          </ElForm>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import AppConfig from '@/config'
  import { useUserStore } from '@/store/modules/user'
  import { useI18n } from 'vue-i18n'
  import { HttpError } from '@/utils/http/error'
  import { fetchLogin } from '@/api/user'
  import { ElNotification, type FormInstance, type FormRules } from 'element-plus'
  import { useSettingStore } from '@/store/modules/setting'
  import { useMenuStore } from '@/store/modules/menu'
  import { RoutePermissionValidator } from '@/router/core'

  defineOptions({ name: 'Login' })

  const settingStore = useSettingStore()
  const { isDark } = storeToRefs(settingStore)
  const { t, locale } = useI18n()
  const formKey = ref(0)

  // 监听语言切换，重置表单
  watch(locale, () => {
    formKey.value++
  })

  const dragVerify = ref<{ reset: () => void } | null>(null)

  const userStore = useUserStore()
  const router = useRouter()
  const route = useRoute()
  const isPassing = ref(false)
  const isClickPass = ref(false)

  const systemName = AppConfig.systemInfo.name
  const formRef = ref<FormInstance>()

  interface DevAccount {
    username: string
    password: string
    label: string
  }

  const showDevQuickLogin =
    import.meta.env.DEV || import.meta.env.VITE_SHOW_DEMO_ACCOUNTS === 'true'
  const selectedDevAccount = ref('')
  const devAccounts = computed<DevAccount[]>(() => {
    if (!showDevQuickLogin) return []

    return [
      { username: 'super', password: '123456', label: '平台管理员' },
      { username: 'admin', password: '123456', label: '门店管理员' },
      { username: 'doctor', password: '123456', label: '医生' },
      { username: 'nurse', password: '123456', label: '护士' },
      { username: 'reception', password: '123456', label: '前台收费' },
      { username: 'pharmacist', password: '123456', label: '药师库管' }
    ]
  })

  const formData = reactive({
    username: '',
    password: '',
    rememberPassword: true
  })

  const rules = computed<FormRules>(() => ({
    username: [{ required: true, message: t('login.placeholder.username'), trigger: 'blur' }],
    password: [{ required: true, message: t('login.placeholder.password'), trigger: 'blur' }]
  }))

  const loading = ref(false)

  const handleDevAccountChange = (username: string) => {
    const account = devAccounts.value.find((item) => item.username === username)
    if (!account) return

    formData.username = account.username
    formData.password = account.password
    nextTick(() => formRef.value?.clearValidate(['username', 'password']))
  }

  // 登录
  const handleSubmit = async () => {
    if (!formRef.value || loading.value) return

    try {
      // 表单验证
      const valid = await formRef.value.validate()
      if (!valid) return

      // 拖拽验证
      if (!isPassing.value) {
        isClickPass.value = true
        return
      }

      loading.value = true

      // 登录请求
      const { username, password } = formData

      const { token, refreshToken } = await fetchLogin({
        username: username,
        password
      })

      // 验证token
      if (!token) {
        throw new Error('Login failed - no token received')
      }

      // 存储 token 和登录状态
      userStore.setToken(token, refreshToken)
      userStore.setLoginStatus(true)

      // 登录成功处理
      showLoginSuccessNotice()

      // 从根路径进入路由守卫，由当前账号的工作空间决定首页。
      // 只保留有效的站内回跳地址，避免过期的登录页 redirect 循环。
      const redirect = route.query.redirect
      const target =
        typeof redirect === 'string' &&
        redirect.startsWith('/') &&
        !redirect.startsWith('//') &&
        !/^\/(?:user\/login|login|exception\/)/.test(redirect)
          ? redirect
          : '/'
      // 先注册当前角色的动态菜单，再判断回跳地址的权限。
      await router.replace('/')
      const targetPath = target.split(/[?#]/)[0]
      if (
        target !== '/' &&
        RoutePermissionValidator.hasPermission(targetPath, useMenuStore().menuList)
      ) {
        await router.replace(target)
      }
    } catch (error) {
      // 处理 HttpError
      if (error instanceof HttpError) {
        // console.log(error.code)
      } else {
        // 处理非 HttpError
        // ElMessage.error('登录失败，请稍后重试')
        console.error('[Login] Unexpected error:', error)
      }
    } finally {
      loading.value = false
      resetDragVerify()
    }
  }

  // 重置拖拽验证
  const resetDragVerify = () => {
    dragVerify.value?.reset()
  }

  // 登录成功提示
  const showLoginSuccessNotice = () => {
    setTimeout(() => {
      ElNotification({
        title: t('login.success.title'),
        type: 'success',
        duration: 2500,
        zIndex: 10000,
        message: `${t('login.success.message')}, ${systemName}!`
      })
    }, 1000)
  }
</script>

<style scoped>
  @import './style.css';
</style>

<style lang="scss" scoped>
  .dev-quick-login {
    padding: 12px;
    margin-bottom: 18px;
    background: color-mix(in srgb, var(--el-color-warning) 7%, var(--default-box-color));
    border: 1px dashed color-mix(in srgb, var(--el-color-warning) 45%, transparent);
    border-radius: 10px;

    &__header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 10px;
      font-size: 13px;
      font-weight: 500;
      color: var(--art-gray-800);
    }

    p {
      margin-top: 8px;
      font-size: 12px;
      line-height: 18px;
      color: var(--art-gray-500);
    }
  }

  .dev-account-option {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;

    span:last-child {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  :deep(.el-select__wrapper) {
    height: 40px !important;
  }
</style>
