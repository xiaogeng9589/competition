<template>
  <section v-loading="loading" class="team">
    <header>
      <div
        ><h2>人员与权限</h2
        ><p>{{ workspace.current?.name }} · {{ readonlyMode ? '只读' : '负责人管理' }}</p></div
      >
      <ElButton @click="load" :disabled="busy">刷新</ElButton>
    </header>
    <ElAlert v-if="failed" type="error" :closable="false" title="人员信息加载失败，请刷新后重试" />
    <template v-else-if="team">
      <div class="members">
        <article>
          <header
            ><h3><ArtSvgIcon icon="ri:stethoscope-line" /> 医生</h3
            ><ElTag>诊所负责人</ElTag></header
          >
          <strong>{{ team.owner.real_name }}</strong>
          <p>登录账号　{{ team.owner.username }}</p>
          <div class="scope">本诊所全部业务与管理权限</div>
          <p>接诊开方、收费发药、库存、经营报表、排班及人员管理</p>
        </article>
        <article>
          <header
            ><h3><ArtSvgIcon icon="ri:heart-pulse-line" /> 护士</h3
            ><ElTag :type="active ? 'success' : 'info'">{{
              active ? (active.account_status ? '在岗' : '账号已停用') : '暂无在岗人员'
            }}</ElTag></header
          >
          <template v-if="active">
            <strong>{{ active.real_name }}</strong>
            <p>登录账号　{{ active.username }}</p>
            <div class="scope">护理执行、预约挂号、患者与库存查询</div>
            <p>无经营概览、营收报表和人员管理权限</p>
            <ElButton
              v-if="!readonlyMode"
              text
              type="danger"
              :disabled="busy"
              @click="toggle(active)"
              >停用本店权限</ElButton
            >
          </template>
          <template v-else>
            <p>可新增一名护士，或恢复下方已有护士的本店权限。</p>
            <ElButton v-if="!readonlyMode" type="primary" :disabled="busy" @click="dialog = true"
              >新增护士</ElButton
            >
          </template>
        </article>
      </div>
      <template v-if="inactive.length">
        <h3>已停用</h3>
        <div v-for="member in inactive" :key="member.id" class="row">
          <span>{{ member.real_name }} · {{ member.username }}</span>
          <span v-if="!member.account_status">账号不可用</span>
          <ElButton v-else-if="!readonlyMode" :disabled="!!active || busy" @click="toggle(member)"
            >恢复本店权限</ElButton
          >
        </div>
      </template>
      <h3>最近人员变更</h3>
      <p v-if="!team.events.length">暂无人员变更记录</p>
      <div v-for="event in team.events" :key="event.id" class="row">
        <span>{{ event.description }}</span
        ><time>{{ event.operation_time }}</time>
      </div>
    </template>
    <ElDialog
      v-model="dialog"
      title="新增护士"
      width="min(420px, 92vw)"
      append-to-body
      @closed="clear"
    >
      <ElForm label-position="top" @submit.prevent="create">
        <ElFormItem label="姓名"
          ><ElInput v-model.trim="form.real_name" maxlength="50"
        /></ElFormItem>
        <ElFormItem label="登录账号"
          ><ElInput
            v-model.trim="form.username"
            maxlength="50"
            placeholder="至少 3 位，使用英文字母、数字、下划线或短横线"
        /></ElFormItem>
        <ElFormItem label="初始密码"
          ><ElInput
            v-model="form.password"
            type="password"
            autocomplete="new-password"
            maxlength="72"
            placeholder="至少 8 位"
            show-password
        /></ElFormItem>
        <ElButton type="primary" :loading="busy" native-type="submit">创建护士账号</ElButton>
      </ElForm>
    </ElDialog>
  </section>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    addNurse,
    fetchTeam,
    setNurseAccess,
    type ClinicTeam,
    type Nurse
  } from '@/api/clinic-team'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  const workspace = useWorkspaceStore()
  const readonlyMode = computed(() => workspace.current?.access_mode !== 'read_write')
  const team = ref<ClinicTeam>()
  const active = computed(() => team.value?.nurses.find((n) => n.status === 1))
  const inactive = computed(() => team.value?.nurses.filter((n) => n.status !== 1) ?? [])
  const loading = ref(false)
  const failed = ref(false)
  const busy = ref(false)
  const dialog = ref(false)
  const form = reactive({ username: '', real_name: '', password: '' })
  function clear() {
    form.username = form.real_name = form.password = ''
  }
  async function load() {
    loading.value = true
    failed.value = false
    try {
      team.value = await fetchTeam()
    } catch {
      failed.value = true
    } finally {
      loading.value = false
    }
  }
  async function create() {
    if (busy.value || readonlyMode.value) return
    if (
      !form.real_name ||
      !/^[A-Za-z0-9_-]{3,50}$/.test(form.username) ||
      form.password.length < 8
    ) {
      ElMessage.warning('请填写姓名并检查账号格式和密码长度')
      return
    }
    busy.value = true
    try {
      await addNurse({ ...form })
      dialog.value = false
      ElMessage.success('护士账号已创建')
      await load()
    } catch {
      /* 请求层显示失败信息 */
    } finally {
      busy.value = false
    }
  }
  async function toggle(member: Nurse) {
    if (busy.value || readonlyMode.value) return
    const enable = !member.status
    const label = enable ? '恢复' : '停用'
    const ok = await ElMessageBox.confirm(
      '确认' + label + '护士 ' + member.real_name + ' 的本店权限？历史业务记录将保留。',
      label + '本店权限',
      { type: 'warning', confirmButtonText: label, cancelButtonText: '取消' }
    ).then(
      () => true,
      () => false
    )
    if (!ok) return
    busy.value = true
    try {
      await setNurseAccess(member.id, enable)
      ElMessage.success('本店权限已' + label)
      await load()
    } catch {
      /* 请求层显示失败信息 */
    } finally {
      busy.value = false
    }
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .team {
    padding: 22px;
    color: var(--el-text-color-primary);
    overflow-wrap: anywhere;
  }
  header,
  .row,
  h3 {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  header,
  .row {
    justify-content: space-between;
    flex-wrap: wrap;
  }
  .members {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
    gap: 18px;
    margin: 20px 0 28px;
  }
  article {
    border: 1px solid var(--el-border-color-light);
    padding: 22px;
    border-radius: var(--custom-radius);
  }
  h2 {
    font-size: 20px;
  }
  h3,
  .scope {
    font-size: 15px;
    font-weight: 600;
  }
  h3,
  .scope,
  h2 {
    margin: 0;
  }
  h3 :deep(svg) {
    color: var(--el-color-primary);
    font-size: 21px;
  }
  strong {
    display: block;
    font-size: 22px;
    margin-top: 22px;
  }
  p,
  time {
    font-size: 14px;
    color: var(--el-text-color-secondary);
    margin: 6px 0;
  }
  .scope {
    margin-top: 18px;
  }
  .row {
    padding: 12px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .team > h3 {
    margin: 24px 0 10px;
  }
</style>
