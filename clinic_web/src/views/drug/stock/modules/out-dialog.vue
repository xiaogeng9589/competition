<!-- 出库弹窗 -->
<template>
  <ElDialog
    v-model="dialogVisible"
    title="药品出库"
    width="800px"
    :close-on-click-modal="false"
    @closed="handleClosed"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="formRules" label-width="100px">
        <ElRow :gutter="20">
          <ElCol :span="24">
            <ElFormItem label="药品" prop="drug_id">
              <ElSelect
                v-model="formData.drug_id"
                filterable
                remote
                :remote-method="searchDrugs"
                :loading="drugLoading"
                placeholder="请输入药品名称搜索"
                style="width: 100%"
                @change="handleDrugChange"
              >
                <ElOption
                  v-for="item in drugList"
                  :key="item.id"
                  :label="`${item.name} (${item.spec})`"
                  :value="item.id"
                >
                  <div class="drug-option">
                    <span>{{ item.name }}</span>
                    <span :class="['drug-stock', item.stock <= item.min_stock ? 'low-stock' : '']">
                      库存: {{ item.stock || 0 }}
                    </span>
                  </div>
                </ElOption>
              </ElSelect>
            </ElFormItem>
          </ElCol>

          <!-- 当前库存显示 -->
          <ElCol :span="24" v-if="selectedDrug">
            <ElAlert
              :title="`当前库存：${selectedDrug.stock || 0} ${selectedDrug.unit || ''}`"
              :type="selectedDrug.stock <= selectedDrug.min_stock ? 'error' : 'success'"
              :closable="false"
              class="mb-4"
            />
          </ElCol>

          <!-- 可用批次选择 -->
          <ElCol :span="24" v-if="availableBatches.length > 0">
            <ElFormItem label="可用批次">
              <ElScrollbar
                class="batch-list app-scrollbar"
                view-style="display: grid"
                max-height="300px"
              >
                <ElCard
                  v-for="batch in availableBatches"
                  :key="batch.id"
                  :class="['batch-card', getBatchStatusClass(batch)]"
                  shadow="hover"
                >
                  <div class="batch-info">
                    <div class="batch-header">
                      <span class="batch-no">批次: {{ batch.batch_no }}</span>
                      <ElTag :type="getBatchTagType(batch)" size="small">
                        {{ getBatchStatus(batch) }}
                      </ElTag>
                    </div>
                    <div class="batch-details">
                      <div>库存: {{ batch.stock }} {{ selectedDrug?.unit }}</div>
                      <div>效期: {{ batch.expiry_date }}</div>
                      <div v-if="batch.days_to_expiry !== undefined" class="expiry-days">
                        剩余: {{ batch.days_to_expiry }} 天
                      </div>
                    </div>
                  </div>
                </ElCard>
              </ElScrollbar>
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="出库数量" prop="quantity">
              <ElInputNumber
                v-model="formData.quantity"
                :min="0.01"
                :max="maxQuantity"
                :precision="2"
                placeholder="请输入出库数量"
                style="width: 100%"
              />
              <div v-if="maxQuantity > 0" class="quantity-hint">
                最大可出库: {{ maxQuantity }}
              </div>
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="出库类型" prop="out_type">
              <ElSelect
                v-model="formData.out_type"
                placeholder="请选择出库类型"
                style="width: 100%"
              >
                <ElOption label="销售出库" value="sale" />
                <ElOption label="损耗出库" value="loss" />
                <ElOption label="退货出库" value="return" />
                <ElOption label="其他出库" value="other" />
              </ElSelect>
            </ElFormItem>
          </ElCol>

          <ElCol :span="24">
            <ElFormItem label="备注" prop="remark">
              <ElInput
                v-model="formData.remark"
                type="textarea"
                :rows="3"
                placeholder="请输入备注"
              />
            </ElFormItem>
          </ElCol>

          <!-- FIFO 提示 -->
          <ElCol
            :span="24"
            v-if="formData.quantity && formData.quantity > 0 && availableBatches.length > 1"
          >
            <ElAlert
              title="系统将按照先进先出（FIFO）原则自动分配批次出库"
              type="info"
              :closable="false"
              class="mb-4"
            />
          </ElCol>
        </ElRow> </ElForm
    ></ElScrollbar>

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton
        type="primary"
        :loading="submitLoading"
        :disabled="!canSubmit"
        @click="handleSubmit"
      >
        确定出库
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch } from 'vue'
  import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetDrugList, fetchDrugStockOut, fetchGetAvailableBatches } from '@/api/drug'
  import dayjs from 'dayjs'

  defineOptions({ name: 'OutDialog' })

  interface Props {
    visible: boolean
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'success'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)
  const operatorId = computed(() => userStore.info?.id ?? 0)

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  // 药品列表
  const drugList = ref<any[]>([])
  const drugLoading = ref(false)
  const selectedDrug = ref<any>(null)

  // 可用批次
  const availableBatches = ref<any[]>([])

  // 表单
  const formRef = ref<FormInstance>()
  const submitLoading = ref(false)
  const formData = ref({
    drug_id: undefined as number | undefined,
    quantity: undefined as number | undefined,
    out_type: 'sale',
    remark: ''
  })

  // 表单校验
  const formRules: FormRules = {
    drug_id: [{ required: true, message: '请选择药品', trigger: 'change' }],
    quantity: [{ required: true, message: '请输入出库数量', trigger: 'blur' }],
    out_type: [{ required: true, message: '请选择出库类型', trigger: 'change' }]
  }

  // 最大可出库数量
  const maxQuantity = computed(() => {
    return selectedDrug.value?.stock || 0
  })

  // 是否可以提交
  const canSubmit = computed(() => {
    return (
      formData.value.drug_id &&
      formData.value.quantity &&
      formData.value.quantity > 0 &&
      formData.value.quantity <= maxQuantity.value
    )
  })

  // 搜索药品
  const searchDrugs = async (query: string) => {
    if (!query) {
      drugList.value = []
      return
    }

    drugLoading.value = true
    try {
      const res = await fetchGetDrugList({
        name: query,
        clinic_id: clinicId.value,
        status: 1,
        page_size: 20
      })
      drugList.value = res.list || []
    } catch (error) {
      console.error('搜索药品失败:', error)
    } finally {
      drugLoading.value = false
    }
  }

  // 药品选择变化
  const handleDrugChange = async (drugId: number) => {
    const drug = drugList.value.find((d) => d.id === drugId)
    if (drug) {
      selectedDrug.value = drug

      // 加载可用批次
      try {
        const batches = await fetchGetAvailableBatches({
          drug_id: drugId,
          clinic_id: clinicId.value
        })

        // 计算剩余天数
        availableBatches.value = (batches || []).map((batch: any) => {
          const expiryDate = dayjs(batch.expiry_date)
          const today = dayjs()
          const daysToExpiry = expiryDate.diff(today, 'day')

          return {
            ...batch,
            days_to_expiry: daysToExpiry
          }
        })
      } catch (error) {
        console.error('获取批次失败:', error)
        availableBatches.value = []
      }
    } else {
      selectedDrug.value = null
      availableBatches.value = []
    }
  }

  // 获取批次状态
  const getBatchStatus = (batch: any) => {
    if (batch.days_to_expiry <= 0) return '已过期'
    if (batch.days_to_expiry <= 30) return '近效期'
    return '正常'
  }

  // 获取批次标签类型
  const getBatchTagType = (batch: any) => {
    if (batch.days_to_expiry <= 0) return 'danger'
    if (batch.days_to_expiry <= 30) return 'warning'
    return 'success'
  }

  // 获取批次卡片样式
  const getBatchStatusClass = (batch: any) => {
    if (batch.days_to_expiry <= 0) return 'batch-expired'
    if (batch.days_to_expiry <= 30) return 'batch-near-expiry'
    return 'batch-normal'
  }

  // 提交出库
  const handleSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid) => {
      if (!valid) return

      // 二次确认
      try {
        await ElMessageBox.confirm(
          `确定要出库 ${formData.value.quantity} ${selectedDrug.value?.unit || ''} 的 ${selectedDrug.value?.name} 吗？`,
          '确认出库',
          {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning'
          }
        )
      } catch {
        return
      }

      submitLoading.value = true
      try {
        await fetchDrugStockOut({
          ...formData.value,
          clinic_id: clinicId.value,
          operator_id: operatorId.value
        })

        ElMessage.success('出库成功')
        dialogVisible.value = false
        emit('success')
      } catch (error: any) {
        console.error('出库失败:', error)
        ElMessage.error(error.response?.data?.msg || '出库失败')
      } finally {
        submitLoading.value = false
      }
    })
  }

  // 重置表单
  const handleClosed = () => {
    formRef.value?.resetFields()
    formData.value = {
      drug_id: undefined,
      quantity: undefined,
      out_type: 'sale',
      remark: ''
    }
    selectedDrug.value = null
    availableBatches.value = []
    drugList.value = []
  }

  // 监听弹窗打开
  watch(
    () => props.visible,
    (val) => {
      if (val) {
        formRef.value?.clearValidate()
      }
    }
  )
</script>

<style scoped lang="scss">
  .drug-option {
    display: flex;
    justify-content: space-between;
    align-items: center;

    .drug-stock {
      color: #67c23a;
      font-size: 12px;
      margin-left: 8px;

      &.low-stock {
        color: #f56c6c;
        font-weight: bold;
      }
    }
  }

  .batch-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
    max-height: 300px;
    overflow: hidden;
  }

  .batch-card {
    cursor: pointer;
    transition: all 0.3s;

    &.batch-normal {
      border-left: 3px solid #67c23a;
    }

    &.batch-near-expiry {
      border-left: 3px solid #e6a23c;
      background-color: #fdf6ec;
    }

    &.batch-expired {
      border-left: 3px solid #f56c6c;
      background-color: #fef0f0;
    }

    &:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
  }

  .batch-info {
    .batch-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;

      .batch-no {
        font-weight: bold;
        font-size: 13px;
      }
    }

    .batch-details {
      display: flex;
      flex-direction: column;
      gap: 4px;
      font-size: 12px;
      color: #666;

      .expiry-days {
        color: #e6a23c;
        font-weight: bold;
      }
    }
  }

  .quantity-hint {
    margin-top: 4px;
    font-size: 12px;
    color: #909399;
  }
</style>
