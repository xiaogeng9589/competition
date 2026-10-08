<template>
  <ElDialog
    v-model="dialogVisible"
    title="费用明细"
    width="700px"
    align-center
    :close-on-click-modal="false"
    @open="loadDetail"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div v-loading="loading">
        <!-- 基本信息 -->
        <ElDescriptions :column="2" border size="small" class="mb-4">
          <ElDescriptionsItem label="患者姓名">{{
            detail.patient?.name || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="费用类型">
            <ElTag :type="typeTagMap[detail.type] || 'info'" size="small">{{
              detail.type || '-'
            }}</ElTag>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="费用金额">¥{{ detail.amount || '0.00' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="减免金额">¥{{ detail.discount || '0.00' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="实付金额">
            <span style="color: #f56c6c; font-weight: 600"
              >¥{{ detail.actual_amount || '0.00' }}</span
            >
          </ElDescriptionsItem>
          <ElDescriptionsItem label="付款状态">
            <ElTag :type="statusConfig[detail.status]?.type || 'info'" size="small">
              {{ statusConfig[detail.status]?.label || '未知' }}
            </ElTag>
          </ElDescriptionsItem>
          <ElDescriptionsItem label="创建时间">{{ detail.created_at || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem v-if="detail.paid_at" label="付款时间">{{
            detail.paid_at
          }}</ElDescriptionsItem>
          <ElDescriptionsItem v-if="detail.discount_reason" label="减免原因" :span="2">
            {{ detail.discount_reason }}
          </ElDescriptionsItem>
        </ElDescriptions>

        <!-- 明细项表格 -->
        <div v-if="detail.detail_items?.length" class="mt-4">
          <div style="font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #303133"
            >收费明细</div
          >
          <ElTable
            :data="detail.detail_items"
            border
            size="small"
            show-summary
            :summary-method="getSummary"
          >
            <ElTableColumn type="index" label="序号" width="55" align="center" />
            <ElTableColumn prop="name" label="项目名称" min-width="140" />
            <ElTableColumn prop="detail" label="规格/说明" min-width="140" show-overflow-tooltip />
            <ElTableColumn prop="quantity" label="数量" width="80" align="center" />
            <ElTableColumn prop="unit" label="单位" width="60" align="center" />
            <ElTableColumn prop="unit_price" label="单价" width="90" align="right">
              <template #default="{ row }">¥{{ row.unit_price }}</template>
            </ElTableColumn>
            <ElTableColumn prop="amount" label="小计" width="90" align="right">
              <template #default="{ row }">¥{{ row.amount }}</template>
            </ElTableColumn>
          </ElTable>
        </div>

        <ElEmpty v-else-if="!loading" description="暂无收费明细" :image-size="80" /> </div
    ></ElScrollbar>

    <template #footer>
      <ElButton @click="dialogVisible = false">关闭</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchGetFeeDetail } from '@/api/finance'

  interface Props {
    modelValue: boolean
    feeId?: number
  }

  interface Emits {
    (e: 'update:modelValue', value: boolean): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const loading = ref(false)
  const detail = ref<Record<string, any>>({})

  const dialogVisible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
  })

  type TagType = '' | 'success' | 'info' | 'warning' | 'danger'
  const typeTagMap: Record<string, TagType> = {
    挂号费: '',
    诊疗费: 'success',
    检查费: 'warning',
    药品费: 'danger',
    其他: 'info'
  }

  const statusConfig: Record<number, { label: string; type: TagType }> = {
    1: { label: '待付款', type: 'warning' },
    2: { label: '已付款', type: 'success' },
    3: { label: '欠费', type: 'danger' }
  }

  const loadDetail = async () => {
    if (!props.feeId) return
    loading.value = true
    try {
      const res = await fetchGetFeeDetail(props.feeId)
      detail.value = res || {}
    } catch (error) {
      console.error('获取费用详情失败:', error)
      ElMessage.error('获取费用详情失败')
    } finally {
      loading.value = false
    }
  }

  const getSummary = ({ columns, data }: any) => {
    const sums: string[] = []
    columns.forEach((_: any, index: number) => {
      if (index === 0) {
        sums[index] = '合计'
        return
      }
      if (index === columns.length - 1) {
        const total = data.reduce((sum: number, row: any) => sum + Number(row.amount || 0), 0)
        sums[index] = `¥${total.toFixed(2)}`
      } else {
        sums[index] = ''
      }
    })
    return sums
  }
</script>
