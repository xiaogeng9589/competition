<!-- 收费历史侧边栏 -->
<template>
  <ElDrawer
    v-model="visible"
    title="收费历史"
    direction="rtl"
    size="480px"
    :close-on-click-modal="true"
    :modal="true"
    :append-to-body="true"
    :z-index="2000"
  >
    <template #header>
      <div class="drawer-header">
        <span class="title">{{ patientName }} - 收费历史</span>
      </div>
    </template>
    <ElScrollbar
      class="history-content app-scrollbar"
      v-loading="loading"
      view-style="display: block"
    >
      <ElEmpty v-if="!loading && groupedHistory.length === 0" description="暂无收费记录" />
      <div v-else class="history-list">
        <!-- 按日期分组 -->
        <div v-for="group in groupedHistory" :key="group.date" class="date-group">
          <div class="date-header" @click="toggleGroup(group.date)">
            <div class="left">
              <ElIcon class="expand-icon" :class="{ expanded: expandedGroups.has(group.date) }">
                <ArrowRight />
              </ElIcon>
              <span class="date-text">{{ group.date }}</span>
            </div>
            <span class="date-total">合计：¥{{ group.total.toFixed(2) }}</span>
          </div>
          <div v-show="expandedGroups.has(group.date)" class="date-items">
            <div v-for="item in group.items" :key="item.id" class="history-card">
              <div class="card-header">
                <div class="left">
                  <ElTag :type="getTypeTag(item.type)" size="small">{{ item.type }}</ElTag>
                  <span class="time">{{ formatTime(item.created_at) }}</span>
                </div>
                <ElTag :type="getStatusType(item.status)" size="small">{{
                  item.status_text
                }}</ElTag>
              </div>
              <div class="card-body">
                <div v-if="item.detail_items?.length" class="detail-items">
                  <div v-for="(detail, idx) in item.detail_items" :key="idx" class="detail-row">
                    <span class="name">{{ detail.name }}</span>
                    <span class="spec">{{ detail.detail || '-' }}</span>
                    <span class="qty">x{{ detail.quantity }}</span>
                    <span class="price">¥{{ detail.amount }}</span>
                  </div>
                </div>
                <div class="amount-row">
                  <span>小计</span>
                  <span class="amount">¥{{ item.actual_amount }}</span
                  ><ElButton v-if="item.status === 2" link type="danger" @click="refund(item)"
                    >退费</ElButton
                  >
                </div>
              </div>
              <div v-if="item.settlement" class="card-footer">
                <span class="pay-info">
                  {{ item.settlement.pay_type }} · {{ item.settlement.operator }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </ElScrollbar>
  </ElDrawer>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { ElMessageBox } from 'element-plus'
  import { ArrowRight } from '@element-plus/icons-vue'
  import { fetchGetPatientFeeHistory, fetchRefundFee } from '@/api/finance'

  const refund = async (item: any) => {
    try {
      await ElMessageBox.confirm(
        `确认退费 ¥${item.actual_amount}？退药按诊所收费设置执行。`,
        '退费确认'
      )
      await fetchRefundFee(item.id)
      await loadHistory()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error(error)
    }
  }
  const props = defineProps<{
    modelValue: boolean
    patientId: number | null
    patientName: string
  }>()

  const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void
    (e: 'refresh'): void
  }>()

  const visible = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val)
  })

  const loading = ref(false)
  const historyList = ref<any[]>([])
  const expandedGroups = ref<Set<string>>(new Set())

  const toggleGroup = (date: string) => {
    if (expandedGroups.value.has(date)) {
      expandedGroups.value.delete(date)
    } else {
      expandedGroups.value.add(date)
    }
  }
  // 按日期分组
  const groupedHistory = computed(() => {
    const groups: Record<string, { date: string; total: number; items: any[] }> = {}

    for (const item of historyList.value) {
      const dateStr = getDateStr(item.created_at)
      if (!groups[dateStr]) {
        groups[dateStr] = { date: dateStr, total: 0, items: [] }
      }
      groups[dateStr].items.push(item)
      groups[dateStr].total += parseFloat(item.actual_amount) || 0
    }

    // 按日期倒序排列
    return Object.values(groups).sort((a, b) => b.date.localeCompare(a.date))
  })

  // 获取日期字符串 (YYYY-MM-DD)
  const getDateStr = (date: any): string => {
    if (!date) return '未知日期'
    try {
      const d = new Date(date)
      const year = d.getFullYear()
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const day = String(d.getDate()).padStart(2, '0')
      return `${year}-${month}-${day}`
    } catch {
      return '未知日期'
    }
  }

  // 获取时间字符串 (HH:mm)
  const formatTime = (date: any): string => {
    if (!date) return ''
    try {
      const d = new Date(date)
      const hour = String(d.getHours()).padStart(2, '0')
      const minute = String(d.getMinutes()).padStart(2, '0')
      return `${hour}:${minute}`
    } catch {
      return ''
    }
  }

  watch(
    () => props.modelValue,
    (val) => {
      if (val && props.patientId) {
        setTimeout(() => loadHistory(), 100)
      }
    }
  )

  const loadHistory = async () => {
    if (!props.patientId) return
    loading.value = true
    historyList.value = []
    expandedGroups.value.clear()
    try {
      const res: any = await fetchGetPatientFeeHistory(props.patientId)
      if (res?.list) {
        historyList.value = res.list
        // 默认展开第一个日期分组
        if (groupedHistory.value.length > 0) {
          expandedGroups.value.add(groupedHistory.value[0].date)
        }
      }
    } catch (e: any) {
      console.error('获取收费历史失败:', e)
    }
    loading.value = false
  }

  type TagType = 'success' | 'primary' | 'warning' | 'danger' | 'info'

  const getStatusType = (status: number): TagType => {
    const map: Record<number, TagType> = { 1: 'warning', 2: 'success', 3: 'danger', 4: 'info' }
    return map[status] || 'info'
  }

  const getTypeTag = (type: string): TagType => {
    const map: Record<string, TagType> = {
      挂号费: 'info',
      药品费: 'primary',
      检查费: 'warning',
      诊疗费: 'success'
    }
    return map[type] || 'info'
  }
