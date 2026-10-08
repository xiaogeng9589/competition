<template>
  <ElDialog
    v-model="visible"
    title="营业执照录入与审核"
    width="min(560px, 94vw)"
    :close-on-click-modal="!busy"
    :show-close="!busy"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div v-loading="loading">
        <ElAlert v-if="loadError" title="营业执照加载失败" type="error" :closable="false"
          ><ElButton link type="primary" @click="load">重试</ElButton></ElAlert
        >
        <ElForm v-else-if="detail" label-width="100px" :disabled="busy">
          <ElFormItem label="诊所">{{ detail.name }}</ElFormItem>
          <ElFormItem label="审核状态"
            ><ElTag
              :type="
                detail.audit_status === 2
                  ? 'success'
                  : detail.audit_status === 3
                    ? 'danger'
                    : 'warning'
              "
              >{{
                detail.audit_status === 2
                  ? '审核通过'
                  : detail.audit_status === 3
                    ? '审核未通过'
                    : '待审核'
              }}</ElTag
            ></ElFormItem
          >
          <ElFormItem label="营业执照号" required
            ><ElInput v-model="form.license" maxlength="50"
          /></ElFormItem>
          <ElFormItem label="营业执照" required>
            <div>
              <ElUpload
                action="#"
                :show-file-list="false"
                accept=".jpg,.jpeg,.png,.bmp"
                :before-upload="beforeUpload"
                :http-request="upload"
                :disabled="busy"
              >
                <img
                  v-if="form.license_image"
                  :src="form.license_image"
                  class="credential-image"
                  alt="营业执照"
                />
                <ElButton v-else>上传营业执照</ElButton>
              </ElUpload>
              <p class="upload-hint">点击上传或更换，支持 JPG、PNG、BMP，单张不超过 10MB。</p>
            </div>
          </ElFormItem>
          <ElFormItem label="审核意见"
            ><ElInput
              v-model="remark"
              type="textarea"
              :rows="2"
              maxlength="500"
              placeholder="驳回时必填"
          /></ElFormItem>
          <ElFormItem v-if="detail.audit_user_name" label="审核人"
            >{{ detail.audit_user_name }} {{ detail.audit_time }}</ElFormItem
          >
          <p v-if="changed" class="upload-hint">保存新资料后才能审核。</p>
        </ElForm>
      </div></ElScrollbar
    >
    <template #footer>
      <ElButton :disabled="busy" @click="visible = false">关闭</ElButton>
      <ElButton :disabled="busy || !detail" @click="save">保存资料</ElButton>
      <ElButton type="danger" :disabled="busy || !detail || changed" @click="review('reject')"
        >驳回</ElButton
      >
      <ElButton type="primary" :disabled="busy || !detail || changed" @click="review('approve')"
        >审核通过</ElButton
      >
    </template>
  </ElDialog>
</template>
<script setup lang="ts">
  import { computed, reactive, ref } from 'vue'
  import { ElMessage, type UploadRawFile, type UploadRequestOptions } from 'element-plus'
  import {
    fetchClinicCredential,
    saveClinicCredential,
    uploadClinicCredential,
    reviewClinicCredential,
    type ClinicCredential
  } from '@/api/clinic-credentials'
  const visible = ref(false)
  const organizationId = ref(0)
  const detail = ref<ClinicCredential | null>(null)
  const loading = ref(false)
  const loadError = ref(false)
  const saving = ref(false)
  const uploading = ref(false)
  const busy = computed(() => loading.value || saving.value || uploading.value)
  const form = reactive({ license: '', license_image: '' })
  const remark = ref('')
  const changed = computed(
    () =>
      form.license !== (detail.value?.license || '') ||
      form.license_image !== (detail.value?.license_image || '')
  )
  const setDetail = (data: ClinicCredential) => {
    detail.value = data
    Object.assign(form, { license: data.license || '', license_image: data.license_image || '' })
    remark.value = data.audit_remark || ''
  }
  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      setDetail(await fetchClinicCredential(organizationId.value))
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  const open = async (id: number) => {
    organizationId.value = id
    detail.value = null
    visible.value = true
    await load()
  }
  const beforeUpload = (file: UploadRawFile) => {
    if (
      !['image/jpeg', 'image/png', 'image/bmp', 'image/x-ms-bmp'].includes(file.type) ||
      file.size > 10 * 1024 * 1024
    ) {
      ElMessage.warning('请选择不超过 10MB 的 JPG、PNG 或 BMP 图片')
      return false
    }
    return true
  }
  const upload = async (options: UploadRequestOptions) => {
    uploading.value = true
    try {
      const data = new FormData()
      data.append('file', options.file)
      const result = await uploadClinicCredential(organizationId.value, data)
      form.license_image = result.url
      options.onSuccess(result)
    } catch (error) {
      options.onError(error as Parameters<UploadRequestOptions['onError']>[0])
    } finally {
      uploading.value = false
    }
  }
  const save = async () => {
    if (!form.license.trim() || !form.license_image)
      return ElMessage.warning('请填写营业执照号并上传图片')
    saving.value = true
    try {
      setDetail(
        await saveClinicCredential(organizationId.value, { ...form, license: form.license.trim() })
      )
      ElMessage.success('资料已保存')
    } finally {
      saving.value = false
    }
  }
  const review = async (action: 'approve' | 'reject') => {
    if (action === 'reject' && !remark.value.trim()) return ElMessage.warning('请填写驳回原因')
    saving.value = true
    try {
      setDetail(await reviewClinicCredential(organizationId.value, action, remark.value.trim()))
      ElMessage.success('审核已完成')
    } finally {
      saving.value = false
    }
  }
  defineExpose({ open })
</script>
<style scoped lang="scss">
  .credential-image {
    display: block;
    width: 180px;
    height: 230px;
    object-fit: contain;
  }
  .upload-hint {
    margin: 8px 0 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    line-height: 20px;
  }
</style>
