<!-- 费用管理 - 右侧费用明细面板 -->
<template>
  <div class="fee-detail-panel">
    <template v-if="patientId">
      <div class="panel-header">
        <div class="patient-info">
          <span class="label">合计：</span>
          <span class="total">¥ {{ detail.total_amount || '0.00' }}</span>
          <span v-if="detail.unpaid_amount > 0" class="unpaid"
            >（待付 ¥{{ detail.unpaid_amount }}）</span
          >
        </div>
        <div class="header-actions">
          <ElButton type="primary" size="small" @click="handleSettleClick">收费</ElButton>
          <ElButton size="small" @click="emit('showHistory')">收费历史</ElButton>
        </div>
      </div>
      <!-- 费用单据列表 -->
      <ElScrollbar class="fee-groups app-scrollbar" v-loading="loading" view-style="display: block">
        <ElEmpty
          v-if="!loading && detail.fee_groups?.length === 0"
          description="暂无费用明细"
          :image-size="60"
        />
        <div v-for="(group, idx) in detail.fee_groups" :key="idx" class="fee-group">
          <div class="group-header" @click="toggleGroup(Number(idx))">
            <div class="group-left">
              <ElIcon class="expand-icon" :class="{ expanded: expandedGroups.has(Number(idx)) }"
                ><ArrowRight
              /></ElIcon>
              <ElTag :type="getTypeTag(group.type)" size="small">{{ group.type }}</ElTag>
              <span class="group-date">{{ formatTime(group.created_at) }}</span>
              <ElTag :type="getStatusTag(group.status)" size="small" class="ml-2">{{
                group.status_text
              }}</ElTag>
            </div>
            <div class="group-right">
              <ElButton
                v-if="group.status === 2"
                type="danger"
                size="small"
                link
                @click.stop="handleRefund(group)"
                >退费</ElButton
              >
              <ElButton
                v-if="group.status === 1 && detail.fee_policy?.arrears_enabled"
                link
                type="warning"
                @click.stop="handleArrears(group)"
                >欠费</ElButton
              >
              <span class="group-amount">¥{{ group.actual_amount }}</span>
            </div>
          </div>
          <!-- 展开的明细表格 -->
          <div v-show="expandedGroups.has(Number(idx))" class="group-detail">
            <ElTable
              :data="group.detail_items"
              size="small"
              stripe
              :show-header="group.detail_items?.length > 0"
            >
              <ElTableColumn prop="name" label="名称" min-width="160"></ElTableColumn>
              <ElTableColumn prop="detail" label="规格" width="120"></ElTableColumn>
              <ElTableColumn prop="unit_price" label="单价" width="80" align="right">
                <template #default="{ row }"
                  ><ElButton
                    v-if="detail.fee_policy?.cashier_item_price_edit && row.line_id"
                    link
                    type="primary"
                    @click="editLine(group, row)"
                    >{{ row.unit_price }}</ElButton
                  ><span v-else>{{ row.unit_price }}</span></template
                >
              </ElTableColumn>
              <ElTableColumn prop="unit" label="单位" width="60" align="center"></ElTableColumn>
              <ElTableColumn prop="quantity" label="数量" width="70" align="center"></ElTableColumn>
              <ElTableColumn prop="amount" label="金额" width="90" align="right">
                <template #default="{ row }"
                  ><span style="color: var(--el-color-danger); font-weight: 500"
                    >¥{{ row.amount }}</span
                  ></template
                >
              </ElTableColumn>
            </ElTable>
          </div>
        </div>
      </ElScrollbar>
    </template>
    <ElEmpty v-else description="请从左侧选择患者" :image-size="80" class="empty-placeholder" />
  </div>
</template>

