<!-- 医保药品目录导入弹窗 -->
<template>
  <ElDialog
    v-model="dialogVisible"
    title="导入医保药品目录"
    width="560px"
    :close-on-click-modal="false"
    @closed="handleClosed"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div class="import-content">
        <!-- 说明区域 -->
        <ElAlert type="info" :closable="false" class="mb-4">
          <template #title>
            <div>
              <p>支持导入国家医保药品目录 Excel 文件（xlsx / xls / csv）</p>
              <p class="mt-1"
                >导入规则：按批准文号或药品名称匹配已有档案，匹配到则更新医保信息，未匹配则新建档案</p
              >
            </div>
          </template>
        </ElAlert>

        <!-- 模板下载 -->
        <div class="template-section mb-4">
          <span class="text-sm text-gray-500">第一步：</span>
          <ElButton type="primary" link @click="handleDownloadTemplate">
            <i class="i-ep-download mr-1" />
            下载导入模板
          </ElButton>
          <span class="text-xs text-gray-400 ml-2">按模板格式填写后上传</span>
        </div>

        <!-- 文件上传 -->
        <div class="upload-section">
          <span class="text-sm text-gray-500 mb-2 block">第二步：选择文件上传</span>
          <ElUpload
            ref="uploadRef"
            :auto-upload="false"
            :limit="1"
            :on-change="handleFileChange"
            :on-exceed="handleExceed"
            accept=".xlsx,.xls,.csv"
            drag
          >
            <div class="upload-area">
              <i class="i-ep-upload-filled text-4xl text-gray-300 mb-2" />
              <div class="text-sm text-gray-500"
                >将文件拖到此处，或<em class="text-primary">点击上传</em></div
              >
              <div class="text-xs text-gray-400 mt-1">仅支持 xlsx / xls / csv 格式，最大 10MB</div>
            </div>
          </ElUpload>
        </div>

        <!-- 导入结果 -->
        <div v-if="importResult" class="result-section mt-4">
          <ElAlert :type="importResult.errors?.length ? 'warning' : 'success'" :closable="false">
            <template #title>
              <div>
                <p>导入完成，共处理 {{ importResult.total }} 条数据</p>
                <div class="result-detail mt-2 text-sm">
                  <span class="text-green-600">新建 {{ importResult.created }} 条</span>
                  <ElDivider direction="vertical" />
                  <span class="text-blue-600">更新 {{ importResult.updated }} 条</span>
                  <ElDivider direction="vertical" />
                  <span class="text-gray-400">跳过 {{ importResult.skipped }} 条</span>
                </div>
                <div v-if="importResult.errors?.length" class="mt-2">
                  <p class="text-orange-500 text-xs">部分行导入失败：</p>
                  <ElScrollbar class="text-xs text-gray-500 mt-1" max-height="96px">
                    <li v-for="(err, i) in importResult.errors.slice(0, 10)" :key="i">{{ err }}</li>
                    <li v-if="importResult.errors.length > 10"
                      >...还有 {{ importResult.errors.length - 10 }} 条错误</li
                    >
                  </ElScrollbar>
                </div>
              </div>
            </template>
          </ElAlert>
        </div>
      </div></ElScrollbar
    >

    <template #footer>
      <ElButton @click="dialogVisible = false">{{ importResult ? '关闭' : '取消' }}</ElButton>
      <ElButton
        v-if="!importResult"
        type="primary"
        :loading="importing"
        :disabled="!selectedFile"
        @click="handleImport"
      >
        开始导入
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import { ElMessage, type UploadInstance, type UploadFile } from 'element-plus'
  import { fetchImportInsurance } from '@/api/medicine'

  defineOptions({ name: 'InsuranceImportDialog' })

  interface Props {
    visible: boolean
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'success'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const uploadRef = ref<UploadInstance>()
  const selectedFile = ref<File | null>(null)
  const importing = ref(false)
  const importResult = ref<any>(null)

  const handleFileChange = (file: UploadFile) => {
    selectedFile.value = file.raw || null
  }

  const handleExceed = () => {
    ElMessage.warning('只能上传一个文件，请先移除已选文件')
  }

  const handleDownloadTemplate = () => {
    // 直接用 window.open 下载模板
    const token = localStorage.getItem('token') || ''
    const baseUrl = import.meta.env.VITE_BASE_URL || ''
    window.open(`${baseUrl}/api/medicines/insurance-template?token=${token}`, '_blank')
  }

  const handleImport = async () => {
    if (!selectedFile.value) {
      ElMessage.warning('请先选择文件')
      return
    }

    importing.value = true
    try {
      const res: any = await fetchImportInsurance(selectedFile.value)
      importResult.value = res
      ElMessage.success('导入完成')
      emit('success')
    } catch (error: any) {
      ElMessage.error(error?.response?.data?.msg || '导入失败')
    } finally {
      importing.value = false
    }
  }

  const handleClosed = () => {
    selectedFile.value = null
    importResult.value = null
    uploadRef.value?.clearFiles()
  }
</script>

<style scoped lang="scss">
  .import-content {
    .template-section {
      display: flex;
      align-items: center;
    }

    .upload-area {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .result-detail {
      display: flex;
      align-items: center;
    }
  }
</style>
