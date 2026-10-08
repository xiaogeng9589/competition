<script setup lang="ts">
  import { computed } from 'vue'
  import type { PharmacyPrescription, PharmacyStaff } from '@/api/pharmacy'
  const props = defineProps<{
    prescription: PharmacyPrescription
    staff: PharmacyStaff[]
    staffLoading: boolean
    staffFailed: boolean
    loading: boolean
    canAudit: boolean
    operator: PharmacyStaff
    reasons: string[]
  }>()
  const reviewStaffId = defineModel<number>('reviewStaffId', { required: true })
  const dispenseStaffId = defineModel<number>('dispenseStaffId', { required: true })
  const emit = defineEmits<{
    approve: []
    return: [reason: string]
    dispense: []
    print: []
    close: []
    retry: []
  }>()
  const pending = computed(() => props.prescription.status === 1)
  const ready = computed(() => [2, 5, 6].includes(props.prescription.status))
  const options = (historical?: PharmacyStaff | null) =>
    historical && !props.staff.some((s) => s.id === historical.id)
      ? [...props.staff, historical]
      : props.staff
  const reviewOptions = computed(() =>
    options(
      props.prescription.review_staff ||
        (props.prescription.reviewer_id
          ? {
              id: props.prescription.reviewer_id,
              name: props.prescription.reviewer_name || '未记录',
              username: props.prescription.reviewer_username || '',
              role_name: props.prescription.reviewer_role_name
            }
          : null)
    )
  )
  const dispenseOptions = computed(() =>
    options(
      props.prescription.dispense_staff ||
        (props.prescription.dispenser
          ? {
              id: props.prescription.dispenser.id,
              name:
                props.prescription.dispenser.real_name ||
                props.prescription.dispenser.username ||
                '未记录',
              username: props.prescription.dispenser.username || ''
            }
          : props.operator)
    )
  )
