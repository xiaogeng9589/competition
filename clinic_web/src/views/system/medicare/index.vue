<template>
  <div class="medicare-config-page">
    <!-- 页头 -->
    <div class="page-header">
      <div class="header-left">
        <h2 class="page-title">
          <el-icon class="title-icon"><CreditCard /></el-icon>
          医保配置
        </h2>
        <p class="page-desc"
          >配置微信医保移动支付（间连模式）所需的服务商和诊所参数，填写完成后即可开通医保结算。</p
        >
      </div>
      <div class="header-right">
        <el-tag :type="configData.is_enabled ? 'success' : 'info'" size="large" effect="dark" round>
          {{ configData.is_enabled ? '已启用' : '未启用' }}
        </el-tag>
      </div>
    </div>

    <!-- 表单区域 -->
    <el-form
      ref="formRef"
      :model="configData"
      :rules="formRules"
      label-width="140px"
      label-position="right"
      size="default"
      v-loading="loading"
    >
      <!-- 基础设置 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><Setting /></el-icon>
          <span>基础设置</span>
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="启用医保支付">
              <el-switch
                v-model="configData.is_enabled"
                :active-value="1"
                :inactive-value="0"
                active-text="启用"
                inactive-text="关闭"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="当前环境" prop="env">
              <el-radio-group v-model="configData.env">
                <el-radio value="sandbox">
                  <el-tag type="warning" size="small">沙箱测试</el-tag>
                </el-radio>
                <el-radio value="production">
                  <el-tag type="danger" size="small">正式生产</el-tag>
                </el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 服务商信息 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><OfficeBuilding /></el-icon>
          <span>服务商信息</span>
          <el-tooltip content="由支付服务商提供，签订合作协议后获取" placement="top">
            <el-icon class="info-icon"><QuestionFilled /></el-icon>
          </el-tooltip>
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="服务商 APPID" prop="sp_appid">
              <el-input v-model="configData.sp_appid" placeholder="请输入服务商APPID" clearable />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="服务商商户号" prop="sp_mchid">
              <el-input v-model="configData.sp_mchid" placeholder="请输入服务商商户号" clearable />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 子商户信息（诊所） -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><School /></el-icon>
          <span>子商户信息（诊所）</span>
          <el-tooltip content="诊所在服务商处完成进件后获得的子商户号" placement="top">
            <el-icon class="info-icon"><QuestionFilled /></el-icon>
          </el-tooltip>
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="子商户 APPID" prop="sub_appid">
              <el-input v-model="configData.sub_appid" placeholder="可选，子商户APPID" clearable />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="子商户号" prop="sub_mchid">
              <el-input v-model="configData.sub_mchid" placeholder="请输入子商户号" clearable />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 安全配置 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><Lock /></el-icon>
          <span>安全配置</span>
          <el-tooltip content="从微信支付商户平台获取，用于接口签名和加密" placement="top">
            <el-icon class="info-icon"><QuestionFilled /></el-icon>
          </el-tooltip>
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="APIv3 密钥" prop="api_key_v3">
              <el-input
                v-model="configData.api_key_v3"
                :placeholder="configData.has_api_key ? '已配置（留空则不修改）' : '请输入APIv3密钥'"
                show-password
                clearable
              />
              <div v-if="configData.masked_api_key" class="field-hint">
                当前: {{ configData.masked_api_key }}
              </div>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="证书序列号" prop="serial_no">
              <el-input
                v-model="configData.serial_no"
                placeholder="请输入商户证书序列号"
                clearable
              />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="商户私钥" prop="private_key">
              <el-input
                v-model="configData.private_key"
                type="textarea"
                :rows="4"
                :placeholder="
                  configData.has_private_key
                    ? '已配置（留空则不修改）'
                    : '请粘贴PEM格式的商户私钥（-----BEGIN PRIVATE KEY-----...）'
                "
              />
              <div v-if="configData.masked_private_key" class="field-hint">
                当前: {{ configData.masked_private_key }}
              </div>
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 医保机构信息 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><FirstAidKit /></el-icon>
          <span>医保机构信息</span>
          <el-tooltip content="诊所取得医保定点资质后，由当地医保局分配" placement="top">
            <el-icon class="info-icon"><QuestionFilled /></el-icon>
          </el-tooltip>
        </div>
        <el-row :gutter="24">
          <el-col :span="8">
            <el-form-item label="定点机构编码" prop="fixmedins_code">
              <el-input v-model="configData.fixmedins_code" placeholder="如 H12345678" clearable />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="医保区划代码" prop="insuplc_admdvs">
              <el-input v-model="configData.insuplc_admdvs" placeholder="如 450100" clearable />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="医保机构号" prop="medicare_org_id">
              <el-input
                v-model="configData.medicare_org_id"
                placeholder="服务商分配的机构号"
                clearable
              />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 回调通知 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><Link /></el-icon>
          <span>回调通知</span>
        </div>
        <el-row :gutter="24">
          <el-col :span="24">
            <el-form-item label="通知 URL" prop="notify_url">
              <el-input
                v-model="configData.notify_url"
                placeholder="如 https://your-domain.com/api/medicare/notify"
                clearable
              />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 底部操作栏 -->
      <div class="form-actions">
        <el-button @click="handleReset">重置</el-button>
        <el-button type="warning" :loading="testLoading" @click="handleTest">
          <el-icon><Connection /></el-icon>
          连通性测试
        </el-button>
        <el-button type="primary" :loading="saveLoading" @click="handleSave">
          <el-icon><Check /></el-icon>
          保存配置
        </el-button>
      </div>
    </el-form>
  </div>
