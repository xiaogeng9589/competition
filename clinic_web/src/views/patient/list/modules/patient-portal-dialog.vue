<script setup lang="ts">
  import { ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import {
    fetchPortalItems,
    replyPortalItem,
    publishPortalItem,
    type PortalItem
  } from '@/api/patient-portal'
  const props = defineProps<{ patientId: number; patientName: string; canEdit: boolean }>()
  const visible = defineModel<boolean>('visible', { default: false })
  const items = ref<PortalItem[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const failed = ref(false)
  const page = ref(1)
  const drafts = ref<Record<number, string>>({})
  const publishing = ref(false)
  const form = ref({ kind: 'care', title: '', content: '' })
  const statusLabels: Record<string, string> = {
    pending: '待处理',
    cancelled: '已取消',
    published: '已发布',
    understood: '已理解',
    needs_help: '需要解释',
    replied: '已回复'
  }
  let generation = 0
  async function load() {
    const current = ++generation
    loading.value = true
    failed.value = false
    items.value = []
    try {
      const result = await fetchPortalItems(props.patientId, page.value)
      if (current === generation) items.value = result.list
    } catch {
      if (current === generation) failed.value = true
    } finally {
      if (current === generation) loading.value = false
    }
  }
  watch(
    () => [visible.value, props.patientId],
    () => {
      generation++
      drafts.value = {}
      form.value = { kind: 'care', title: '', content: '' }
      publishing.value = false
      page.value = 1
      if (visible.value) load()
    }
  )
  async function reply(item: PortalItem) {
    const text = drafts.value[item.id]?.trim()
    if (!text || saving.value) return
    saving.value = true
    try {
      await replyPortalItem(item.id, text)
      ElMessage.success('已回复患者')
      await load()
    } catch {
      /* HTTP 层提示，保留草稿 */
    } finally {
      saving.value = false
    }
  }
  async function publish() {
    if (saving.value) return
    if (!form.value.title.trim() || !form.value.content.trim())
      return void ElMessage.warning('请填写标题与内容')
    saving.value = true
    try {
      await publishPortalItem({ patient_id: props.patientId, ...form.value })
      publishing.value = false
      form.value = { kind: 'care', title: '', content: '' }
      ElMessage.success('已发布到患者端')
      page.value = 1
      await load()
    } catch {
      /* HTTP 层提示 */
    } finally {
      saving.value = false
    }
  }
  function turn(delta: number) {
    page.value += delta
    load()
  }
</script>
<template>
  <ElDialog
    v-model="visible"
    :title="`${patientName} · 患者端服务`"
    width="min(680px, 92vw)"
    append-to-body
    align-center
    :close-on-click-modal="false"
  >
    <ElAlert
      title="预约申请是患者意向，不占用号源。请核实排班后在挂号工作台办理，再回复患者。"
      type="info"
      :closable="false"
    />
    <div class="toolbar"
      ><ElButton :loading="loading" @click="load">刷新</ElButton
      ><ElButton v-if="canEdit" type="primary" @click="publishing = !publishing"
        >发布服务资料</ElButton
      ></div
    >
    <ElScrollbar max-height="55vh" v-loading="loading">
      <ElForm v-if="publishing" label-position="top" class="publish-form">
        <ElFormItem label="类型"
          ><ElSelect v-model="form.kind"
            ><ElOption label="诊后事项" value="care" /><ElOption
              label="就诊摘要"
              value="visit" /><ElOption label="站内消息" value="message" /></ElSelect
        ></ElFormItem>
        <ElFormItem label="标题"><ElInput v-model="form.title" maxlength="120" /></ElFormItem>
        <ElFormItem label="已核实、允许患者查看的内容"
          ><ElInput
            v-model="form.content"
            type="textarea"
            :rows="4"
            maxlength="2000"
            show-word-limit
        /></ElFormItem>
        <ElButton type="primary" :loading="saving" @click="publish">确认发布给本人</ElButton>
      </ElForm>
      <ElEmpty v-if="failed" description="加载失败"
        ><ElButton @click="load">重试</ElButton></ElEmpty
      >
      <ElEmpty v-else-if="!loading && !items.length" description="暂无患者端服务记录" />
      <article v-for="item in items" :key="item.id" class="portal-item">
        <div class="row"
          ><strong>{{ item.title }}</strong
          ><ElTag size="small">{{ statusLabels[item.status] || item.status }}</ElTag></div
        >
        <div class="meta"
          >{{ item.created_at }}
          <span v-if="item.visit_date">
            · 期望 {{ item.visit_date }} {{ item.period === 'am' ? '上午' : '下午' }}</span
          ></div
        >
        <p>{{ item.content }}</p
        ><p v-if="item.reply"><strong>诊所回复：</strong>{{ item.reply }}</p>
        <div v-if="canEdit && ['pending', 'needs_help'].includes(item.status)"
          ><ElInput
            v-model="drafts[item.id]"
            type="textarea"
            :rows="2"
            maxlength="2000"
            placeholder="填写经核实的回复，患者可在详情查看"
          /><ElButton
            class="reply-button"
            type="primary"
            :loading="saving"
            :disabled="!drafts[item.id]?.trim()"
            @click="reply(item)"
            >回复患者</ElButton
          ></div
        >
      </article>
    </ElScrollbar>
    <template #footer
      ><ElButton :disabled="page === 1 || loading" @click="turn(-1)">上一页</ElButton
      ><span>第 {{ page }} 页</span
      ><ElButton :disabled="items.length < 30 || loading" @click="turn(1)"
        >下一页</ElButton
      ></template
    >
  </ElDialog>
</template>
<style scoped>
  .toolbar,
  .row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .toolbar {
    margin: 12px 0;
  }
  .portal-item {
    padding: 16px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .meta {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 6px;
  }
  .portal-item p {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.6;
  }
  .reply-button {
    margin-top: 10px;
  }
  .publish-form {
    padding: 12px 0;
  }
</style>
