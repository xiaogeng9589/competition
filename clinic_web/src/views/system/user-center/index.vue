<template>
  <div class="personal-center" v-loading="loading">
    <ElResult v-if="loadFailed" icon="error" title="个人资料加载失败"
      ><template #extra><ElButton @click="loadUserInfo">重新加载</ElButton></template></ElResult
    >
    <template v-else>
      <section class="identity-card">
        <div class="avatar-editor">
          <ElAvatar :size="76" :src="userInfo.avatar || ''">{{ displayName.slice(0, 1) }}</ElAvatar>
          <ElButton
            text
            type="primary"
            size="small"
            :loading="avatarSaving"
            :disabled="!userInfo.id"
            @click="avatarInput?.click()"
            >更换头像</ElButton
          >
          <input
            ref="avatarInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            hidden
            @change="saveAvatar"
          />
        </div>
        <div class="identity-text"
          ><h1
            >{{ displayName }} <ElTag>{{ roleLabel }}</ElTag></h1
          ><p>{{ userInfo.clinic?.name || userInfo.current_workspace?.name || '个人账号' }}</p
          ><span
            >{{ userInfo.username || '—' }} ·
            {{ userInfo.department?.name || '暂未分配科室' }}</span
          ></div
        >
        <ElButton type="primary" @click="openEdit" :disabled="!userInfo.id">编辑资料</ElButton>
      </section>
      <div class="profile-grid">
        <section class="profile-panel art-card-sm">
          <h3><ArtSvgIcon icon="ri:contacts-line" />个人资料</h3>
          <dl class="info-grid"
            ><div
              ><dt>姓名</dt><dd>{{ userInfo.real_name || '未填写' }}</dd></div
            ><div
              ><dt>性别</dt><dd>{{ genderLabel }}</dd></div
            ><div
              ><dt>手机号</dt><dd>{{ userInfo.phone || '未填写' }}</dd></div
            ><div
              ><dt>登录账号</dt><dd>{{ userInfo.username || '—' }}</dd></div
            ><div
              ><dt>当前岗位</dt><dd>{{ roleLabel }}</dd></div
            ><div
              ><dt>账号状态</dt
              ><dd
                ><ElTag size="small" :type="userInfo.status === 1 ? 'success' : 'info'">{{
                  userInfo.status === 1 ? '正常' : '停用'
                }}</ElTag></dd
              ></div
            ></dl
          >
        </section>
        <section class="profile-panel art-card-sm">
          <h3
            ><ArtSvgIcon icon="ri:team-line" />我的科室
            <span>{{ userInfo.departments?.length || 0 }} 个科室</span></h3
          >
          <div v-if="userInfo.departments?.length" class="department-list"
            ><div v-for="dept in userInfo.departments" :key="dept.id" class="department-item"
              ><div class="department-icon"><ArtSvgIcon icon="ri:stethoscope-line" /></div
              ><div
                ><h4>{{ dept.name }} <ElTag v-if="dept.is_primary" size="small">主科室</ElTag></h4
                ><p>负责人：{{ dept.leader_name || '暂未指定' }}</p
                ><p v-if="dept.description">{{ dept.description }}</p></div
              ></div
            ></div
          >
          <ElEmpty v-else :image-size="60" description="暂未分配科室" />
          <p class="panel-note">科室和岗位由管理员维护，如需调整请联系管理员。</p>
        </section>
        <section class="profile-panel art-card-sm">
          <h3
            ><ArtSvgIcon icon="ri:hospital-line" />{{
              userInfo.clinic ? '所属诊所' : '所属工作空间'
            }}</h3
          >
          <template v-if="userInfo.clinic"
            ><h4 class="clinic-name">{{ userInfo.clinic.name }}</h4
            ><dl class="details"
              ><div v-for="item in clinicDetails" :key="item.label"
                ><dt>{{ item.label }}</dt
                ><dd>{{ item.value || '未填写' }}</dd></div
              ></dl
            ></template
          >
          <ElEmpty
            v-else
            :image-size="60"
            :description="userInfo.current_workspace?.name || '暂无诊所信息'"
          />
        </section>
        <section class="profile-panel art-card-sm">
          <h3><ArtSvgIcon icon="ri:shield-keyhole-line" />账号安全</h3
          ><div class="security-row"
            ><div><h4>登录密码</h4><p>定期更新密码，保护个人账号</p></div
            ><ElButton @click="openPassword">修改密码</ElButton></div
          >
          <dl class="details account-details"
            ><div
              ><dt>注册时间</dt><dd>{{ userInfo.created_at || '暂无记录' }}</dd></div
            ><div
              ><dt>最近登录</dt><dd>{{ userInfo.last_login_time || '暂无记录' }}</dd></div
            ></dl
          ><p class="panel-note">修改密码后需要重新登录。</p>
        </section>
      </div>
    </template>
    <ElDialog
      v-model="editVisible"
      title="编辑个人资料"
      width="460px"
      align-center
      :close-on-click-modal="false"
      :close-on-press-escape="!profileSaving"
      :show-close="!profileSaving"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm ref="profileFormRef" :model="form" :rules="rules" label-position="top"
          ><ElFormItem label="姓名" prop="real_name"
            ><ElInput
              v-model="form.real_name"
              maxlength="50"
              placeholder="请输入姓名" /></ElFormItem
          ><ElFormItem label="性别"
            ><ElSelect v-model="form.gender"
              ><ElOption label="未填写" :value="0" /><ElOption label="男" :value="1" /><ElOption
                label="女"
                :value="2" /></ElSelect></ElFormItem
          ><ElFormItem label="手机号" prop="phone"
            ><ElInput v-model="form.phone" maxlength="11" placeholder="请输入手机号" /></ElFormItem
          ><ElFormItem label="登录账号"
            ><ElInput :model-value="userInfo.username" disabled /></ElFormItem></ElForm
      ></ElScrollbar>
      <template #footer
        ><ElButton @click="editVisible = false" :disabled="profileSaving">取消</ElButton
        ><ElButton type="primary" :loading="profileSaving" @click="saveProfile"
          >保存</ElButton
        ></template
      >
    </ElDialog>
    <ElDialog
      v-model="passwordVisible"
      title="修改登录密码"
      width="460px"
      align-center
      :close-on-click-modal="false"
      :close-on-press-escape="!pwdSaving"
      :show-close="!pwdSaving"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm ref="pwdFormRef" :model="pwdForm" :rules="pwdRules" label-position="top"
          ><ElFormItem label="当前密码" prop="old_password"
            ><ElInput
              v-model="pwdForm.old_password"
              type="password"
              show-password
              autocomplete="current-password" /></ElFormItem
          ><ElFormItem label="新密码" prop="new_password"
            ><ElInput
              v-model="pwdForm.new_password"
              type="password"
              show-password
              autocomplete="new-password"
              placeholder="至少 6 位" /></ElFormItem
          ><ElFormItem label="确认新密码" prop="confirm_password"
            ><ElInput
              v-model="pwdForm.confirm_password"
              type="password"
              show-password
              autocomplete="new-password" /></ElFormItem></ElForm
      ></ElScrollbar>
      <template #footer
        ><ElButton @click="passwordVisible = false" :disabled="pwdSaving">取消</ElButton
        ><ElButton type="primary" :loading="pwdSaving" @click="savePassword"
          >确认修改</ElButton
        ></template
      >
    </ElDialog>
  </div>
