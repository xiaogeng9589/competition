<template>
  <div class="todo-card art-card">
    <div class="panel-header">
      <div class="panel-title">
        <h4>待处理事项与预警</h4>
        <p>
          当前需关注 <strong>{{ pendingCount }}</strong> 项业务提醒
        </p>
      </div>
    </div>

    <ElScrollbar class="todo-scroll app-scrollbar">
      <div class="todo-list">
        <button
          v-for="item in todos"
          :key="item.key"
          type="button"
          class="todo-item"
          @click="router.push(item.route)"
        >
          <div class="todo-main">
            <strong>{{ item.title }}</strong>
            <p>{{ item.desc }}</p>
          </div>
          <span
            class="todo-count"
            :class="[
              item.count === 0 ? 'is-empty' : `level-${item.level}`
            ]"
          >
            {{ item.count }}
          </span>
        </button>
      </div>
    </ElScrollbar>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import { useRouter } from 'vue-router'
  import type { DashboardTodoItem } from '@/api/dashboard'

  const props = defineProps<{
    todos: DashboardTodoItem[]
  }>()

  const router = useRouter()

  const pendingCount = computed(() => props.todos.filter((item) => item.count > 0).length)
</script>

<style scoped lang="scss">
  .todo-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    height: 368px;
    padding: 18px 20px;
    margin-bottom: 16px;
  }

  .panel-header {
    margin-bottom: 10px;
  }

  .panel-title {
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

      strong {
        font-weight: 700;
        color: #f59e0b;
      }
    }
  }

  .todo-scroll {
    flex: 1;
    min-height: 0;
  }

  .todo-list {
    display: flex;
    flex-direction: column;
    padding-right: 2px;
  }

  .todo-item {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 11px 8px;
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-bottom: 1px solid var(--el-border-color-extra-light);
    border-radius: calc(var(--custom-radius) / 2);
    transition: background-color 0.16s ease;

    &:last-child {
      border-bottom: 0;
    }

    &:hover {
      background: var(--el-fill-color-light);
    }
  }

  .todo-main {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
    min-width: 0;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 0;
      overflow: hidden;
      font-size: 11px;
      color: var(--el-text-color-secondary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .todo-count {
    flex-shrink: 0;
    min-width: 30px;
    padding: 2px 9px;
    font-size: 13px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    text-align: center;
    border-radius: 999px;

    &.is-empty {
      padding: 0 4px;
      font-weight: 500;
      color: var(--el-text-color-placeholder);
      background: transparent;
    }

    &.level-danger {
      color: #dc2626;
      background: rgb(239 68 68 / 12%);
    }

    &.level-warning {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.level-primary {
      color: #2563eb;
      background: rgb(59 130 246 / 12%);
    }

    &.level-success {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }
  }
</style>
