<!-- 用户卡片组件 -->
<script setup lang="ts">
import { computed } from 'vue'

defineOptions({ name: 'UserCard' })

interface Props {
  user: Api.SystemManage.UserListItem
}

const props = defineProps<Props>()

const emit = defineEmits<{
  (e: 'edit', user: Api.SystemManage.UserListItem): void
  (e: 'delete', user: Api.SystemManage.UserListItem): void
}>()

/** 用户状态配置 */
const USER_STATUS_CONFIG: Record<string, { type: string; text: string; color: string }> = {
  '1': { type: 'success', text: '在线', color: '#22c55e' },
  '2': { type: 'info', text: '离线', color: '#9ca3af' },
  '3': { type: 'warning', text: '异常', color: '#f59e0b' },
  '4': { type: 'danger', text: '注销', color: '#ef4444' }
}

/** 获取状态配置 */
const statusConfig = computed(() => {
  return USER_STATUS_CONFIG[props.user.status] || { type: 'info', text: '未知', color: '#9ca3af' }
})

/** 角色名称 */
const roleName = computed(() => {
  const role = props.user.role
  if (!role) return '未分配'
  return typeof role === 'object' ? role.name : String(role)
})

/** 所属诊所 */
const clinicName = computed(() => {
  const clinic = props.user.clinic
  if (!clinic) return '无'
  return typeof clinic === 'object' ? clinic.name : String(clinic)
})

/** 性别文本 */
const genderText = computed(() => {
  const val = Number(props.user.gender) || 0
  if (val === 1) return '男'
  if (val === 2) return '女'
  return '未知'
})
</script>

<template>
  <div class="user-card">
    <!-- 状态指示点 -->
    <div class="status-dot" :style="{ backgroundColor: statusConfig.color }"></div>

    <!-- 头像区域 -->
    <div class="card-avatar-section">
      <div class="avatar-wrapper">
        <ElImage
          v-if="user.avatar"
          :src="user.avatar"
          :preview-src-list="[user.avatar]"
          :preview-teleported="true"
          fit="cover"
          class="avatar-img"
          @click.stop
        />
        <div v-else class="avatar-placeholder">
          {{ (user.username || '?').charAt(0).toUpperCase() }}
        </div>
      </div>
    </div>

    <!-- 用户信息 -->
    <div class="card-info">
      <h4 class="user-name">{{ user.username }}</h4>
      <p class="real-name">{{ user.real_name || '-' }}</p>
    </div>

    <!-- 详细信息 -->
    <div class="card-details">
      <div class="detail-item">
        <ArtSvgIcon icon="ri:phone-line" class="detail-icon" />
        <span>{{ user.phone || '-' }}</span>
      </div>
      <div class="detail-item">
        <ArtSvgIcon icon="ri:user-settings-line" class="detail-icon" />
        <span>{{ genderText }}</span>
      </div>
    </div>

    <!-- 角色标签 -->
    <div class="card-role">
      <ElTag type="primary" effect="plain" size="small" round>{{ roleName }}</ElTag>
    </div>

    <!-- 底部操作区 -->
    <div class="card-footer">
      <div class="footer-info">
        <ArtSvgIcon icon="ri:hospital-line" class="footer-icon" />
        <span class="clinic-text">{{ clinicName }}</span>
      </div>
      <div class="footer-actions">
        <ElButton size="small" text type="primary" @click.stop="emit('edit', user)">
          <ArtSvgIcon icon="ri:edit-line" />
        </ElButton>
        <ElButton size="small" text type="danger" @click.stop="emit('delete', user)">
          <ArtSvgIcon icon="ri:delete-bin-line" />
        </ElButton>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
@reference '@styles/core/tailwind.css';

.user-card {
  position: relative;
  border-radius: 12px;
  border: 1px solid #f0f0f0;
  background: #fff;
  padding: 20px 16px 14px;
  cursor: pointer;
  transition: all 0.25s ease;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;

  &:hover {
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    border-color: #d6e8fa;
    transform: translateY(-3px);
  }
}

.status-dot {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  box-shadow: 0 0 0 2px #fff, 0 0 0 3px rgba(0, 0, 0, 0.05);
}

.card-avatar-section {
  margin-bottom: 12px;
}

.avatar-wrapper {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid #e8f4fd;
  box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
}

.avatar-img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
}

.avatar-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: #fff;
  font-size: 24px;
  font-weight: 600;
}

.card-info {
  margin-bottom: 8px;
}

.user-name {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 2px;
}

.real-name {
  font-size: 12px;
  color: #9ca3af;
  margin: 0;
}

.card-details {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
  font-size: 12px;
  color: #6b7280;
}

.detail-item {
  display: flex;
  align-items: center;
  gap: 3px;
}

.detail-icon {
  font-size: 13px;
  color: #9ca3af;
}

.card-role {
  margin-bottom: 12px;
}

.card-footer {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 10px;
  border-top: 1px solid #f5f5f5;
}

.footer-info {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  color: #9ca3af;
  max-width: 60%;
  overflow: hidden;
}

.footer-icon {
  font-size: 13px;
  flex-shrink: 0;
}

.clinic-text {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.footer-actions {
  display: flex;
  align-items: center;
  gap: 0;
}
</style>
