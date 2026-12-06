<template>
  <div class="personal-center" :class="{ 'is-embedded': embedded }" v-loading="loading">
    <ElResult v-if="loadFailed" icon="error" title="个人资料加载失败"
      ><template #extra><ElButton @click="loadUserInfo">重新加载</ElButton></template></ElResult
    >
    <template v-else>
      <section class="identity-card" :class="{ 'art-card-sm': !embedded }">
        <div class="avatar-editor">
          <ElImage
            v-if="userInfo.avatar"
            class="identity-avatar-img"
            :src="userInfo.avatar"
            :preview-src-list="[userInfo.avatar]"
            preview-teleported
            fit="cover"
          />
          <ElAvatar v-else :size="72">{{ displayName.slice(0, 1) }}</ElAvatar>
          <ElButton
            text
            type="primary"
            size="small"
            :loading="avatarSaving"
            :disabled="!userInfo.id"
            @click="avatarInput?.click()"
            >{{ userInfo.avatar ? '更换照片' : '上传照片' }}</ElButton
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
            >{{ displayName }} <ElTag size="small" effect="light">{{ roleLabel }}</ElTag></h1
          ><p>{{ userInfo.clinic?.name || userInfo.current_workspace?.name || '个人账号' }}</p
          ><span
            >{{ userInfo.username || '—' }} ·
            {{ userInfo.department?.name || '暂未分配科室' }}</span
          ></div
        >
        <ElButton type="primary" @click="openEdit" :disabled="!userInfo.id">编辑资料</ElButton>
      </section>

      <section class="profile-panel photo-showcase-panel" :class="{ 'art-card-sm': !embedded }">
        <h3>
          <span class="panel-icon"><ArtSvgIcon icon="ri:portrait-line" /></span>个人形象照片
          <ElTag
            class="panel-status-tag"
            size="small"
            effect="light"
            :type="userInfo.avatar ? 'success' : 'info'"
          >
            {{ userInfo.avatar ? '已上传 · 患者端同步展示' : '未上传' }}
          </ElTag>
        </h3>
        <div class="photo-showcase-body">
          <div class="portrait-frame">
            <ElImage
              v-if="userInfo.avatar"
              class="portrait-image"
              :src="userInfo.avatar"
              :preview-src-list="[userInfo.avatar]"
              preview-teleported
              fit="cover"
            >
              <template #error>
                <div class="portrait-placeholder">
                  <ArtSvgIcon icon="ri:image-line" />
                  <span>图片加载失败</span>
                </div>
              </template>
            </ElImage>
            <button
              v-else
              type="button"
              class="portrait-placeholder is-clickable"
              :disabled="!userInfo.id || avatarSaving"
              @click="avatarInput?.click()"
            >
              <ArtSvgIcon icon="ri:user-smile-line" />
              <span>暂未上传个人照片</span>
              <small>点击上传形象照</small>
            </button>
          </div>
          <div class="portrait-meta">
            <h4>用于个人资料与小程序「在店医生」名片展示</h4>
            <p class="portrait-desc">
              {{
                userInfo.avatar
                  ? '点击左侧照片可查看大图；更换照片后，患者端小程序首页「在店医生」与预约挂号列表将自动同步最新形象照。'
                  : '上传清晰的正面或半身职业形象照后，系统会在个人中心与患者端小程序首页「在店医生」栏目中为您展示。'
              }}
            </p>
            <div class="portrait-actions">
              <ElButton
                type="primary"
                plain
                :loading="avatarSaving"
                :disabled="!userInfo.id"
                @click="avatarInput?.click()"
              >
                <ArtSvgIcon icon="ri:upload-cloud-2-line" class="mr-1" />
                {{ userInfo.avatar ? '更换个人照片' : '上传个人照片' }}
              </ElButton>
              <span class="portrait-tip">支持 JPG / PNG / WebP，不超过 2MB，建议竖版 3:4 或 1:1 清晰人像</span>
            </div>
          </div>
        </div>
      </section>
      <div class="profile-grid">
        <section class="profile-panel" :class="{ 'art-card-sm': !embedded }">
          <h3>
            <span class="panel-icon"><ArtSvgIcon icon="ri:contacts-line" /></span>个人资料
          </h3>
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
        <section class="profile-panel" :class="{ 'art-card-sm': !embedded }">
          <h3>
            <span class="panel-icon"><ArtSvgIcon icon="ri:team-line" /></span>我的科室
            <span class="panel-count">{{ userInfo.departments?.length || 0 }} 个科室</span>
          </h3>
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
        <section class="profile-panel" :class="{ 'art-card-sm': !embedded }">
          <h3>
            <span class="panel-icon"><ArtSvgIcon icon="ri:hospital-line" /></span>{{
              userInfo.clinic ? '所属诊所' : '所属工作空间'
            }}
          </h3>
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
        <section class="profile-panel" :class="{ 'art-card-sm': !embedded }">
          <h3>
            <span class="panel-icon"><ArtSvgIcon icon="ri:shield-keyhole-line" /></span>账号安全
          </h3>
          <div class="security-row"
            ><div><h4>登录密码</h4><p>定期更新密码，保护个人账号</p></div
            ><ElButton plain @click="openPassword">修改密码</ElButton></div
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
              ><ElOption label="男" :value="1" /><ElOption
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
  const form = reactive({ real_name: '', phone: '', gender: 1 })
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
      gender: userInfo.value.gender === 2 ? 2 : 1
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
    background: transparent;

    &.is-embedded {
      max-width: 960px;
      padding: 26px 28px 32px;

      .identity-card,
      .profile-panel {
        background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
        border: 0;
        border-radius: calc(var(--custom-radius) / 2 + 4px);
        box-shadow: none;
      }
    }
  }

  .avatar-editor {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    gap: 6px;
    align-items: center;
  }

  .identity-avatar-img {
    width: 72px;
    height: 72px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid color-mix(in srgb, var(--el-color-primary) 24%, transparent);
    border-radius: 50%;
  }

  .photo-showcase-panel {
    margin-top: 16px;
  }

  .panel-status-tag {
    margin-left: auto;
  }

  .photo-showcase-body {
    display: flex;
    gap: 24px;
    align-items: center;
  }

  .portrait-frame {
    position: relative;
    flex-shrink: 0;
    width: 148px;
    height: 184px;
    overflow: hidden;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border: 1px solid var(--art-card-border, var(--el-border-color-lighter));
    border-radius: calc(var(--custom-radius) / 2 + 4px);
  }

  .portrait-image {
    display: block;
    width: 100%;
    height: 100%;
    cursor: zoom-in;
  }

  .portrait-placeholder {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    padding: 16px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
    text-align: center;
    background: transparent;
    border: 1px dashed var(--el-border-color);
    border-radius: inherit;

    :deep(svg) {
      font-size: 32px;
      color: var(--el-color-primary);
      opacity: 0.72;
    }

    small {
      font-size: 12px;
      color: var(--el-color-primary);
    }

    &.is-clickable {
      cursor: pointer;
      transition: border-color 0.2s ease, background-color 0.2s ease;

      &:hover:not(:disabled) {
        background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
        border-color: var(--el-color-primary);
      }
    }
  }

  .portrait-meta {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 10px;
    min-width: 0;

    h4 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
    }
  }

  .portrait-desc {
    margin: 0;
    font-size: 13px;
    line-height: 1.65;
    color: var(--el-text-color-regular);
  }

  .portrait-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 16px;
    align-items: center;
    margin-top: 6px;
  }

  .portrait-tip {
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
  }

  .security-row {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    h4 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .identity-card {
    display: flex;
    gap: 20px;
    align-items: center;
    padding: 22px 24px;
    border-radius: calc(var(--custom-radius) / 2 + 4px);
  }

  .el-avatar {
    flex-shrink: 0;
    font-size: 28px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 15%, transparent);
  }

  .identity-text {
    flex: 1;
    min-width: 0;

    h1 {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
      margin: 0;
      font-size: 22px;
      font-weight: 600;
    }

    p {
      margin: 6px 0 8px;
      font-size: 14px;
      color: var(--el-text-color-regular);
    }

    span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    align-items: stretch;
    margin-top: 16px;
  }

  .profile-panel {
    display: flex;
    flex-direction: column;
    padding: 20px 22px;
    border-radius: calc(var(--custom-radius) / 2 + 4px);

    > h3 {
      display: flex;
      gap: 10px;
      align-items: center;
      margin: 0 0 18px;
      font-size: 15px;
      font-weight: 600;
    }
  }

  .panel-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 30px;
    height: 30px;
    font-size: 15px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .panel-count {
    margin-left: auto;
    font-size: 12px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 16px;
    margin: 0;
  }

  dt {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  dd {
    margin: 6px 0 0;
    font-size: 14px;
    font-weight: 500;
    overflow-wrap: anywhere;
  }

  .department-list {
    display: grid;
    gap: 12px;
  }

  .department-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;

    h4 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--el-text-color-secondary);
    }
  }

  .department-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 38px;
    height: 38px;
    font-size: 19px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .panel-note {
    padding-top: 14px;
    margin: auto 0 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
    border-top: 1px dashed var(--el-border-color-lighter);
  }

  .clinic-name {
    margin: 0 0 16px;
    font-size: 15px;
    font-weight: 600;
  }

  .details {
    display: grid;
    gap: 12px;
    margin: 0;

    > div {
      display: grid;
      grid-template-columns: 72px 1fr;
      gap: 12px;
      align-items: baseline;
    }

    dd {
      margin: 0;
      font-size: 13px;
      font-weight: 400;
      line-height: 1.6;
    }
  }

  .account-details {
    margin: 18px 0 16px;
  }

  .el-select {
    width: 100%;
  }

  @media (width <= 900px) {
    .personal-center.is-embedded {
      padding: 20px 16px 24px;
    }

    .profile-grid {
      grid-template-columns: 1fr;
    }

    .identity-card {
      flex-wrap: wrap;
      gap: 16px;
      padding: 18px;
    }

    .profile-panel {
      padding: 18px;
    }
  }

  @media (width <= 520px) {
    .identity-card > .el-button {
      margin-left: auto;
    }

    .photo-showcase-body {
      flex-direction: column;
      align-items: flex-start;
    }

    .info-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
