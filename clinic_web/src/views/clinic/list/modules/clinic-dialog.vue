<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新增诊所' : dialogType === 'edit' ? '编辑诊所' : '诊所详情'"
    width="800px"
    align-center
    :close-on-click-modal="false"
    class="clinic-dialog"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm
        ref="formRef"
        :model="formData"
        :rules="rules"
        label-width="120px"
        :disabled="dialogType === 'view'"
      >
        <ElTabs v-model="activeTab" class="custom-tabs">
          <!-- 基础信息 -->
          <ElTabPane label="基础信息" name="basic">
            <ElRow :gutter="20">
              <ElCol :span="12">
                <ElFormItem label="诊所名称" prop="name">
                  <ElInput v-model="formData.name" placeholder="请输入诊所名称" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="诊所简称" prop="short_name">
                  <ElInput v-model="formData.short_name" placeholder="请输入诊所简称" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="诊所类型" prop="clinic_type">
                  <ElSelect v-model="formData.clinic_type" placeholder="请选择类型" class="w-full">
                    <ElOption :value="1" label="综合诊所" />
                    <ElOption :value="2" label="中医诊所" />
                    <ElOption :value="3" label="中西医结合" />
                    <ElOption :value="4" label="口腔诊所" />
                    <ElOption :value="5" label="美容诊所" />
                    <ElOption :value="6" label="社区卫生服务站" />
                    <ElOption :value="7" label="其他" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="机构性质" prop="nature">
                  <ElSelect v-model="formData.nature" placeholder="请选择性质" class="w-full">
                    <ElOption :value="1" label="公立" />
                    <ElOption :value="2" label="民营" />
                    <ElOption :value="3" label="中外合资" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="诊所等级" prop="clinic_level">
                  <ElSelect
                    v-model="formData.clinic_level"
                    placeholder="请选择等级"
                    clearable
                    class="w-full"
                  >
                    <ElOption :value="1" label="一级" />
                    <ElOption :value="2" label="二级" />
                    <ElOption :value="3" label="未定级" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="成立日期" prop="founded_date">
                  <ElDatePicker
                    v-model="formData.founded_date"
                    type="date"
                    placeholder="选择成立日期"
                    value-format="YYYY-MM-DD"
                    class="w-full"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="诊所Logo" prop="logo">
                  <ElUpload
                    class="image-uploader"
                    action="#"
                    accept=".jpg,.jpeg,.png"
                    :show-file-list="false"
                    :before-upload="beforeImageUpload"
                    :http-request="(opts) => customUpload(opts, 'logo')"
                  >
                    <img v-if="formData.logo" :src="formData.logo" class="uploaded-image" />
                    <ElIcon v-else class="uploader-icon"><Plus /></ElIcon>
                  </ElUpload>
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="诊所简介" prop="description">
                  <ElInput
                    v-model="formData.description"
                    type="textarea"
                    :rows="3"
                    placeholder="请输入诊所简介"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="状态" prop="status">
                  <ElSwitch v-model="formData.status" :active-value="1" :inactive-value="0" />
                </ElFormItem>
              </ElCol>
            </ElRow>
          </ElTabPane>

          <!-- 联系信息 -->
          <ElTabPane label="联系信息" name="contact">
            <ElRow :gutter="20">
              <ElCol :span="8">
                <ElFormItem label="省份" prop="province">
                  <ElInput v-model="formData.province" placeholder="请输入省份" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="城市" prop="city">
                  <ElInput v-model="formData.city" placeholder="请输入城市" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="区县" prop="district">
                  <ElInput v-model="formData.district" placeholder="请输入区/县" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="详细地址" prop="address">
                  <ElInput v-model="formData.address" placeholder="请输入详细地址" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="经度" prop="longitude">
                  <ElInputNumber
                    v-model="formData.longitude"
                    :precision="7"
                    :step="0.0000001"
                    placeholder="经度"
                    class="w-full"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="纬度" prop="latitude">
                  <ElInputNumber
                    v-model="formData.latitude"
                    :precision="7"
                    :step="0.0000001"
                    placeholder="纬度"
                    class="w-full"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="联系电话" prop="phone">
                  <ElInput v-model="formData.phone" placeholder="请输入联系电话" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="急诊电话" prop="emergency_phone">
                  <ElInput v-model="formData.emergency_phone" placeholder="请输入急诊电话" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="电子邮箱" prop="email">
                  <ElInput v-model="formData.email" placeholder="请输入电子邮箱" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="官方网站" prop="website">
                  <ElInput v-model="formData.website" placeholder="请输入官方网站URL" />
                </ElFormItem>
              </ElCol>
            </ElRow>
          </ElTabPane>

          <!-- 营业与负责人 -->
          <ElTabPane label="营业与负责人" name="business">
            <ElRow :gutter="20">
              <ElCol :span="12">
                <ElFormItem label="经营面积(㎡)" prop="area">
                  <ElInputNumber
                    v-model="formData.area"
                    :min="0"
                    :precision="2"
                    placeholder="如 100"
                    class="w-full"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="床位数" prop="bed_count">
                  <ElInputNumber
                    v-model="formData.bed_count"
                    :min="0"
                    placeholder="如 10"
                    class="w-full"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="经营范围" prop="scope">
                  <ElInput
                    v-model="formData.scope"
                    type="textarea"
                    :rows="3"
                    placeholder="请输入经营范围"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="24">
                <ElFormItem label="营业时间" prop="hours">
                  <div class="hours-selector">
                    <div class="week-range">
                      <ElSelect v-model="weekStart" placeholder="开始" class="week-select">
                        <ElOption
                          v-for="item in weekOptions"
                          :key="item.value"
                          :label="item.label"
                          :value="item.value"
                        />
                      </ElSelect>
                      <span class="separator">至</span>
                      <ElSelect v-model="weekEnd" placeholder="结束" class="week-select">
                        <ElOption
                          v-for="item in weekOptions"
                          :key="item.value"
                          :label="item.label"
                          :value="item.value"
                        />
                      </ElSelect>
                    </div>
                    <ElTimePicker
                      v-model="timeRange"
                      is-range
                      range-separator="-"
                      start-placeholder="开始时间"
                      end-placeholder="结束时间"
                      format="HH:mm"
                      value-format="HH:mm"
                      class="time-picker"
                    />
                  </div>
                </ElFormItem>
              </ElCol>
              <ElDivider>负责人信息</ElDivider>
              <ElCol :span="12">
                <ElFormItem label="负责人账号" prop="principal_id">
                  <ElSelect
                    v-model="formData.principal_id"
                    placeholder="可绑定系统用户"
                    clearable
                    filterable
                    class="w-full"
                  >
                    <ElOption
                      v-for="item in principalList"
                      :key="item.id"
                      :label="`${item.real_name || item.username}`"
                      :value="item.id"
                    />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="负责人姓名" prop="principal_name">
                  <ElInput v-model="formData.principal_name" placeholder="请输入负责人姓名" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="负责人手机号" prop="principal_phone">
                  <ElInput v-model="formData.principal_phone" placeholder="请输入负责人手机号" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="负责人身份证" prop="principal_id_card">
                  <ElInput
                    v-model="formData.principal_id_card"
                    placeholder="请输入负责人身份证号"
                  />
                </ElFormItem>
              </ElCol>
            </ElRow>
          </ElTabPane>

          <!-- 资质证照 -->
          <ElTabPane label="资质证照" name="license">
            <ElScrollbar
              class="license-scroll app-scrollbar"
              view-style="display: block"
              max-height="500px"
            >
              <ElRow :gutter="20">
                <ElCol :span="24">
                  <ElFormItem label="统一社会信用" prop="unified_social_credit_code">
                    <ElInput
                      v-model="formData.unified_social_credit_code"
                      placeholder="统一社会信用代码"
                    />
                  </ElFormItem>
                </ElCol>

                <ElDivider>
                  <span>营业执照</span>
                  <ElButton
                    v-if="formData.license_image"
                    type="primary"
                    size="small"
                    :loading="ocrLoading"
                    style="margin-left: 12px"
                    @click="handleOcrRecognize"
                  >
                    <ElIcon style="margin-right: 4px"><Search /></ElIcon>
                    {{ ocrLoading ? '识别中...' : '智能识别' }}
                  </ElButton>
                </ElDivider>
                <ElCol :span="12">
                  <ElFormItem label="营业执照号" prop="license">
                    <ElInput v-model="formData.license" placeholder="请输入营业执照号" />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="12">
                  <ElFormItem label="到期日期" prop="license_expire_date">
                    <ElDatePicker
                      v-model="formData.license_expire_date"
                      type="date"
                      placeholder="营业执照到期日"
                      value-format="YYYY-MM-DD"
                      class="w-full"
                    />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="24">
                  <ElFormItem label="营业执照照片" prop="license_image">
                    <ElUpload
                      class="image-uploader"
                      action="#"
                      accept=".jpg,.jpeg,.png"
                      :show-file-list="false"
                      :before-upload="beforeImageUpload"
                      :http-request="(opts) => customUpload(opts, 'license_image')"
                    >
                      <img
                        v-if="formData.license_image"
                        :src="formData.license_image"
                        class="uploaded-image"
                      />
                      <ElIcon v-else class="uploader-icon"><Plus /></ElIcon>
                    </ElUpload>
                  </ElFormItem>
                </ElCol>

                <ElDivider>医疗机构执业许可</ElDivider>
                <ElCol :span="12">
                  <ElFormItem label="执业许可证号" prop="medical_license_no">
                    <ElInput
                      v-model="formData.medical_license_no"
                      placeholder="医疗机构执业许可证号"
                    />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="12">
                  <ElFormItem label="到期日期" prop="medical_license_expire_date">
                    <ElDatePicker
                      v-model="formData.medical_license_expire_date"
                      type="date"
                      placeholder="有效期至"
                      value-format="YYYY-MM-DD"
                      class="w-full"
                    />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="12">
                  <ElFormItem label="医疗机构代码" prop="medical_institution_code">
                    <ElInput
                      v-model="formData.medical_institution_code"
                      placeholder="医疗机构代码"
                    />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="24">
                  <ElFormItem label="执业许可照片" prop="medical_license_image">
                    <ElUpload
                      class="image-uploader"
                      action="#"
                      accept=".jpg,.jpeg,.png"
                      :show-file-list="false"
                      :before-upload="beforeImageUpload"
                      :http-request="(opts) => customUpload(opts, 'medical_license_image')"
                    >
                      <img
                        v-if="formData.medical_license_image"
                        :src="formData.medical_license_image"
                        class="uploaded-image"
                      />
                      <ElIcon v-else class="uploader-icon"><Plus /></ElIcon>
                    </ElUpload>
                  </ElFormItem>
                </ElCol>

                <ElDivider>其他许可</ElDivider>
                <ElCol :span="12">
                  <ElFormItem label="税务登记号" prop="tax_registration_no">
                    <ElInput v-model="formData.tax_registration_no" placeholder="税务登记号" />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="12">
                  <ElFormItem label="卫生许可证号" prop="health_permit_no">
                    <ElInput v-model="formData.health_permit_no" placeholder="卫生许可证号" />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="24">
                  <ElFormItem label="卫生许可照片" prop="health_permit_image">
                    <ElUpload
                      class="image-uploader"
                      action="#"
                      accept=".jpg,.jpeg,.png"
                      :show-file-list="false"
                      :before-upload="beforeImageUpload"
                      :http-request="(opts) => customUpload(opts, 'health_permit_image')"
                    >
                      <img
                        v-if="formData.health_permit_image"
                        :src="formData.health_permit_image"
                        class="uploaded-image"
                      />
                      <ElIcon v-else class="uploader-icon"><Plus /></ElIcon>
                    </ElUpload>
                  </ElFormItem>
                </ElCol>
                <ElCol :span="12">
                  <ElFormItem label="放射许可证号" prop="radiation_permit_no">
                    <ElInput
                      v-model="formData.radiation_permit_no"
                      placeholder="放射诊疗许可证号"
                    />
                  </ElFormItem>
                </ElCol>
                <ElCol :span="24">
                  <ElFormItem label="放射许可照片" prop="radiation_permit_image">
                    <ElUpload
                      class="image-uploader"
                      action="#"
                      accept=".jpg,.jpeg,.png"
                      :show-file-list="false"
                      :before-upload="beforeImageUpload"
                      :http-request="(opts) => customUpload(opts, 'radiation_permit_image')"
                    >
                      <img
                        v-if="formData.radiation_permit_image"
                        :src="formData.radiation_permit_image"
                        class="uploaded-image"
                      />
                      <ElIcon v-else class="uploader-icon"><Plus /></ElIcon>
                    </ElUpload>
                  </ElFormItem>
                </ElCol>
              </ElRow>
            </ElScrollbar>
          </ElTabPane>
        </ElTabs> </ElForm
    ></ElScrollbar>
    <template #footer v-if="dialogType !== 'view'">
      <div class="dialog-footer">
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="handleSubmit">保存</ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick, onMounted } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules, UploadRequestOptions } from 'element-plus'
  import { Plus, Search } from '@element-plus/icons-vue'
  import { fetchAddClinic, fetchUpdateClinic } from '@/api/clinic'
  import { fetchGetUserList } from '@/api/system-manage'
  import { fetchUploadImage } from '@/api/system'
  import Tesseract from 'tesseract.js'

  interface Props {
    visible: boolean
    type: string
    clinicData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const activeTab = ref('basic')

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)
  const formRef = ref<FormInstance>()
  const principalList = ref<Array<{ id: number; real_name: string; username: string }>>([])
  const ocrLoading = ref(false)

  // OCR 智能识别营业执照
  const handleOcrRecognize = async () => {
    if (!formData.license_image) {
      ElMessage.warning('请先上传营业执照照片')
      return
    }
    ocrLoading.value = true
    try {
      const { data } = await Tesseract.recognize(formData.license_image, 'chi_sim+eng', {
        logger: (m: any) => {
          if (m.status === 'recognizing text') {
            console.log(`OCR 进度: ${Math.round(m.progress * 100)}%`)
          }
        }
      })
      const text = data.text
      console.log('OCR 识别结果:', text)
      parseOcrResult(text)
      ElMessage.success('识别完成，已自动填入可识别的字段')
    } catch (err: any) {
      console.error('OCR 识别失败:', err)
      ElMessage.error('识别失败，请手动填写')
    } finally {
      ocrLoading.value = false
    }
  }

  // 解析OCR结果并填充表单
  const parseOcrResult = (text: string) => {
    // 去掉多余空格和换行，统一处理
    const lines = text
      .split('\n')
      .map((l) => l.trim())
      .filter(Boolean)
    const fullText = lines.join(' ')

    // 统一社会信用代码 (18位字母数字)
    const creditCodeMatch = fullText.match(/[0-9A-Z]{18}/)
    if (creditCodeMatch) {
      formData.unified_social_credit_code = creditCodeMatch[0]
      formData.license = creditCodeMatch[0]
    }

    // 名称
    const nameMatch = fullText.match(/名[\s]*称[:\s：]*([^\s]+)/)
    if (nameMatch) {
      formData.name = nameMatch[1].replace(/[()（）]/g, '')
    }

    // 类型
    const typeMatch = fullText.match(/类[\s]*型[:\s：]*([^\s]+)/)
    if (typeMatch) {
      const typeText = typeMatch[1]
      if (typeText.includes('个体')) formData.nature = 2
    }

    // 住所/地址
    const addressMatch = fullText.match(/住[\s]*所[:\s：]*(.+?)(?:法|负|成|注|经|营)/)
    if (addressMatch) {
      formData.address = addressMatch[1].trim()
    }

    // 法定代表人/负责人
    const personMatch = fullText.match(/(?:法定代表人|负责人|经营者)[:\s：]*([\u4e00-\u9fa5]{2,4})/)
    if (personMatch) {
      formData.principal_name = personMatch[1]
    }

    // 成立日期
    const dateMatch = fullText.match(/成立日期[:\s：]*(\d{4})[年-](\d{1,2})[月-](\d{1,2})/)
    if (dateMatch) {
      formData.founded_date = `${dateMatch[1]}-${dateMatch[2].padStart(2, '0')}-${dateMatch[3].padStart(2, '0')}`
    }

    // 营业期限/有效期
    const expireMatch = fullText.match(
      /(?:营业期限|有效期)[^\d]*(\d{4})[年-](\d{1,2})[月-](\d{1,2})[^到至]*(\d{4})[年-](\d{1,2})[月-](\d{1,2})/
    )
    if (expireMatch) {
      formData.license_expire_date = `${expireMatch[4]}-${expireMatch[5].padStart(2, '0')}-${expireMatch[6].padStart(2, '0')}`
    }

    // 经营范围
    const scopeMatch = fullText.match(/经营范围[:\s：]*(.+?)(?:住|注|登|$)/)
    if (scopeMatch) {
      formData.scope = scopeMatch[1].trim()
    }
  }

  // 图片上传前校验
  const beforeImageUpload = (file: any) => {
    const isValidFormat =
      file.type === 'image/jpeg' || file.type === 'image/png' || file.type === 'image/jpg'
    const isLt5M = file.size / 1024 / 1024 < 5

    if (!isValidFormat) {
      ElMessage.error('上传图片格式只能是 JPG 或 PNG!')
    }
    if (!isLt5M) {
      ElMessage.error('上传图片大小不能超过 5MB!')
    }
    return isValidFormat && isLt5M
  }

  // 自定义图片上传
  const customUpload = async (options: UploadRequestOptions, field: keyof typeof formData) => {
    try {
      const fd = new FormData()
      fd.append('file', options.file)
      const res: any = await fetchUploadImage(fd)
      ;(formData as any)[field] = res?.url || res?.data?.url || res
      ElMessage.success('上传成功')
    } catch (err: any) {
      ElMessage.error(err.message || '上传失败')
      options.onError(err)
    }
  }

  const formData = reactive({
    name: '',
    short_name: '',
    clinic_type: 1,
    clinic_level: undefined as number | undefined,
    nature: 2,
    founded_date: '',
    province: '',
    city: '',
    district: '',
    address: '',
    longitude: undefined as number | undefined,
    latitude: undefined as number | undefined,
    phone: '',
    emergency_phone: '',
    email: '',
    website: '',
    principal_id: undefined as number | undefined,
    principal_name: '',
    principal_phone: '',
    principal_id_card: '',
    bed_count: undefined as number | undefined,
    area: undefined as number | undefined,
    scope: '',
    description: '',
    logo: '',
    hours: '',
    license: '',
    license_image: '',
    license_expire_date: '',
    medical_license_no: '',
    medical_license_image: '',
    medical_license_expire_date: '',
    medical_institution_code: '',
    unified_social_credit_code: '',
    tax_registration_no: '',
    health_permit_no: '',
    health_permit_image: '',
    radiation_permit_no: '',
    radiation_permit_image: '',
    status: 1
  })

  // 营业时间相关
  const weekStart = ref('周一')
  const weekEnd = ref('周五')
  const timeRange = ref<[string, string]>(['08:00', '20:00'])

  const weekOptions = [
    { label: '周一', value: '周一' },
    { label: '周二', value: '周二' },
    { label: '周三', value: '周三' },
    { label: '周四', value: '周四' },
    { label: '周五', value: '周五' },
    { label: '周六', value: '周六' },
    { label: '周日', value: '周日' }
  ]

  // 组合营业时间字符串
  const composeHours = () => {
    if (weekStart.value && weekEnd.value && timeRange.value && timeRange.value.length === 2) {
      const startTime = timeRange.value[0] || '08:00'
      const endTime = timeRange.value[1] || '20:00'
      formData.hours = `${weekStart.value}至${weekEnd.value} ${startTime}-${endTime}`
    }
  }

  // 解析营业时间字符串
  const parseHours = (hours: string) => {
    if (!hours) {
      weekStart.value = '周一'
      weekEnd.value = '周五'
      timeRange.value = ['08:00', '20:00']
      return
    }

    const match = hours.match(
      /(周[一二三四五六日])至(周[一二三四五六日])\s*(\d{2}:\d{2})-(\d{2}:\d{2})/
    )
    if (match) {
      weekStart.value = match[1]
      weekEnd.value = match[2]
      timeRange.value = [match[3], match[4]]
    }
  }

  // 监听时间变化
  watch(
    [weekStart, weekEnd, timeRange],
    () => {
      composeHours()
    },
    { deep: true }
  )

  const rules: FormRules = {
    name: [{ required: true, message: '请输入诊所名称', trigger: 'blur' }],
    phone: [
      { required: true, message: '请输入联系电话', trigger: 'blur' },
      {
        pattern: /^1[3-9]\d{9}$|^0\d{2,3}-?\d{7,8}$/,
        message: '请输入正确的电话号码',
        trigger: 'blur'
      }
    ]
  }

  // 获取负责人列表
  const getPrincipalList = async () => {
    try {
      const res = await fetchGetUserList({ size: 100 })
      principalList.value = res?.list || []
    } catch (error) {
      console.error('获取负责人列表失败:', error)
    }
  }

  onMounted(() => {
    getPrincipalList()
  })

  watch(
    () => [props.visible, props.type, props.clinicData],
    ([visible]) => {
      if (visible) {
        activeTab.value = 'basic'
        const isEdit = props.type !== 'add' && props.clinicData
        // 遍历formData的所有key进行赋值
        Object.keys(formData).forEach((key) => {
          if (key === 'status') {
            formData[key] = isEdit ? (props.clinicData?.[key] ?? 1) : 1
          } else if (key === 'clinic_type') {
            formData['clinic_type'] = isEdit ? (props.clinicData?.['clinic_type'] ?? 1) : 1
          } else if (key === 'nature') {
            formData['nature'] = isEdit ? (props.clinicData?.['nature'] ?? 2) : 2
          } else {
            ;(formData as any)[key] = isEdit
              ? (props.clinicData?.[key] ??
                (typeof (formData as any)[key] === 'number' ? undefined : ''))
              : typeof (formData as any)[key] === 'number'
                ? undefined
                : ''
          }
        })

        if (isEdit && props.clinicData?.hours) {
          parseHours(props.clinicData.hours)
        } else {
          parseHours('')
        }

        nextTick(() => formRef.value?.clearValidate())
      }
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate(async (valid) => {
      if (valid) {
        try {
          const submitData = { ...formData }
          // 移除未填写的可选数字字段如果是 undefined
          if (submitData.principal_id === undefined) delete submitData.principal_id
          if (submitData.clinic_level === undefined) delete submitData.clinic_level
          if (submitData.longitude === undefined) delete submitData.longitude
          if (submitData.latitude === undefined) delete submitData.latitude
          if (submitData.bed_count === undefined) delete submitData.bed_count
          if (submitData.area === undefined) delete submitData.area

          if (dialogType.value === 'add') {
            await fetchAddClinic(submitData)
            ElMessage.success('新增成功')
          } else {
            const clinicId = props.clinicData?.id
            if (!clinicId) {
              ElMessage.error('诊所ID不存在')
              return
            }
            await fetchUpdateClinic(clinicId, submitData)
            ElMessage.success('更新成功')
          }

          dialogVisible.value = false
          emit('submit')
        } catch (error: any) {
          console.error('提交失败:', error)
          const errorMsg = error?.response?.data?.message || error?.message || '操作失败'
          ElMessage.error(errorMsg)
        }
      } else {
        ElMessage.warning('请检查必填项是否填写正确')
      }
    })
  }
</script>

<style scoped lang="scss">
  .clinic-dialog {
    :deep(.el-dialog__body) {
      padding-top: 10px;
      padding-bottom: 10px;
    }
  }
  .custom-tabs {
    margin-bottom: 20px;
  }
  .license-scroll {
    max-height: 500px;
    overflow: hidden;
    padding-right: 8px;
  }
  .w-full {
    width: 100%;
  }
  .hours-selector {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;

    .week-range {
      display: flex;
      align-items: center;
      gap: 8px;

      .week-select {
        width: 100px;
        flex-shrink: 0;
      }

      .separator {
        color: #606266;
        font-size: 14px;
        flex-shrink: 0;
        padding: 0 4px;
      }
    }

    .time-picker {
      width: 100%;
      max-width: 280px;
    }
  }
  .dialog-footer {
    text-align: right;
    padding-top: 10px;
  }

  .image-uploader {
    :deep(.el-upload) {
      border: 1px dashed var(--el-border-color);
      border-radius: 6px;
      cursor: pointer;
      position: relative;
      overflow: hidden;
      transition: var(--el-transition-duration-fast);
      width: 120px;
      height: 120px;
      display: flex;
      justify-content: center;
      align-items: center;

      &:hover {
        border-color: var(--el-color-primary);
      }
    }
  }

  .uploaded-image {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  .uploader-icon {
    font-size: 28px;
    color: #8c939d;
    text-align: center;
  }
</style>
