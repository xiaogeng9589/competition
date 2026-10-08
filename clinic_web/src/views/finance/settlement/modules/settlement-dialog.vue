<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogTitle"
    width="700px"
    align-center
    :close-on-click-modal="false"
    @open="onOpen"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="rules" label-width="90px">
        <ElFormItem label="患者" prop="patient_id">
          <ElSelect
            v-model="formData.patient_id"
            placeholder="请选择患者"
            filterable
            style="width: 100%"
            @change="handlePatientChange"
          >
            <ElOption
              v-for="item in patientList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem v-if="props.type === 'cash'" label="收款金额" prop="received_amount">
          <ElInputNumber
            v-model="formData.received_amount"
            :min="0"
            :precision="2"
            style="width: 100%"
          />
        </ElFormItem>
        <ElFormItem v-if="props.type === 'insurance'" label="医保卡号" prop="insurance_no">
          <ElInput v-model="formData.insurance_no" placeholder="读卡获取或输入医保卡号" />
        </ElFormItem>
        <!-- 医保预结算试算结果 -->
        <div
          v-if="props.type === 'insurance' && preSettleInfo"
          class="medicare-breakdown mt-2 mb-4"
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

          <ElFormItem
            label="自费支付"
            class="mt-2"
            v-if="preSettleInfo.self_cash_pay > 0"
            label-width="70px"
          >
            <ElRadioGroup v-model="formData.medicare_self_pay_method">
              <ElRadio value="cash">现金</ElRadio>
              <ElRadio value="wechat">微信</ElRadio>
              <ElRadio value="alipay">支付宝</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
        </div>
        <ElFormItem v-if="props.type === 'online'" label="支付渠道" prop="pay_channel">
          <ElSelect v-model="formData.pay_channel" placeholder="请选择" style="width: 100%">
            <ElOption label="微信" value="微信" />
            <ElOption label="支付宝" value="支付宝" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem v-if="props.type === 'online'" label="流水号" prop="pay_no">
          <ElInput v-model="formData.pay_no" placeholder="请输入支付流水号" />
        </ElFormItem>
        <ElFormItem v-if="props.type === 'online'" label="支付时间" prop="pay_time">
          <ElDatePicker
            v-model="formData.pay_time"
            type="datetime"
            placeholder="请选择支付时间"
            style="width: 100%"
          />
        </ElFormItem>
      </ElForm>
      <div v-if="feeList.length" class="mt-4">
        <div style="font-size: 14px; font-weight: 500; margin-bottom: 8px">待结算费用</div>
        <ElTable
          ref="feeTableRef"
          :data="feeList"
          border
          size="small"
          @selection-change="handleSelectionChange"
        >
          <ElTableColumn type="selection" width="45" />
          <ElTableColumn prop="type" label="费用类型" width="90" />
          <ElTableColumn prop="amount" label="金额" width="90" align="right">
            <template #default="{ row }">¥{{ row.amount }}</template>
          </ElTableColumn>
          <ElTableColumn prop="discount" label="减免" width="80" align="right">
            <template #default="{ row }">¥{{ row.discount }}</template>
          </ElTableColumn>
          <ElTableColumn prop="actual_amount" label="实付" width="90" align="right">
            <template #default="{ row }">
              <span style="color: #f56c6c; font-weight: 600">¥{{ row.actual_amount }}</span>
            </template>
          </ElTableColumn>
          <ElTableColumn prop="created_at" label="创建时间" min-width="160" />
        </ElTable>
        <div style="margin-top: 12px; text-align: right; font-size: 15px">
          合计：<span style="color: #f56c6c; font-weight: 600; font-size: 18px"
            >¥{{ selectedTotal }}</span
          >
        </div>
      </div>
      <ElEmpty
        v-else-if="formData.patient_id && !feeLoading"
        description="该患者暂无待结算费用"
        :image-size="60"
    /></ElScrollbar>
    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton
        type="primary"
        @click="handleSubmit"
        :loading="submitting"
        :disabled="!selectedFees.length"
        >确认结算</ElButton
      >
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { FirstAidKit } from '@element-plus/icons-vue'
  import {
    fetchGetFeeList,
    fetchCashSettlement,
    fetchInsuranceSettlement,
    fetchInsurancePreSettlement,
    fetchOnlineSettlement
  } from '@/api/finance'
  import { fetchGetPatientList } from '@/api/patient'

  interface Props {
    visible: boolean
    type: 'cash' | 'insurance' | 'online'
    settleData?: Record<string, any>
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
  const dialogTitle = computed(
    () => ({ cash: '现金结算', insurance: '医保结算', online: '线上结算' })[props.type]
  )
  const formRef = ref<FormInstance>()
  const feeTableRef = ref()
  const patientList = ref<any[]>([])
  const feeList = ref<any[]>([])
  const feeLoading = ref(false)
  const selectedFees = ref<any[]>([])
  const submitting = ref(false)

  // 预结算信息
  const preSettleInfo = ref<any>(null)

  const formData = reactive({
    patient_id: undefined as number | undefined,
    received_amount: 0,
    insurance_no: '',
    pay_channel: '微信',
    pay_no: '',
    pay_time: '',
    medicare_self_pay_method: 'cash'
  })

  const rules = computed<FormRules>(() => {
    const base: FormRules = {
      patient_id: [{ required: true, message: '请选择患者', trigger: 'change' }]
    }
    if (props.type === 'cash')
      base.received_amount = [{ required: true, message: '请输入收款金额', trigger: 'blur' }]
    if (props.type === 'insurance')
      base.insurance_no = [{ required: true, message: '请输入医保卡号', trigger: 'blur' }]
    if (props.type === 'online') {
      base.pay_channel = [{ required: true, message: '请选择支付渠道', trigger: 'change' }]
      base.pay_no = [{ required: true, message: '请输入流水号', trigger: 'blur' }]
      base.pay_time = [{ required: true, message: '请选择支付时间', trigger: 'change' }]
    }
    return base
  })

  const selectedTotal = computed(() =>
    selectedFees.value.reduce((sum, item) => sum + Number(item.actual_amount || 0), 0).toFixed(2)
  )

  const onOpen = async () => {
    Object.assign(formData, {
      patient_id: undefined,
      received_amount: 0,
      insurance_no: '',
      pay_channel: '微信',
      pay_no: '',
      pay_time: ''
    })
    feeList.value = []
    selectedFees.value = []
    preSettleInfo.value = null
    nextTick(() => formRef.value?.clearValidate())
    try {
      const res = await fetchGetPatientList({})
      patientList.value = res.list || []
    } catch (e) {
      console.error('获取患者列表失败:', e)
    }
  }

  const handlePatientChange = async (patientId: number) => {
    if (!patientId) {
      feeList.value = []
      return
    }
    feeLoading.value = true
    try {
      const res = await fetchGetFeeList({ patient_id: patientId, status: 1, size: 100 })
      feeList.value = res.list || []
    } catch (e) {
      console.error(e)
    } finally {
      feeLoading.value = false
    }
  }

  import { watch } from 'vue'

  const handleSelectionChange = (rows: any[]) => {
    selectedFees.value = rows
  }

  // 监听选中项变化，如果是医保结算则调用预结算
  watch(
    () => [props.visible, selectedFees.value, props.type],
    async ([visible, rows, type]) => {
      if (visible && type === 'insurance' && Array.isArray(rows) && rows.length > 0) {
        preSettleInfo.value = null
        try {
          const res = await fetchInsurancePreSettlement({
            patient_id: formData.patient_id,
            fee_item_ids: rows.map((r: any) => r.id)
          })
          preSettleInfo.value = res
        } catch (e: any) {
          ElMessage.error(e?.message || '预结算请求失败')
        }
      } else {
        preSettleInfo.value = null
      }
    },
    { deep: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate()
    if (!selectedFees.value.length) {
      ElMessage.warning('请至少选择一项费用')
      return
    }
    const feeItemIds = selectedFees.value.map((item) => item.id)
    submitting.value = true
    try {
      if (props.type === 'cash') {
        if (formData.received_amount < Number(selectedTotal.value)) {
          ElMessage.error('收款金额不足')
          return
        }
        await fetchCashSettlement({
          patient_id: formData.patient_id,
          fee_item_ids: feeItemIds,
          received_amount: formData.received_amount
        })
        ElMessage.success(
          `现金结算成功，找零 ¥${(formData.received_amount - Number(selectedTotal.value)).toFixed(2)}`
        )
      } else if (props.type === 'insurance') {
        if (!preSettleInfo.value) {
          ElMessage.error('预结算未完成，无法提交')
          return
        }
        await fetchInsuranceSettlement({
          patient_id: formData.patient_id,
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
          patient_id: formData.patient_id,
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