</script>

<style scoped lang="scss">
  .drawer-header .title {
    font-size: 16px;
    font-weight: 600;
  }

  .history-content {
    height: 100%;
    overflow: hidden;

    .history-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .date-group {
      .date-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 12px;
        background: var(--el-color-primary-light-9);
        border-radius: calc(var(--custom-radius) / 2 + 2px);
        margin-bottom: 8px;
        cursor: pointer;
        transition: background 0.2s;

        &:hover {
          background: var(--el-color-primary-light-8);
        }

        .left {
          display: flex;
          align-items: center;
          gap: 6px;

          .expand-icon {
            transition: transform 0.2s;
            font-size: 12px;
            color: var(--el-color-primary);

            &.expanded {
              transform: rotate(90deg);
            }
          }
        }

        .date-text {
          font-size: 14px;
          font-weight: 600;
          color: var(--el-color-primary);
        }

        .date-total {
          font-size: 13px;
          color: var(--el-color-danger);
          font-weight: 500;
        }
      }

      .date-items {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-left: 8px;
      }
    }

    .history-card {
      border: 1px solid var(--el-border-color-lighter);
      border-radius: calc(var(--custom-radius) / 2 + 2px);
      overflow: hidden;

      .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 10px;
        background: var(--el-fill-color-lighter);
        border-bottom: 1px solid var(--el-border-color-lighter);

        .left {
          display: flex;
          align-items: center;
          gap: 8px;

          .time {
            font-size: 12px;
            color: var(--el-text-color-secondary);
          }
        }
      }

      .card-body {
        padding: 10px;

        .detail-items {
          margin-bottom: 8px;

          .detail-row {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 3px 0;
            font-size: 12px;
            border-bottom: 1px dashed var(--el-border-color-lighter);

            &:last-child {
              border-bottom: none;
            }

            .name {
              flex: 1;
              color: var(--el-text-color-primary);
            }

            .spec {
              width: 70px;
              color: var(--el-text-color-secondary);
              overflow: hidden;
              text-overflow: ellipsis;
              white-space: nowrap;
            }

            .qty {
              width: 35px;
              text-align: center;
              color: var(--el-text-color-secondary);
            }

            .price {
              width: 55px;
              text-align: right;
              color: var(--el-color-danger);
            }
          }
        }

        .amount-row {
          display: flex;
          justify-content: space-between;
          padding-top: 6px;
          border-top: 1px solid var(--el-border-color-lighter);
          font-size: 13px;

          .amount {
            font-weight: 600;
            color: var(--el-color-danger);
          }
        }
      }

      .card-footer {
        padding: 6px 10px;
        background: var(--el-fill-color-light);
        font-size: 12px;
        color: var(--el-text-color-secondary);
      }
    }
  }
</style>