</template>
<script setup lang="ts">
  import { ref, reactive, computed, onMounted, nextTick } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    fetchGetUserInfo,
    fetchUpdateProfile,
    fetchChangePassword,
    fetchUpdateAvatar
  } from '@/api/user'
  defineOptions({ name: 'UserCenter' })
  defineProps<{ embedded?: boolean }>()
  const userStore = useUserStore(),
    workspaceStore = useWorkspaceStore(),
    route = useRoute(),
    router = useRouter()
  const userInfo = ref<Partial<Api.User.UserInfo>>({}),
    loading = ref(false),
    loadFailed = ref(false)
  const avatarInput = ref<HTMLInputElement>()
  const avatarSaving = ref(false)
  async function saveAvatar(event: Event) {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0]
    input.value = ''
    if (!file || avatarSaving.value) return
    if (
      !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ||
      file.size > 2 * 1024 * 1024
    ) {
      ElMessage.warning('请选择 JPG、PNG 或 WebP 图片，大小不超过 2MB')
      return
    }
    avatarSaving.value = true
    try {
      await fetchUpdateAvatar(file)
      await loadUserInfo()
      ElMessage.success('头像已更新')
    } catch {
      /* 接口错误由请求工具统一提示 */
    } finally {
      avatarSaving.value = false
    }
  }
  const displayName = computed(
    () => userInfo.value.real_name || userInfo.value.username || '个人账号'
  )
  const roleLabel = computed(
    () =>
      userInfo.value.workspace_role?.name ||
      workspaceStore.role?.name ||
      userInfo.value.role?.name ||
      '暂未分配岗位'
  )
  const genderLabel = computed(
    () => ({ 1: '男', 2: '女' })[userInfo.value.gender as 1 | 2] || '未填写'
  )
  const clinicDetails = computed(() => [
    { label: '诊所编码', value: userInfo.value.clinic?.clinic_code },
    { label: '联系电话', value: userInfo.value.clinic?.phone },
    { label: '诊所地址', value: userInfo.value.clinic?.address },
    { label: '营业时间', value: userInfo.value.clinic?.hours },
    { label: '执业科目', value: userInfo.value.clinic?.scope }
  ])
  const editVisible = ref(false),
    profileSaving = ref(false),
    profileFormRef = ref<FormInstance>()
  const form = reactive({ real_name: '', phone: '', gender: 0 })
  const rules: FormRules = {
    real_name: [{ required: true, whitespace: true, message: '请输入姓名', trigger: 'blur' }],
    phone: [{ pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号', trigger: 'blur' }]
  }
  const passwordVisible = ref(false),
    pwdSaving = ref(false),
    pwdFormRef = ref<FormInstance>()
  const pwdForm = reactive({ old_password: '', new_password: '', confirm_password: '' })
  const pwdRules: FormRules = {
    old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
    new_password: [
      { required: true, message: '请输入新密码', trigger: 'blur' },
      { min: 6, message: '密码至少 6 位', trigger: 'blur' }
    ],
    confirm_password: [
      { required: true, message: '请确认新密码', trigger: 'blur' },
      {
        validator: (_rule, value, callback) =>
          callback(value === pwdForm.new_password ? undefined : new Error('两次输入的密码不一致')),
        trigger: 'blur'
      }
    ]
  }
  async function loadUserInfo() {
    loading.value = true
    loadFailed.value = false
    try {
      const info = await fetchGetUserInfo()
      userInfo.value = info
      userStore.setUserInfo(info)
    } catch {
      loadFailed.value = true
    } finally {
      loading.value = false
    }
  }
  async function openEdit() {
    Object.assign(form, {
      real_name: userInfo.value.real_name || '',
      phone: userInfo.value.phone || '',
      gender: userInfo.value.gender || 0
    })
    editVisible.value = true
    await nextTick()
    profileFormRef.value?.clearValidate()
  }
  async function saveProfile() {
    if (profileSaving.value || !(await profileFormRef.value?.validate().catch(() => false))) return
    profileSaving.value = true
    try {
      await fetchUpdateProfile({ ...form, real_name: form.real_name.trim() })
      editVisible.value = false
      await loadUserInfo()
      ElMessage.success('个人资料已保存')
    } catch {
      /* 接口错误由请求工具统一提示 */
    } finally {
      profileSaving.value = false
    }
  }
  async function openPassword() {
    Object.assign(pwdForm, { old_password: '', new_password: '', confirm_password: '' })
    passwordVisible.value = true
    await nextTick()
    pwdFormRef.value?.clearValidate()
  }
  async function savePassword() {
    if (pwdSaving.value || !(await pwdFormRef.value?.validate().catch(() => false))) return
    pwdSaving.value = true
    try {
      await fetchChangePassword({ ...pwdForm })
      passwordVisible.value = false
      ElMessage.success('密码修改成功，请重新登录')
      userStore.logOut()
    } catch {
      /* 接口错误由请求工具统一提示 */
    } finally {
      pwdSaving.value = false
    }
  }
  onMounted(() => {
    if (workspaceStore.type === 'clinic' && route.path === '/system/user-center') {
      void router.replace({ path: '/system/clinic-settings', query: { section: 'profile' } })
      return
    }
    void loadUserInfo()
  })
</script>
<style scoped lang="scss">
  .personal-center {
    padding: 12px 8px;
    color: var(--el-text-color-primary);
  }
  .avatar-editor {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }
  .page-heading,
  .security-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }
  .page-heading {
    margin-bottom: 20px;
    h2 {
      font-size: 22px;
      font-weight: 600;
    }
    p {
      margin-top: 6px;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }
  .identity-card {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 28px;
    background: var(--el-bg-color);
  }
  .el-avatar {
    flex-shrink: 0;
    background: var(--el-color-primary-light-9);
    color: var(--el-color-primary);
    font-size: 30px;
    font-weight: 600;
  }
  .identity-text {
    flex: 1;
    min-width: 0;
    h1 {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
      font-size: 24px;
      font-weight: 600;
    }
    p {
      margin: 8px 0 12px;
      color: var(--el-text-color-regular);
    }
    span {
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }
  .profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-top: 20px;
    align-items: start;
  }
  .profile-panel {
    padding: 24px;
    background: var(--el-bg-color);
    > h3 {
      display: flex;
      align-items: center;
      gap: 9px;
      margin-bottom: 24px;
      font-size: 16px;
      font-weight: 600;
      > span {
        margin-left: auto;
        font-size: 12px;
        color: var(--el-text-color-secondary);
        font-weight: 400;
      }
    }
  }
  .info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px 16px;
  }
  dt {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }
  dd {
    margin: 8px 0 0;
    font-size: 14px;
    overflow-wrap: anywhere;
  }
  .department-list {
    display: grid;
    gap: 16px;
  }
  .department-item {
    display: flex;
    gap: 14px;
    h4 {
      font-size: 15px;
    }
    p {
      margin-top: 6px;
      color: var(--el-text-color-secondary);
      font-size: 13px;
      line-height: 1.6;
    }
  }
  .department-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--el-color-primary-light-9);
    color: var(--el-color-primary);
    font-size: 22px;
  }
  .panel-note {
    margin-top: 24px;
    padding-top: 16px;
    border-top: 1px solid var(--el-border-color-lighter);
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }
  .clinic-name {
    margin-bottom: 20px;
    font-size: 17px;
    font-weight: 600;
  }
  .details {
    display: grid;
    gap: 16px;
    > div {
      display: grid;
      grid-template-columns: 80px 1fr;
      gap: 16px;
    }
    dd {
      margin: 0;
      line-height: 1.6;
    }
  }
  .security-row {
    h4 {
      font-size: 14px;
      font-weight: 500;
    }
    p {
      margin-top: 7px;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }
  .account-details {
    margin-top: 28px;
  }
  .el-select {
    width: 100%;
  }
  @media (max-width: 900px) {
    .profile-grid {
      grid-template-columns: 1fr;
    }
    .identity-card {
      flex-wrap: wrap;
      padding: 20px;
      gap: 16px;
    }
    .profile-panel {
      padding: 20px;
    }
  }
  @media (max-width: 520px) {
    .identity-card > .el-button {
      margin-left: auto;
    }
    .info-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
