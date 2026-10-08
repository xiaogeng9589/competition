<template>
  <ElDialog
    v-model="dialogVisible"
    title="统一结算"
    width="680px"
    align-center
    :close-on-click-modal="false"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div style="margin-bottom: 16px; font-size: 14px; color: #606266">
        患者：<span style="font-weight: 600; color: #303133">{{ patientName }}</span>
      </div>
      <ElTable :data="props.feeItems" border size="small" show-summary :summary-method="getSummary">
        <ElTableColumn type="index" label="序号" width="55" align="center" />
        <ElTableColumn prop="type" label="费用类型" width="90" />
        <ElTableColumn prop="amount" label="金额" width="90" align="right">
          <template #default="{ row }">¥{{ row.amount }}</template>
        </ElTableColumn>
        <ElTableColumn prop="discount" label="减免" width="80" align="right">
          <template #default="{ row }">¥{{ row.discount }}</template>
        </ElTableColumn>
        <ElTableColumn prop="actual_amount" label="实付" width="100" align="right">
          <template #default="{ row }">
            <span style="color: #f56c6c; font-weight: 600">¥{{ row.actual_amount }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="created_at" label="创建时间" min-width="160" />
      </ElTable>
      <ElForm ref="formRef" :model="formData" :rules="rules" label-width="90px" class="mt-4">
        <ElFormItem label="结算方式" prop="settle_method">
          <ElRadioGroup v-model="formData.settle_method">
            <ElRadio value="cash">现金</ElRadio>
            <ElRadio value="insurance">医保</ElRadio>
            <ElRadio value="online">线上支付</ElRadio>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem
          v-if="formData.settle_method === 'cash'"
          label="收款金额"
          prop="received_amount"
        >
          <ElInputNumber
            v-model="formData.received_amount"
            :min="0"
            :precision="2"
            style="width: 220px"
          />
          <span v-if="changeAmount > 0" style="margin-left: 12px; color: #67c23a"
            >找零：¥{{ changeAmount.toFixed(2) }}</span
          >
        </ElFormItem>
        <ElFormItem
          v-if="formData.settle_method === 'insurance'"
          label="医保卡号"
          prop="insurance_no"
        >
          <ElInput
            v-model="formData.insurance_no"
            placeholder="读卡获取或输入医保卡号"
            style="width: 280px"
          />
        </ElFormItem>

        <!-- 医保预结算结果展示 -->
        <div
          v-if="formData.settle_method === 'insurance' && preSettleInfo"
          class="medicare-breakdown"
        >
          <div class="mb-title"
            ><ElIcon style="vertical-align: middle; margin-right: 4px"><FirstAidKit /></ElIcon
            >医保结算试算</div
          >
          <div class="mb-item">
            <span>统筹支付：</span>
            <span class="val">¥{{ preSettleInfo.medicare_fund_pay }}</span>
          </div>
          <div class="mb-item">
            <span>账户支付：</span>
            <span class="val">¥{{ preSettleInfo.medicare_acct_pay }}</span>
          </div>
          <div class="mb-item hl">
            <span>需要自费：</span>
            <span class="val">¥{{ preSettleInfo.self_cash_pay }}</span>
          </div>

          <ElFormItem label="自费支付" class="mt-2" v-if="preSettleInfo.self_cash_pay > 0">
            <ElRadioGroup v-model="formData.medicare_self_pay_method">
              <ElRadio value="cash">现金</ElRadio>
              <ElRadio value="wechat">微信</ElRadio>
              <ElRadio value="alipay">支付宝</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
        </div>
        <ElFormItem v-if="formData.settle_method === 'online'" label="支付渠道" prop="pay_channel">
          <ElSelect v-model="formData.pay_channel" style="width: 220px">
            <ElOption label="微信" value="微信" />
            <ElOption label="支付宝" value="支付宝" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem v-if="formData.settle_method === 'online'" label="流水号" prop="pay_no">
          <ElInput v-model="formData.pay_no" placeholder="请输入支付流水号" style="width: 280px" />
        </ElFormItem>
        <ElFormItem v-if="formData.settle_method === 'online'" label="支付时间" prop="pay_time">
          <ElDatePicker
            v-model="formData.pay_time"
            type="datetime"
            placeholder="请选择"
            style="width: 220px"
          />
        </ElFormItem>
      </ElForm>
      <div style="text-align: right; font-size: 16px; margin-top: 8px">
        应付合计：<span style="color: #f56c6c; font-weight: 700; font-size: 20px"
          >¥{{ totalActual }}</span
        >
      </div></ElScrollbar
    >
    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit" :loading="submitting">确认结算</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { FirstAidKit } from '@element-plus/icons-vue'
  import {
    fetchCashSettlement,
    fetchInsuranceSettlement,
    fetchInsurancePreSettlement,
    fetchOnlineSettlement
  } from '@/api/finance'

  interface Props {
    visible: boolean
    feeItems: any[]
  }
  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const formRef = ref<FormInstance>()
  const submitting = ref(false)

  const formData = reactive({
    settle_method: 'cash' as 'cash' | 'insurance' | 'online',
    received_amount: 0,
    insurance_no: '',
    pay_channel: '微信',
    pay_no: '',
    pay_time: '',
    medicare_self_pay_method: 'cash'
  })

  // 预结算信息
  const preSettleInfo = ref<any>(null)
  const preSettleLoading = ref(false)

  const patientName = computed(() => props.feeItems[0]?.patient?.name || '-')
  const patientId = computed(() => props.feeItems[0]?.patient_id)
  const totalActual = computed(() =>
    props.feeItems
      .reduce((sum: number, item: any) => sum + Number(item.actual_amount || 0), 0)
      .toFixed(2)
  )
  const changeAmount = computed(() => {
    if (formData.settle_method !== 'cash') return 0
    return Math.max(formData.received_amount - Number(totalActual.value), 0)
  })

  const rules = computed<FormRules>(() => {
    const base: FormRules = {
      settle_method: [{ required: true, message: '请选择结算方式', trigger: 'change' }]
    }
    if (formData.settle_method === 'cash') {
      base.received_amount = [{ required: true, message: '请输入收款金额', trigger: 'blur' }]
    }
    if (formData.settle_method === 'insurance') {
      base.insurance_no = [{ required: true, message: '请输入医保卡号', trigger: 'blur' }]
    }
    if (formData.settle_method === 'online') {
      base.pay_channel = [{ required: true, message: '请选择支付渠道', trigger: 'change' }]
      base.pay_no = [{ required: true, message: '请输入流水号', trigger: 'blur' }]
      base.pay_time = [{ required: true, message: '请选择支付时间', trigger: 'change' }]
    }
    return base
  })

  watch(
    () => props.visible,
    (val) => {
      if (val) {
        formData.settle_method = 'cash'
        formData.received_amount = Number(totalActual.value)
        formData.insurance_no = ''
        formData.pay_channel = '微信'
        formData.pay_no = ''
        formData.pay_time = ''
        formData.medicare_self_pay_method = 'cash'
        preSettleInfo.value = null
        nextTick(() => formRef.value?.clearValidate())
      }
    }
  )

  // 监听选项变化执行预结算
  watch(
    () => formData.settle_method,
    async (method) => {
      if (method === 'insurance' && props.feeItems.length > 0) {
        preSettleLoading.value = true
        preSettleInfo.value = null
        try {
          const feeItemIds = props.feeItems.map((item: any) => item.id)
          const res = await fetchInsurancePreSettlement({
            patient_id: patientId.value,
            fee_item_ids: feeItemIds
          })
          preSettleInfo.value = res
        } catch (e: any) {
          ElMessage.error(e?.message || '预结算失败，请检查配置或网络')
          // formData.settle_method = 'cash' // 回退? (暂不回退)
        } finally {
          preSettleLoading.value = false
        }
      }
    }
  )

  const getSummary = ({ columns, data }: any) => {
    const sums: string[] = []
    columns.forEach((_: any, index: number) => {
      if (index === 0) {
        sums[index] = '合计'
        return
      }
      if (index === 4) {
        const total = data.reduce((s: number, r: any) => s + Number(r.actual_amount || 0), 0)
        sums[index] = `¥${total.toFixed(2)}`
      } else {
        sums[index] = ''
      }
    })
    return sums
  }

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate()
    const feeItemIds = props.feeItems.map((item: any) => item.id)
    submitting.value = true
    try {
      if (formData.settle_method === 'cash') {
        if (formData.received_amount < Number(totalActual.value)) {
          ElMessage.error('收款金额不足')
          return
        }
        await fetchCashSettlement({
          patient_id: patientId.value,
          fee_item_ids: feeItemIds,
          received_amount: formData.received_amount
        })
        ElMessage.success(`结算成功，找零 ¥${changeAmount.value.toFixed(2)}`)
      } else if (formData.settle_method === 'insurance') {
        if (!preSettleInfo.value) {
          ElMessage.error('预结算未完成，无法提交')
          return
        }
        await fetchInsuranceSettlement({
          patient_id: patientId.value,
          fee_item_ids: feeItemIds,
          insurance_no: formData.insurance_no,
          fund_pay: preSettleInfo.value.medicare_fund_pay,
          acct_pay: preSettleInfo.value.medicare_acct_pay,
          cash_pay: preSettleInfo.value.self_cash_pay,
          self_pay_method: formData.medicare_self_pay_method
        })
        ElMessage.success('医保结算成功')
      } else {
        await fetchOnlineSettlement({
          patient_id: patientId.value,
          fee_item_ids: feeItemIds,
          pay_channel: formData.pay_channel,
          pay_no: formData.pay_no,
          pay_time: formData.pay_time
        })
        ElMessage.success('线上结算成功')
      }
      dialogVisible.value = false
      emit('submit')
    } catch (error: any) {
      if (error?.message) console.error('结算失败:', error)
    } finally {
      submitting.value = false
    }
  }
</script>

<style scoped lang="scss">
  .medicare-breakdown {
    margin: 10px 0 20px 20px;
    padding: 16px;
    background-color: #f6f8fc;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    border: 1px dashed #dcdfe6;

    .mb-title {
      font-size: 15px;
      font-weight: 600;
      color: var(--el-color-primary);
      margin-bottom: 12px;
    }
    .mb-item {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
      font-size: 14px;
      color: #606266;

      .val {
        font-weight: 500;
        color: #303133;
      }

      &.hl {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #ebeef5;
        font-weight: 600;
        color: var(--el-color-danger);

        .val {
          font-size: 18px;
          color: var(--el-color-danger);
        }
      }
    }
  }
</style>
