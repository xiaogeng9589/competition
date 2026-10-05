<!-- 用户菜单 -->
<template>
  <ElPopover
    ref="userMenuPopover"
    placement="bottom-end"
    :width="240"
    :hide-after="0"
    :offset="10"
    trigger="hover"
    :show-arrow="false"
    popper-class="user-menu-popover"
    popper-style="padding: 5px 16px;"
  >
    <template #reference>
      <ElAvatar
        class="size-8.5 mr-5 c-p rounded-full max-sm:w-6.5 max-sm:h-6.5 max-sm:mr-[16px]"
        :src="userInfo.avatar || ''"
        >{{ (userInfo.real_name || userInfo.username || '我').slice(0, 1) }}</ElAvatar
      >
    </template>
    <template #default>
      <div class="pt-3">
        <!-- 用户信息区域 -->
        <div class="user-info-section">
          <ElAvatar class="user-avatar" :src="userInfo.avatar || ''">{{
            (userInfo.real_name || userInfo.username || '我').slice(0, 1)
          }}</ElAvatar>
          <div class="user-details">
            <span class="user-realname">{{ userInfo.real_name || userInfo.username }}</span>
            <span class="user-role">{{ roleLabel }}</span>
          </div>
        </div>
        <div class="user-meta">
          <div class="meta-item">
            <ArtSvgIcon icon="ri:account-circle-line" class="meta-icon" />
            <span class="meta-label">账号</span>
            <span class="meta-value">{{ userInfo.username }}</span>
          </div>
          <div class="meta-item">
            <ArtSvgIcon icon="ri:hospital-line" class="meta-icon" />
            <span class="meta-label">科室</span>
            <span class="meta-value">{{ userInfo.department?.name || '未分配' }}</span>
          </div>
        </div>
        <ul class="py-3 mt-2 border-t border-g-300/80">
          <li class="btn-item" @click="goPage(personalCenterPath)">
            <ArtSvgIcon icon="ri:user-3-line" />
            <span>{{ $t('topBar.user.userCenter') }}</span>
          </li>
          <li class="btn-item" @click="goPage(settingsCenterPath)">
            <ArtSvgIcon icon="ri:settings-3-line" />
            <span>设置中心</span>
          </li>
          <li class="btn-item" @click="lockScreen()">
            <ArtSvgIcon icon="ri:lock-line" />
            <span>{{ $t('topBar.user.lockScreen') }}</span>
          </li>
          <div class="w-full h-px my-2 bg-g-300/80"></div>
          <div class="log-out c-p" @click="loginOut">
            {{ $t('topBar.user.logout') }}
          </div>
        </ul>
      </div>
    </template>
  </ElPopover>
</template>

<script setup lang="ts">
  import { useI18n } from 'vue-i18n'
  import { useRouter } from 'vue-router'
  import { ElMessageBox } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { mittBus } from '@/utils/sys'

  defineOptions({ name: 'ArtUserMenu' })

  const router = useRouter()
  const { t } = useI18n()
  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const personalCenterPath = computed(() =>
    workspaceStore.type === 'clinic'
      ? '/system/clinic-settings?section=profile'
      : '/system/user-center'
  )
  const settingsCenterPath = computed(() =>
    workspaceStore.type === 'clinic' ? '/system/clinic-settings' : '/system/user-center'
  )

  const { getUserInfo: userInfo } = storeToRefs(userStore)
  const userMenuPopover = ref()

  const roleCodeMap: Record<string, string> = {
    SUPER: '超级管理员',
    OWNER: '诊所老板/经营者',
    ADMIN: '诊所管理员',
    DOCTOR: '医生',
    DOCTOR_TCM: '中医医生',
    NURSE: '护士/治疗师',
    RECEPTIONIST: '前台/导诊',
    FINANCE: '收银/财务',
    PHARMACIST: '药剂师/药房管理员',
    STOCK_MANAGER: '库管/采购',
    EXAM_TECH: '检验/检查人员',
    OPERATOR: '运营/客服',
    CHAIN_ADMIN: '连锁总部管理员',
    COMPLIANCE: '审计/合规员',
    DOCTOR_DRUG: '医生'
  }

  const roleLabel = computed(() => {
    if (workspaceStore.role?.name) return workspaceStore.role.name
    const code = userInfo.value.role?.code
    if (!code) return '--'
    return roleCodeMap[code] || userInfo.value.role?.name || '--'
  })

  /**
   * 页面跳转
   * @param {string} path - 目标路径
   */
  const goPage = (path: string): void => {
    router.push(path)
  }

  /**
   * 打开锁屏功能
   */
  const lockScreen = (): void => {
    mittBus.emit('openLockScreen')
  }

  /**
   * 用户登出确认
   */
  const loginOut = (): void => {
    closeUserMenu()
    setTimeout(() => {
      ElMessageBox.confirm(t('common.logOutTips'), t('common.tips'), {
        confirmButtonText: t('common.confirm'),
        cancelButtonText: t('common.cancel'),
        customClass: 'login-out-dialog'
      }).then(() => {
        userStore.logOut()
      })
    }, 200)
  }

  /**
   * 关闭用户菜单弹出层
   */
  const closeUserMenu = (): void => {
    setTimeout(() => {
      userMenuPopover.value.hide()
    }, 100)
  }
</script>

<style scoped>
  @reference '@styles/core/tailwind.css';

  @layer components {
    .user-info-section {
      @apply flex items-center pb-3 px-0;

      .user-avatar {
        @apply w-11 h-11 mr-3 overflow-hidden rounded-full;
      }

      .user-details {
        @apply flex flex-col;

        .user-realname {
          @apply text-sm font-semibold text-g-800 truncate;
        }

        .user-role {
          @apply text-xs text-g-500 mt-0.5;
        }
      }
    }

    .user-meta {
      @apply py-2.5 px-3 rounded-lg mb-1;
      background-color: var(--art-gray-100);

      .meta-item {
        @apply flex items-center py-1.5 text-xs;

        .meta-icon {
          @apply mr-1.5 text-sm text-g-400;
        }

        .meta-label {
          @apply text-g-500 mr-2 shrink-0;
        }

        .meta-value {
          @apply text-g-700 truncate;
        }
      }
    }

    .btn-item {
      @apply flex items-center p-2 mb-2 select-none rounded-md cursor-pointer last:mb-0;

      span {
        @apply text-sm;
      }

      .art-svg-icon {
        @apply mr-2 text-base;
      }

      &:hover {
        background-color: var(--art-gray-200);
      }
    }
  }

  .log-out {
    @apply py-1.5
    mt-3
    text-xs
    text-center
    border
    border-g-400
    rounded-md
    transition-all
    duration-200
    hover:shadow-xl;
  }
</style>