<script setup lang="ts">
  import { ref, watch } from 'vue'
  import { ArrowRight } from '@element-plus/icons-vue'
  import { ElMessageBox, ElMessage } from 'element-plus'
  import {
    fetchGetPatientFeeDetail,
    fetchRefundFee,
    fetchMarkFeeArrears,
    fetchUpdateFeeLine
  } from '@/api/finance'

  const props = defineProps<{ patientId: number | null }>()
  const emit = defineEmits<{
    (e: 'settle', data: { unpaidFeeIds: number[]; totalAmount: number }): void
    (e: 'refresh'): void
    (e: 'showHistory'): void
  }>()

  const loading = ref(false)
  const detail = ref<any>({})
  const expandedGroups = ref<Set<number>>(new Set())

  const editLine = async (group: any, row: any) => {
    try {
      const { value } = await ElMessageBox.prompt(`修改“${row.name}”的单价`, '单项议价', {
        inputValue: String(row.unit_price),
        inputPattern: /^\d+(\.\d{1,2})?$/,
        inputErrorMessage: '请输入非负金额，最多两位小数'
      })
      await fetchUpdateFeeLine(group.fee_id, {
        kind: row.kind,
        line_id: row.line_id,
        unit_price: Number(value)
      })
      await loadDetail()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error(error)
    }
  }
  const handleArrears = async (group: any) => {
    try {
      await ElMessageBox.confirm('确认将该收费单记为欠费？之后可以还款。', '欠费收费')
      await fetchMarkFeeArrears(group.fee_id)
      await loadDetail()
      emit('refresh')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') console.error(error)
    }
  }
  const toggleGroup = (idx: number | string) => {
    const i = Number(idx)
    if (expandedGroups.value.has(i)) expandedGroups.value.delete(i)
    else expandedGroups.value.add(i)
  }

  type TagType = 'success' | 'primary' | 'warning' | 'danger' | 'info'
  const getTypeTag = (type: string): TagType => {
    const map: Record<string, TagType> = {
      挂号费: 'info',
      药品费: 'primary',
      检查费: 'warning',
      诊疗费: 'success',
      护理费: '',
      其他: ''
    } as any
    return map[type] || 'info'
  }
  const getStatusTag = (status: number): TagType => {
    if (status === 1) return 'warning'
    if (status === 2) return 'success'
    if (status === 4) return 'info'
    return 'danger'
  }

  const handleRefund = async (group: any) => {
    try {
      await ElMessageBox.confirm(`确定要退费吗？退费金额：¥${group.actual_amount}`, '退费确认', {
        confirmButtonText: '确定退费',
        cancelButtonText: '取消',
        type: 'warning'
      })
      await fetchRefundFee(group.fee_id)
      ElMessage.success('退费成功')
      loadDetail()
      emit('refresh')
    } catch (e: any) {
      if (e !== 'cancel') {
        ElMessage.error(e?.message || '退费失败')
      }
    }
  }

  const padTime = (value: unknown) => String(value ?? 0).padStart(2, '0')

  const normalizeTime = (time: unknown): string => {
    if (!time) return ''
    if (typeof time === 'string') return time

    if (typeof time === 'number' || time instanceof Date) {
      const date = new Date(time)
      if (Number.isNaN(date.getTime())) return ''
      const year = date.getFullYear()
      const month = padTime(date.getMonth() + 1)
      const day = padTime(date.getDate())
      const hour = padTime(date.getHours())
      const minute = padTime(date.getMinutes())
      return `${year}-${month}-${day} ${hour}:${minute}`
    }

    if (typeof time === 'object') {
      const raw = time as Record<string, any>
      const candidate = raw.date ?? raw.formatted ?? raw.datetime ?? raw.value
      if (candidate) return normalizeTime(candidate)
      if (raw.year && raw.month && raw.day) {
        return `${raw.year}-${padTime(raw.month)}-${padTime(raw.day)} ${padTime(raw.hour)}:${padTime(raw.minute)}`
      }
    }

    return ''
  }

  const formatTime = (time: unknown) => {
    return normalizeTime(time).replace('T', ' ').substring(0, 16)
  }

  const loadDetail = async () => {
    if (!props.patientId) return
    loading.value = true
    expandedGroups.value.clear()
    try {
      const res: any = await fetchGetPatientFeeDetail(props.patientId)
      detail.value = res || {}
      // 默认展开所有分组
      if (res?.fee_groups) {
        res.fee_groups.forEach((_: any, i: number) => expandedGroups.value.add(i))
      }
    } catch (e) {
      console.error('获取患者费用明细失败:', e)
    } finally {
      loading.value = false
    }
  }

  const refresh = () => {
    loadDetail()
  }

  const handleSettleClick = () => {
    // 收集所有待付款(status=1)的费用ID和总金额
    const unpaidFeeIds: number[] = []
    let totalAmount = 0
    if (detail.value?.fee_groups) {
      for (const group of detail.value.fee_groups) {
        if (group.status === 1 || group.status === 3) {
          if (group.fee_id) unpaidFeeIds.push(group.fee_id)
          totalAmount += parseFloat(group.actual_amount || 0)
        }
      }
    }
    emit('settle', { unpaidFeeIds, totalAmount })
  }
  defineExpose({ refresh })

  watch(
    () => props.patientId,
    (val) => {
      if (val) loadDetail()
      else detail.value = {}
    },
    { immediate: true }
  )
</script>

<style scoped lang="scss">
  .fee-detail-panel {
    height: 100%;
    display: flex;
    flex-direction: column;
    background: transparent;
    border-radius: var(--finance-card-radius, calc(var(--custom-radius) / 2 + 2px));
    overflow: hidden;

    .empty-placeholder {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      border-bottom: 1px solid var(--el-border-color-lighter);

      .patient-info {
        .label {
          font-size: 14px;
          color: var(--el-text-color-regular);
        }
        .total {
          font-size: 20px;
          font-weight: 700;
          color: var(--el-color-danger);
        }
        .unpaid {
          font-size: 12px;
          color: var(--el-color-warning);
          margin-left: 6px;
        }
      }
      .header-actions {
        display: flex;
        gap: 8px;
      }
    }

    .fee-groups {
      flex: 1;
      overflow: hidden;
      padding: 8px 0;

      .fee-group {
        margin: 0 12px 8px;
        border: 1px solid var(--el-border-color-lighter);
        border-radius: var(--finance-card-radius, calc(var(--custom-radius) / 2 + 2px));
        overflow: hidden;

        .group-header {
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 10px 12px;
          cursor: pointer;
          background: var(--el-fill-color-lighter);
          transition: background 0.15s;

          &:hover {
            background: var(--el-fill-color);
          }

          .group-left {
            display: flex;
            align-items: center;
            gap: 8px;

            .expand-icon {
              transition: transform 0.2s;
              font-size: 12px;
              &.expanded {
                transform: rotate(90deg);
              }
            }
            .group-date {
              font-size: 12px;
              color: var(--el-text-color-secondary);
            }
          }
          .group-right {
            .group-amount {
              font-size: 15px;
              font-weight: 600;
              color: var(--el-color-danger);
            }
          }
        }

        .group-detail {
          padding: 0;
          :deep(.el-table) {
            --el-table-border-color: var(--el-border-color-lighter);
          }
        }
      }
    }
  }
</style>
