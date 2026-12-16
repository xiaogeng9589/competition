<template>
  <aside aria-label="患者信息与病历">
    <header>
      <strong>患者信息</strong>
      <ElButton text circle :icon="Close" aria-label="收起患者信息" @click="$emit('close')" />
    </header>
    <ElScrollbar class="record-scroll">
      <div class="record-body">
        <div class="identity">
          <strong>{{ session.patient_name }}</strong>
          <span>{{
            session.patient_gender === 1 ? '男' : session.patient_gender === 2 ? '女' : '性别未登记'
          }}</span>
          <span v-if="session.patient_age != null">{{ session.patient_age }} 岁</span>
        </div>
        <p class="phone"
          >{{ session.patient_phone || '电话未登记' }} · 就诊 {{ session.visit_count ?? '—' }} 次</p
        >
        <div class="allergy"><b>过敏史</b>{{ session.allergy_history || '未记录' }}</div>
        <section>
          <div class="record-title">
            <strong>{{ visit?.status === 2 ? '最近一次已完成病历' : '当前病历' }}</strong>
            <ElTag v-if="visit?.status === 1" size="small" type="success">接诊中</ElTag>
            <ElButton
              v-if="allowed"
              :icon="Refresh"
              circle
              text
              size="small"
              aria-label="刷新病历"
              :loading="loading"
              @click="load"
            />
          </div>
          <p v-if="!allowed">当前岗位无病历查看权限</p>
          <ElSkeleton v-else-if="loading" animated :rows="4" />
          <p v-else-if="failed">病历加载失败，请点击刷新重试</p>
          <p v-else-if="!visit">本诊所暂无就诊病历</p>
          <template v-else>
            <p class="visit-meta"
              >{{ visit.visit_time?.replace('T', ' ').slice(0, 16) }} ·
              {{ visit.department?.name || '未登记科室' }} ·
              {{ visit.doctor?.real_name || '未登记医生' }}</p
            >
            <dl>
              <template v-for="field in fields" :key="field.label">
                <dt>{{ field.label }}</dt>
                <dd>{{ field.value }}</dd>
              </template>
            </dl>
          </template>
        </section>
      </div>
    </ElScrollbar>
  </aside>
</template>
<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { Close, Refresh } from '@element-plus/icons-vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import type { AiHandoffSessionDetail } from '@/api/ai-handoff'
  import { fetchGetPatientVisitRecords } from '@/api/patient'

  interface Visit {
    patient_id: number
    status: number
    visit_time: string
    doctor?: { real_name: string }
    department?: { name: string }
    complaint?: string
    present_illness?: string
    past_history?: string
    diagnosis?: string
    diagnosis_orders?: { conclusion?: string; diagnosis_name?: string; plan?: string }[]
    prescription_orders?: {
      drug_items?: { drug?: { name: string }; drug_name?: string; spec?: string }[]
    }[]
    suggestion?: string
    advice_medication?: string
    advice_lifestyle?: string
    advice_precautions?: string
    advice_follow_up_date?: string
  }
  const props = defineProps<{ session: AiHandoffSessionDetail['session'] }>()
  defineEmits<{ close: [] }>()
  const workspace = useWorkspaceStore()
  const allowed = computed(
    () => workspace.permissions.includes('VISIT_LIST') && workspace.buttons.includes('VISIT_VIEW')
  )
  const visit = ref<Visit>()
  const loading = ref(false)
  const failed = ref(false)
  let generation = 0
  async function load() {
    const token = ++generation
    visit.value = undefined
    failed.value = false
    if (!allowed.value) return
    loading.value = true
    const patientId = props.session.patient_id
    try {
      for (const status of [1, 2]) {
        const result = (await fetchGetPatientVisitRecords(patientId, {
          scope: 'current',
          status,
          size: 1
        })) as { list: Visit[] }
        if (token !== generation) return
        const row = result.list[0]
        if (!row) continue
        if (Number(row.patient_id) !== patientId || row.status !== status)
          throw new Error('病历归属或状态不匹配')
        visit.value = row
        break
      }
    } catch {
      if (token === generation) failed.value = true
    } finally {
      if (token === generation) loading.value = false
    }
  }
  watch([allowed, () => props.session.patient_id, () => workspace.id], load, { immediate: true })

  const fields = computed(() => {
    const v = visit.value
    if (!v) return []
    const diagnoses = v.diagnosis_orders || []
    const drugs = v.prescription_orders
      ?.flatMap((order) => order.drug_items || [])
      .map((item) => [item.drug?.name || item.drug_name, item.spec].filter(Boolean).join(' '))
      .filter(Boolean)
    return [
      { label: '主诉', value: v.complaint || '未记录' },
      { label: '现病史', value: v.present_illness },
      { label: '既往史', value: v.past_history },
      {
        label: '诊断',
        value:
          v.diagnosis ||
          diagnoses
            .map((d) => d.conclusion || d.diagnosis_name)
            .filter(Boolean)
            .join('、') ||
          '未记录'
      },
      {
        label: '处理意见',
        value:
          v.suggestion ||
          diagnoses
            .map((d) => d.plan)
            .filter(Boolean)
            .join('\n')
      },
      { label: '处方项目', value: drugs?.join('\n') },
      { label: '用药医嘱', value: v.advice_medication },
      { label: '生活建议', value: v.advice_lifestyle },
      { label: '注意事项', value: v.advice_precautions },
      { label: '复诊日期', value: v.advice_follow_up_date?.slice(0, 10) }
    ].filter((field) => field.value)
  })
</script>
<style scoped lang="scss">
  header,
  .record-title,
  .identity {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  header {
    min-height: 54px;
    padding: 0 14px 0 20px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  header,
  .record-title {
    font-size: 15px;
  }
  header .el-button,
  .record-title .el-button {
    margin-left: auto;
  }
  .record-scroll {
    flex: 1;
    min-height: 0;
  }
  .record-body {
    padding: 18px 22px 24px 20px;
    font-size: 13px;
    line-height: 1.65;
    overflow-wrap: anywhere;
  }
  .identity {
    flex-wrap: wrap;
  }
  .identity strong {
    font-size: 17px;
  }
  p {
    color: var(--el-text-color-regular);
    margin: 5px 0 12px;
  }
  .allergy {
    padding: 9px 12px;
    background: var(--el-fill-color-light);
    border-radius: 9px;
  }
  .allergy b {
    margin-right: 10px;
  }
  section {
    border-top: 1px solid var(--el-border-color-lighter);
    margin-top: 18px;
    padding-top: 16px;
  }
  .visit-meta {
    font-size: 12px;
  }
  dl {
    margin: 0;
  }
  dt {
    font-size: 12px;
    color: var(--el-text-color-regular);
    margin-top: 14px;
  }
  dd {
    margin: 3px 0 0;
    white-space: pre-wrap;
    font-size: 14px;
  }
</style>