</template>

<script setup lang="ts">
  import { ref, onMounted, computed } from 'vue'
  import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
  import {
    Setting,
    Lock,
    OfficeBuilding,
    School,
    FirstAidKit,
    Link,
    QuestionFilled,
    Connection,
    Check,
    CreditCard
  } from '@element-plus/icons-vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    fetchGetMedicareConfig,
    fetchSaveMedicareConfig,
    fetchTestMedicareConnection
  } from '@/api/medicare'

  defineOptions({ name: 'MedicareConfig' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => {
    if (workspaceStore.current?.clinic_id) return workspaceStore.current.clinic_id
    return (
      workspaceStore.workspaces.find(
        (workspace) =>
          workspace.type === 'clinic' &&
          workspace.organization_id === workspaceStore.current?.organization_id
      )?.clinic_id ?? 0
    )
  })

  const formRef = ref<FormInstance>()
  const loading = ref(false)
  const saveLoading = ref(false)
  const testLoading = ref(false)

  const configData = ref<Record<string, any>>({
    clinic_id: 1,
    is_enabled: 0,
    sp_appid: '',
    sp_mchid: '',
    sub_appid: '',
    sub_mchid: '',
    api_key_v3: '',
    serial_no: '',
    private_key: '',
    fixmedins_code: '',
    insuplc_admdvs: '',
    medicare_org_id: '',
    notify_url: '',
    env: 'sandbox',
    has_api_key: false,
    has_private_key: false,
    masked_api_key: null,
    masked_private_key: null
  })

  const formRules: FormRules = {
    env: [{ required: true, message: '请选择环境', trigger: 'change' }]
  }

  // 加载配置
  const loadConfig = async () => {
    loading.value = true
    try {
      const res = await fetchGetMedicareConfig({ clinic_id: clinicId.value })
      if (res) {
        configData.value = { ...configData.value, ...res, api_key_v3: '', private_key: '' }
        configData.value.clinic_id = clinicId.value
      }
    } catch (error) {
      console.error('加载医保配置失败:', error)
    } finally {
      loading.value = false
    }
  }

  // 保存配置
  const handleSave = async () => {
    if (!formRef.value) return
    await formRef.value.validate(async (valid) => {
      if (!valid) return

      // 切换到生产环境时二次确认
      if (configData.value.env === 'production' && configData.value.is_enabled) {
        try {
          await ElMessageBox.confirm(
            '您即将启用正式生产环境的医保支付，请确认所有参数已填写正确！',
            '⚠️ 生产环境确认',
            { confirmButtonText: '确认启用', cancelButtonText: '取消', type: 'warning' }
          )
        } catch {
          return
        }
      }

      saveLoading.value = true
      try {
        const submitData = { ...configData.value }
        // 如果敏感字段为空，不提交（后端不覆盖）
        if (!submitData.api_key_v3) delete submitData.api_key_v3
        if (!submitData.private_key) delete submitData.private_key

        await fetchSaveMedicareConfig(submitData)
        ElMessage.success('医保配置保存成功')
        await loadConfig()
      } catch (error: any) {
        ElMessage.error(error?.response?.data?.msg || '保存失败')
      } finally {
        saveLoading.value = false
      }
    })
  }

  // 测试连通性
  const handleTest = async () => {
    testLoading.value = true
    try {
      const res = (await fetchTestMedicareConnection({ clinic_id: clinicId.value })) as any
      ElMessage.success(res?.message || '连通性测试通过')
    } catch (error: any) {
      ElMessage.error(error?.response?.data?.msg || '连通性测试失败')
    } finally {
      testLoading.value = false
    }
  }

  // 重置表单
  const handleReset = () => {
    loadConfig()
    ElMessage.info('已重置为上次保存的配置')
  }

  onMounted(() => {
    loadConfig()
  })
</script>

<style scoped lang="scss">
  .medicare-config-page {
    padding: 20px;

    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 24px;
      padding: 20px 24px;
      background: linear-gradient(135deg, #667eea0d 0%, #764ba20d 100%);
      border-radius: 12px;
      border: 1px solid var(--el-border-color-lighter);

      .header-left {
        .page-title {
          display: flex;
          align-items: center;
          gap: 8px;
          margin: 0 0 8px 0;
          font-size: 20px;
          font-weight: 600;
          color: var(--el-text-color-primary);

          .title-icon {
            color: var(--el-color-primary);
          }
        }

        .page-desc {
          margin: 0;
          font-size: 13px;
          color: var(--el-text-color-secondary);
        }
      }
    }

    .form-section {
      margin-bottom: 16px;
      padding: 20px 24px 8px;
      background: var(--el-bg-color);
      border-radius: 10px;
      border: 1px solid var(--el-border-color-lighter);
      transition: box-shadow 0.3s ease;

      &:hover {
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
      }

      .section-header {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 18px;
        font-size: 15px;
        font-weight: 600;
        color: var(--el-text-color-primary);

        .el-icon {
          color: var(--el-color-primary);
        }

        .info-icon {
          color: var(--el-text-color-secondary);
          cursor: pointer;
          font-size: 14px;
        }
      }
    }

    .field-hint {
      font-size: 12px;
      color: var(--el-text-color-placeholder);
      margin-top: 4px;
      font-family: 'Courier New', monospace;
    }

    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      padding: 20px 0;
      margin-top: 8px;
    }
  }
</style>
