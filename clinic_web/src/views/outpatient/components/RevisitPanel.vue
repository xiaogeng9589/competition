<template>
  <section class="revisit-panel art-card-xs" aria-label="复诊记录">
    <strong>复诊记录</strong>
    <ElRadioGroup :model-value="model.source" :disabled="readonly" @change="setSource">
      <ElRadioButton value="clinic">本诊所病历</ElRadioButton>
      <ElRadioButton value="external">外院就诊</ElRadioButton>
    </ElRadioGroup>
    <template v-if="model.source === 'clinic'">
      <label
        >关联上次就诊
        <ElSelect
          v-model="model.previous_visit_id"
          :disabled="readonly"
          :loading="loading"
          placeholder="选择与本次病情相关的病历"
        >
          <ElOption v-for="row in rows" :key="row.id" :value="row.id" :label="caption(row)" />
          <ElOption
            v-if="model.previous_visit_id && !selected"
            :value="model.previous_visit_id"
            :label="'病历 #' + model.previous_visit_id"
          />
        </ElSelect>
      </label>
      <ElButton v-if="hasMore || failed" link type="primary" @click="loadPage">{{
        failed ? '重新加载病历' : '加载更早病历'
      }}</ElButton>
      <small v-if="!loading && !failed && !rows.length">{{
        patientId ? '暂无可关联的已完成病历' : '选择患者档案后可查看本诊所病历'
      }}</small>
      <div v-if="selected">
        上次主诉：{{ selected.complaint || '未记录' }} · 诊断：{{ diagnosis(selected) }}
        <ElButton link type="primary" @click="expanded = !expanded">{{
          expanded ? '收起' : '查看上次病历'
        }}</ElButton>
        <dl v-if="expanded">
          <dt>现病史</dt><dd>{{ selected.present_illness || '未记录' }}</dd> <dt>治疗经过</dt
          ><dd>{{ selected.treatment || selected.diagnosis_orders?.[0]?.plan || '未记录' }}</dd>
          <dt>上次用药</dt><dd>{{ priorDrugs || '未记录' }}</dd>
          <dt>医嘱</dt><dd>{{ selected.advice_precautions || selected.suggestion || '未记录' }}</dd>
        </dl>
      </div>
    </template>
    <label v-else
      >外院就诊摘要
      <ElInput
        v-model="model.external_summary"
        type="textarea"
        :readonly="readonly"
        maxlength="2000"
        placeholder="记录就诊机构、日期及相关诊疗经过"
      />
    </label>
    <label v-if="plans.length || model.plan_id"
      >关联到院计划（可选）
      <ElSelect
        v-model="model.plan_id"
        clearable
        :value-on-clear="null"
        :disabled="readonly || !canLinkPlan"
        placeholder="选择本次履行的计划"
      >
        <ElOption
          v-for="plan in plans"
          :key="plan.id"
          :value="plan.id"
          :label="plan.scheduled_date.slice(0, 10) + ' · ' + plan.title"
        />
        <ElOption
          v-if="model.plan_id && !plans.some((p) => p.id === model.plan_id)"
          :value="model.plan_id"
          :label="'到院计划 #' + model.plan_id"
        />
      </ElSelect>
    </label>
    <label
      >本次病情变化
      <ElInput
        v-model="model.changes"
        type="textarea"
        :readonly="readonly"
        maxlength="2000"
        placeholder="记录复诊原因、上次就诊后的变化及本次评估"
      />
    </label>
  </section>
</template>

<script setup lang="ts">
  import { computed, onBeforeUnmount, ref, watch } from 'vue'
  import { fetchGetPatientVisitRecords, fetchGetVisitRecordDetail } from '@/api/patient'
  import { fetchFollowUps, type FollowUpPlan } from '@/api/patient-follow-up'
  import type { Revisit } from '../utils/revisit'

  const props = defineProps<{
    patientId?: number
    registerId?: number
    readonly: boolean
    canLinkPlan: boolean
  }>()
  const model = defineModel<Revisit>({ required: true })
  const rows = ref<any[]>([])
  const plans = ref<FollowUpPlan[]>([])
  const loading = ref(false)
  const failed = ref(false)
  const expanded = ref(false)
  const hasMore = ref(false)
  const selected = computed(() =>
    rows.value.find((row) => row.id === model.value.previous_visit_id)
  )
  const priorDrugs = computed(() => (selected.value?.prescription_orders || [])
    .flatMap((order: any) => (order.drug_items || []).map((item: any) => item.drug?.name || item.drug_name))
    .filter(Boolean).join('、'))
  let page = 1
  let active = true
  onBeforeUnmount(() => {
    active = false
  })
  const diagnosis = (row: any) => row.diagnosis || row.diagnosis_orders?.[0]?.conclusion || '未记录'
  const caption = (row: any) =>
    [String(row.visit_time).slice(0, 10), diagnosis(row), row.doctor?.real_name]
      .filter(Boolean)
      .join(' · ')
  function setSource(source: unknown) {
    if (source === 'clinic' || source === 'external') model.value.source = source
  }
  function addRows(records: any[]) {
    for (const row of records) {
      if (
        Number(row.patient_id) === props.patientId &&
        Number(row.status) === 2 &&
        (!props.registerId || Number(row.register_id) !== props.registerId) &&
        !rows.value.some((item) => item.id === row.id)
      )
        rows.value.push(row)
    }
  }
  async function loadPage() {
    if (!props.patientId || loading.value) return
    loading.value = true
    failed.value = false
    try {
      const result: any = await fetchGetPatientVisitRecords(props.patientId, {
        status: 2,
        page,
        size: 20
      })
      if (!active) return
      addRows(result.list || [])
      hasMore.value = page * 20 < Number(result.total)
      page++
    } catch {
      failed.value = true
    } finally {
      loading.value = false
    }
  }
  void loadPage()
  watch(
    () => model.value.previous_visit_id,
    async (id) => {
      expanded.value = false
      if (!id || selected.value) return
      try {
        const row = await fetchGetVisitRecordDetail(id)
        if (active && model.value.previous_visit_id === id) addRows([row])
      } catch {
        /* 分页列表仍可重新加载 */
      }
    },
    { immediate: true }
  )
  watch(
    () => props.canLinkPlan,
    async (allowed) => {
      if (!allowed || !props.patientId) return
      try {
        const result = await fetchFollowUps(props.patientId)
        if (active)
          plans.value = result.list.filter(
            (p) => p.method === '到院' && (p.status === 'pending' || p.id === model.value.plan_id)
          )
      } catch {
        plans.value = []
      }
    },
    { immediate: true }
  )
</script>

<style scoped>
  .revisit-panel {
    display: grid;
    gap: 10px;
    flex-shrink: 0;
    padding: 14px 16px;
  }
  .revisit-panel label {
    display: grid;
    gap: 4px;
  }
  .revisit-panel small,
  dt {
    color: var(--el-text-color-secondary);
  }
  .revisit-panel dl {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 6px 12px;
  }
  .revisit-panel dd {
    margin: 0;
    white-space: pre-wrap;
  }
</style>