</script>
<template>
  <section class="pharmacy-action-bar art-card-xs" aria-label="底部处方操作">
    <div class="action-strip">
      <div class="staff-field">
        <label for="pharmacy-dispense-staff">发药</label>
        <ElSelect
          id="pharmacy-dispense-staff"
          v-model="dispenseStaffId"
          aria-label="发药人"
          class="staff-select"
          filterable
          :loading="staffLoading"
          :disabled="loading || prescription.status === 3 || !canAudit"
        >
          <ElOption v-if="!dispenseStaffId" label="未记录" :value="0" />
          <ElOption
            v-for="person in dispenseOptions"
            :key="person.id"
            :label="person.name"
            :value="person.id"
            ><span>{{ person.name }}</span
            ><small class="staff-account"
              >{{ person.username }} · {{ person.role_name || '未记录角色' }}</small
            ></ElOption
          >
        </ElSelect>
      </div>
      <div class="staff-field">
        <label for="pharmacy-review-staff">药事审核</label>
        <ElSelect
          id="pharmacy-review-staff"
          v-model="reviewStaffId"
          aria-label="药事审核人"
          class="staff-select"
          filterable
          :loading="staffLoading"
          :disabled="loading || !pending || !canAudit"
        >
          <ElOption
            v-if="pending || !reviewStaffId"
            :label="pending ? '暂不审核' : '未记录'"
            :value="0"
          />
          <ElOption
            v-for="person in reviewOptions"
            :key="person.id"
            :label="person.name"
            :value="person.id"
            ><span>{{ person.name }}</span
            ><small class="staff-account"
              >{{ person.username }} · {{ person.role_name || '未记录角色' }}</small
            ></ElOption
          >
        </ElSelect>
      </div>
      <div class="staff-field dispensing-field"><span>调配</span><strong>--</strong></div>
      <ElButton v-if="staffFailed" link type="primary" @click="emit('retry')">重载人员</ElButton>
      <div class="action-buttons">
        <ElButton link :disabled="loading" @click="emit('close')">关闭</ElButton>
        <ElButton link type="primary" :disabled="loading" @click="emit('print')">打印</ElButton>
        <ElTooltip content="当前处方暂无可查看的追溯码" placement="top"
          ><span><ElButton link disabled>追溯码</ElButton></span></ElTooltip
        >
        <ElDropdown
          v-if="pending && canAudit"
          trigger="click"
          :disabled="loading"
          @command="(reason: string) => emit('return', reason)"
        >
          <ElButton link type="danger" :disabled="loading"
            >退回<ArtSvgIcon icon="ri:arrow-down-s-line"
          /></ElButton>
          <template #dropdown
            ><ElDropdownMenu
              ><ElDropdownItem command="">填写退回原因</ElDropdownItem
              ><ElDropdownItem v-for="reason in reasons" :key="reason" :command="reason">{{
                reason
              }}</ElDropdownItem></ElDropdownMenu
            ></template
          >
        </ElDropdown>
        <ElButton
          v-if="pending && canAudit"
          type="primary"
          :disabled="!reviewStaffId || staffLoading || staffFailed"
          :loading="loading"
          @click="emit('approve')"
          >审方通过</ElButton
        >
        <ElButton
          v-if="canAudit && [1, 2, 3, 5, 6].includes(prescription.status)"
          type="primary"
          :disabled="
            !ready ||
            !dispenseStaffId ||
            prescription.inventory_status !== 'reserved' ||
            staffLoading ||
            staffFailed
          "
          :loading="loading && ready"
          @click="emit('dispense')"
          >{{ prescription.status === 3 ? '已发药' : '发药' }}</ElButton
        >
      </div>
    </div>
    <div class="operation-record">
      <span v-if="prescription.reviewer_name"
        >实际{{ prescription.status === 7 ? '退回' : '审方' }}：<strong>{{
          prescription.reviewer_name
        }}</strong>
        · {{ prescription.reviewer_username }} · {{ prescription.reviewer_role_name }}</span
      >
      <span v-if="prescription.dispense_operator"
        >实际发药：<strong>{{ prescription.dispense_operator.name }}</strong> ·
        {{ prescription.dispense_operator.username }} ·
        {{ prescription.dispense_operator.role_name }}</span
      >
      <span v-if="prescription.status === 7" class="returned-reason"
        >退回原因：{{ prescription.invalid_reason }}</span
      >
      <span v-if="ready && prescription.inventory_status !== 'reserved'" class="returned-reason">{{
        prescription.inventory_message || '库存未成功预占'
      }}</span>
    </div>
  </section>
</template>
<style scoped lang="scss">
  .pharmacy-action-bar {
    display: flex;
    flex-direction: column;
    grid-row: 2;
    grid-column: 2;
    min-width: 0;
    padding: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  .action-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 20px;
    align-items: center;
    min-height: 52px;
    padding: 8px 14px;
  }

  .staff-field {
    display: flex;
    gap: 8px;
    align-items: center;
    min-width: 0;
    font-size: 13px;
  }

  .staff-field > label,
  .staff-field > span {
    flex-shrink: 0;
    color: var(--el-text-color-secondary);
  }

  .staff-select {
    width: 132px;
  }

  .staff-select :deep(.el-select__wrapper) {
    padding-left: 6px;
    background: transparent;
    box-shadow: none;
  }

  .staff-select :deep(.el-select__wrapper.is-focused),
  .staff-select :deep(.el-select__wrapper:hover) {
    box-shadow: 0 0 0 1px var(--el-color-primary) inset;
  }

  .staff-account {
    margin-left: 14px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .dispensing-field strong {
    font-weight: 400;
  }

  .action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    margin-left: auto;
  }

  .action-buttons .el-button {
    margin-left: 0;
  }

  .operation-record {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
    padding: 0 14px 8px;
    font-size: 11px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
    overflow-wrap: anywhere;
  }

  .operation-record strong {
    font-weight: 500;
    color: var(--el-text-color-regular);
  }

  .operation-record:empty {
    display: none;
  }

  .returned-reason {
    color: var(--el-color-warning);
  }

  @media (width <= 850px) {
    .pharmacy-action-bar {
      grid-row: auto;
      grid-column: 1;
    }

    .action-strip {
      gap: 8px 12px;
    }

    .action-buttons {
      justify-content: flex-end;
      width: 100%;
    }
  }
</style>
