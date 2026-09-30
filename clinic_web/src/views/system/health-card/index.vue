<template>
  <div class="health-card-config-page">
    <!-- 页头 -->
    <div class="page-header">
      <div class="header-left">
        <h2 class="page-title">
          <el-icon class="title-icon"><Postcard /></el-icon>
          电子就诊卡配置
        </h2>
        <p class="page-desc"
          >配置微信电子健康卡鉴权和解析所需参数，启用后支持前台扫码一键建档与接诊。</p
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
            <el-form-item label="启用扫码接诊">
              <el-switch
                v-model="configData.is_enabled"
                :active-value="true"
                :inactive-value="false"
                active-text="启用"
                inactive-text="关闭"
              />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 网关机构信息 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><OfficeBuilding /></el-icon>
          <span>开放平台参数</span>
          <el-tooltip content="由当地卫健委健康卡平台或腾讯医疗中心分配" placement="top">
            <el-icon class="info-icon"><QuestionFilled /></el-icon>
          </el-tooltip>
        </div>
        <el-row :gutter="24">
          <el-col :span="8">
            <el-form-item label="开放平台 APPID" prop="app_id">
              <el-input v-model="configData.app_id" placeholder="如 wx1234..." clearable />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="应用密钥 Secret" prop="app_secret">
              <el-input
                v-model="configData.app_secret"
                placeholder="平台鉴权Secret"
                show-password
                clearable
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="机构编码" prop="hospital_code">
              <el-input v-model="configData.hospital_code" placeholder="如 450100xxx" clearable />
            </el-form-item>
          </el-col>
        </el-row>
      </div>

      <!-- 安全配置 -->
      <div class="form-section">
        <div class="section-header">
          <el-icon><Lock /></el-icon>
          <span>签名证书设置</span>
        </div>
        <el-row :gutter="24">
          <el-col :span="12">
            <el-form-item label="商户公钥" prop="public_key">
              <el-input
                v-model="configData.public_key"
                type="textarea"
                :rows="4"
                placeholder="请粘贴公钥内容"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="商户私钥" prop="private_key">
              <el-input
                v-model="configData.private_key"
                type="textarea"
                :rows="4"
                placeholder="请粘贴私钥内容"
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
  import { computed, ref, onMounted } from 'vue'
  import { ElMessage, type FormInstance } from 'element-plus'
  import {
    Setting,
    Lock,
    OfficeBuilding,
    QuestionFilled,
    Connection,
    Check,
    Postcard
  } from '@element-plus/icons-vue'
  import {
    fetchGetHealthCardConfig,
    fetchSaveHealthCardConfig,
    fetchTestHealthCardConnection
  } from '@/api/health-card'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'HealthCardConfig' })

  const formRef = ref<FormInstance>()
  const loading = ref(false)
  const saveLoading = ref(false)
  const testLoading = ref(false)
  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(
    () =>
      workspaceStore.workspaces.find(
        (workspace) =>
          workspace.type === 'clinic' &&
          workspace.organization_id === workspaceStore.current?.organization_id
      )?.clinic_id ?? null
  )

  const requireClinicId = (): number | null => {
    if (clinicId.value) return clinicId.value
    ElMessage.error('当前总部尚未配置可管理的诊所，无法维护电子就诊卡配置')
    return null
  }

  const configData = ref<Record<string, any>>({
    is_enabled: false,
    app_id: '',
    app_secret: '',
    hospital_code: '',
    public_key: '',
    private_key: ''
  })

  // 加载配置
  const loadConfig = async () => {
    const targetClinicId = requireClinicId()
    if (!targetClinicId) return
    loading.value = true
    try {
      const res: any = await fetchGetHealthCardConfig({ clinic_id: targetClinicId })
      if (res) {
        configData.value = { ...configData.value, ...res, app_secret: '', private_key: '' }
      }
    } catch (error) {
      console.error('加载电子就诊卡配置失败:', error)
    } finally {
      loading.value = false
    }
  }

  // 保存配置
  const handleSave = async () => {
    if (!formRef.value) return
    const targetClinicId = requireClinicId()
    if (!targetClinicId) return
    saveLoading.value = true
    try {
      const submitData: Record<string, any> = {
        ...configData.value,
        clinic_id: targetClinicId
      }
      // 如果敏感字段为空，不提交（后端不覆盖）
      if (!submitData.app_secret) delete submitData.app_secret
      if (!submitData.private_key) delete submitData.private_key

      await fetchSaveHealthCardConfig(submitData)
      ElMessage.success('电子就诊卡配置保存成功')
      await loadConfig()
    } catch (error: any) {
      ElMessage.error(error?.response?.data?.msg || '保存失败')
    } finally {
      saveLoading.value = false
    }
  }

  // 测试连通性
  const handleTest = async () => {
    const targetClinicId = requireClinicId()
    if (!targetClinicId) return
    testLoading.value = true
    try {
      const res = (await fetchTestHealthCardConnection({ clinic_id: targetClinicId })) as any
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
  .health-card-config-page {
    padding: 20px;

    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 24px;
      padding: 20px 24px;
      background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%);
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

    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      padding: 20px 0;
      margin-top: 8px;
    }
  }
</style>
