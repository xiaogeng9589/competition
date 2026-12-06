<template>
  <div class="activity-card art-card">
    <div class="panel-header">
      <div class="panel-title">
        <h4>诊所实时动态</h4>
        <p>聚合挂号、收费结算与药房发药流水</p>
      </div>
    </div>

    <ElScrollbar v-if="activities.length" class="activity-scroll app-scrollbar">
      <ul class="activity-list">
        <li v-for="item in activities" :key="item.id" class="activity-item">
          <span class="activity-dot" :class="`type-${item.type}`" aria-hidden="true" />
          <div class="activity-content">
            <p class="activity-text">
              <strong>{{ item.actor }}</strong>
              <span>{{ item.action }}</span>
              <em v-if="item.target" :class="`type-${item.type}`">{{ item.target }}</em>
            </p>
            <span class="activity-time">{{ item.time }}</span>
          </div>
        </li>
      </ul>
    </ElScrollbar>
    <ElEmpty v-else :image-size="64" description="暂无最新业务动态" />
  </div>
</template>

<script setup lang="ts">
  import type { DashboardActivityItem } from '@/api/dashboard'

  defineProps<{
    activities: DashboardActivityItem[]
  }>()
</script>

<style scoped lang="scss">
  .activity-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    height: 368px;
    padding: 18px 20px;
    margin-bottom: 16px;
  }

  .panel-header {
    margin-bottom: 12px;
  }

  .panel-title {
    min-width: 0;

    h4 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .activity-scroll {
    flex: 1;
    min-height: 0;
  }

  .activity-list {
    display: flex;
    flex-direction: column;
    padding: 0 4px 0 0;
    margin: 0;
    list-style: none;
  }

  .activity-item {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 10px 0;
    border-bottom: 1px solid var(--el-border-color-extra-light);

    &:first-child {
      padding-top: 4px;
    }

    &:last-child {
      padding-bottom: 0;
      border-bottom: 0;
    }
  }

  .activity-dot {
    flex-shrink: 0;
    width: 7px;
    height: 7px;
    margin-top: 6px;
    background: var(--el-color-primary);
    border-radius: 50%;

    &.type-settlement {
      background: #10b981;
    }

    &.type-pharmacy {
      background: #f59e0b;
    }

    &.type-appointment {
      background: #8b5cf6;
    }

    &.type-register {
      background: #3b82f6;
    }
  }

  .activity-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
  }

  .activity-text {
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-regular);
    overflow-wrap: anywhere;

    strong {
      margin-right: 4px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    em {
      margin-left: 4px;
      font-style: normal;
      font-weight: 600;
      color: var(--el-color-primary);

      &.type-settlement {
        color: #059669;
      }

      &.type-pharmacy {
        color: #d97706;
      }

      &.type-appointment {
        color: #7c3aed;
      }
    }
  }

  .activity-time {
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }
</style>
