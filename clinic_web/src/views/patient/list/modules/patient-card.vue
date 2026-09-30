<!-- 患者卡片组件 -->
<script setup lang="ts">
import { computed } from 'vue'

defineOptions({ name: 'PatientCard' })

interface Props {
  patient: Record<string, any>
}

const props = defineProps<Props>()

const emit = defineEmits<{
  (e: 'view', patient: Record<string, any>): void
  (e: 'visit', patient: Record<string, any>): void
}>()

const initial = computed(() => {
  const name = props.patient.name || ''
  return name.charAt(0).toUpperCase() || '?'
})

const genderText = computed(() => {
  if (props.patient.gender === '男' || props.patient.gender === '女') return props.patient.gender
  const val = Number(props.patient.gender)
  if (val === 1) return '男'
  if (val === 2) return '女'
  return '未知'
})

const allergyHistory = computed(() => {
  return props.patient.allergy_history || props.patient.allergyHistory || '无'
})

const latestVisitTime = computed(() => {
  return (
    props.patient.last_visit_time ||
    props.patient.latest_visit_time ||
    props.patient.latest_time ||
    props.patient.visit_time ||
    props.patient.updated_at ||
    props.patient.created_at ||
    '-'
  )
})
</script>

<template>
  <ElCard class="patient-card" shadow="never" @click="emit('view', patient)">
    <div class="card-layout">
      <div class="avatar">{{ initial }}</div>

      <div class="main-info">
        <div class="identity-row">
          <div class="field name-field">
            <span class="label">姓 名</span>
            <span class="value strong">{{ patient.name || '-' }}</span>
          </div>
          <ElButton class="visit-btn" type="primary" @click.stop="emit('visit', patient)">
            看诊
          </ElButton>
        </div>

        <div class="meta-row">
          <div class="field">
            <span class="label">性 别</span>
            <span class="value">{{ genderText }}</span>
          </div>
          <div class="field">
            <span class="label">年 龄</span>
            <span class="value">{{ patient.age || '-' }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="detail-line">
      <span class="label">电 话 号</span>
      <span class="value">{{ patient.phone || '-' }}</span>
    </div>

    <div class="detail-line allergy-line">
      <span class="label">过 敏 史：</span>
      <span class="value clamp">{{ allergyHistory }}</span>
    </div>

    <div class="recent-line">
      <span>最近就诊时间</span>
      <span class="recent-time">{{ latestVisitTime }}</span>
    </div>
  </ElCard>
</template>

<style scoped lang="scss">
@reference '@styles/core/tailwind.css';

.patient-card {
  position: relative;
  min-height: 210px;
  cursor: pointer;
  border-color: var(--el-card-border-color, var(--el-border-color-light));
  border-radius: calc(var(--custom-radius) + 10px) !important;
  background: var(--el-fill-color-light);
  transition:
    border-color 0.2s ease,
    box-shadow 0.2s ease,
    transform 0.2s ease;

  :deep(.el-card__body) {
    height: 100%;
    padding: 22px 24px 18px;
  }

  &:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border-color: var(--el-color-primary-light-5);
    transform: translateY(-2px);
  }
}

.card-layout {
  display: flex;
  align-items: flex-start;
  gap: 22px;
  margin-bottom: 18px;
}

.avatar {
  flex: 0 0 58px;
  width: 58px;
  height: 58px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--el-text-color-primary);
  background: var(--el-card-bg-color, #fff);
  font-size: 22px;
  font-weight: 600;
}

.main-info {
  flex: 1;
  min-width: 0;
}

.identity-row,
.meta-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.identity-row {
  margin-bottom: 14px;
}

.meta-row {
  padding-right: 32px;
}

.field,
.detail-line {
  display: flex;
  align-items: baseline;
  min-width: 0;
  gap: 12px;
}

.name-field {
  flex: 1;
}

.label {
  flex: 0 0 auto;
  color: var(--el-text-color-primary);
  font-size: 16px;
  font-weight: 700;
  white-space: nowrap;
}

.value {
  min-width: 0;
  color: var(--el-text-color-regular);
  font-size: 15px;
  line-height: 1.4;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.strong {
  color: var(--el-text-color-primary);
  font-weight: 700;
}

.visit-btn {
  min-width: 78px;
  height: 34px;
  padding: 0 18px;
  border-radius: calc(var(--custom-radius) + 8px);
  font-size: 15px;
  font-weight: 700;
}

.detail-line {
  margin-bottom: 12px;
}

.allergy-line {
  align-items: flex-start;
  margin-bottom: 18px;
}

.clamp {
  white-space: normal;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.recent-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 12px;
  border-top: 4px solid var(--el-border-color);
  color: var(--el-text-color-primary);
  font-size: 16px;
  font-weight: 700;
}

.recent-time {
  min-width: 0;
  color: var(--el-text-color-secondary);
  font-size: 13px;
  font-weight: 500;
  overflow: hidden;
  text-align: right;
  text-overflow: ellipsis;
  white-space: nowrap;
}

@media (max-width: 640px) {
  .patient-card {
    min-height: 0;

    :deep(.el-card__body) {
      padding: 18px;
    }
  }

  .card-layout {
    gap: 14px;
  }

  .avatar {
    flex-basis: 48px;
    width: 48px;
    height: 48px;
    font-size: 18px;
  }

  .identity-row,
  .meta-row,
  .recent-line {
    align-items: flex-start;
  }

  .meta-row {
    padding-right: 0;
  }

  .label,
  .recent-line {
    font-size: 14px;
  }

  .value {
    font-size: 14px;
  }

  .visit-btn {
    min-width: 64px;
    height: 32px;
    padding: 0 12px;
  }
}
</style>
