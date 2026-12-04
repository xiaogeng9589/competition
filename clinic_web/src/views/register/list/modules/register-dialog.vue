<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'view' ? '就诊详情' : serviceLabel"
    :width="showCompanionWindow ? '1060px' : '740px'"
    align-center
    append-to-body
    :close-on-click-modal="dialogType === 'view'"
    :show-close="false"
    class="register-unified-dialog"
  >
    <div class="register-dialog-stage">
      <Transition name="companion-pop">
        <aside
          v-if="showCompanionWindow && companionPatient"
          class="patient-companion-window"
          aria-label="患者档案与会员信息"
        >
          <header class="companion-header">
            <div class="companion-identity">
              <span class="companion-avatar" :class="{ female: companionPatient.gender === 2 }">
                {{ companionPatient.name?.slice(0, 1) || '患' }}
              </span>
              <div class="companion-title-block">
                <div class="companion-name-row">
                  <strong class="companion-name">{{ companionPatient.name }}</strong>
                  <span class="companion-tag">
                    {{ companionPatient.gender === 2 ? '女' : '男' }}
                    <template v-if="getPatientAge(companionPatient) != null">
                      · {{ getPatientAge(companionPatient) }}岁
                    </template>
                  </span>
                </div>
                <span class="companion-phone">
                  {{ companionPatient.phone ? maskPhone(companionPatient.phone) : '未填写手机号' }}
                </span>
              </div>
            </div>
            <ElButton
              text
              circle
              size="small"
              class="dialog-close-btn"
              aria-label="收起患者档案弹窗"
              @click="companionDismissed = true"
            >
              <ElIcon :size="15"><Close /></ElIcon>
            </ElButton>
          </header>

          <div
            v-if="!selectedPatientInfo && matchedPreviewPatient && dialogType !== 'view'"
            class="companion-match-banner"
          >
            <span>已匹配到档案库中同名患者</span>
            <ElButton
              type="primary"
              size="small"
              @click="selectPatientName(matchedPreviewPatient)"
            >
              关联此患者
            </ElButton>
          </div>

          <ElScrollbar class="companion-scroll">
            <div class="companion-body">
              <!-- 会员信息卡片 -->
              <div class="companion-member-card" :class="companionMemberInfo.tierClass">
                <div class="member-card-top">
                  <span class="member-badge">{{ companionMemberInfo.level }}</span>
                  <span class="member-no">{{ companionMemberInfo.cardNo }}</span>
                </div>
                <div class="member-metrics">
                  <div class="member-metric">
                    <strong>{{ companionMemberInfo.visitCount }}</strong>
                    <span>就诊次数</span>
                  </div>
                  <div class="member-metric">
                    <strong>¥{{ companionMemberInfo.totalSpend }}</strong>
                    <span>累计消费</span>
                  </div>
                  <div class="member-metric">
                    <strong>{{ companionMemberInfo.points }}</strong>
                    <span>可用积分</span>
                  </div>
                </div>
              </div>

              <!-- 过敏史重点提醒 -->
              <div v-if="companionPatient.allergy_history" class="companion-allergy-alert">
                <span class="allergy-label">过敏史</span>
                <p>{{ companionPatient.allergy_history }}</p>
              </div>

              <!-- 患者其他信息 -->
              <div class="companion-section">
                <div class="companion-section-title">
                  <span>患者档案</span>
                  <ElButton
                    v-if="
                      dialogType !== 'view' &&
                      selectedPatientInfo &&
                      patientPanelMode === 'view'
                    "
                    link
                    type="primary"
                    size="small"
                    :disabled="submitting || patientSaving"
                    @click="startEditPatient"
                  >
                    编辑资料
                  </ElButton>
                </div>
                <dl class="companion-info-list">
                  <div>
                    <dt>出生日期</dt>
                    <dd>{{ companionPatient.birth_date || '—' }}</dd>
                  </div>
                  <div>
                    <dt>身高体重</dt>
                    <dd>
                      {{
                        companionPatient.height || companionPatient.weight
                          ? `${companionPatient.height || '-'}cm / ${companionPatient.weight || '-'}kg`
                          : '—'
                      }}
                    </dd>
                  </div>
                  <div>
                    <dt>医保号</dt>
                    <dd>{{ companionPatient.insurance_no || '—' }}</dd>
                  </div>
                  <div>
                    <dt>身份证号</dt>
                    <dd>{{ companionPatient.id_card || '—' }}</dd>
                  </div>
                  <div>
                    <dt>家庭住址</dt>
                    <dd>{{ companionPatient.address || '—' }}</dd>
                  </div>
                  <div>
                    <dt>既往病史</dt>
                    <dd>{{ companionPatient.past_history || '无' }}</dd>
                  </div>
                </dl>
              </div>

              <!-- 近期就诊记录 -->
              <div class="companion-section" v-loading="historyLoading">
                <div class="companion-section-title">
                  <span>近期就诊</span>
                  <span class="section-count">{{ visitHistoryList.length }} 条</span>
                </div>
                <div v-if="visitHistoryList.length" class="companion-history-list">
                  <div
                    v-for="record in visitHistoryList.slice(0, 5)"
                    :key="record.id"
                    class="visit-history-card"
                  >
                    <div class="visit-history-head">
                      <span>{{ formatHistoryDate(record.visit_time || record.created_at) }}</span>
                      <ElTag size="small" type="info">{{
                        record.department?.name || '未分科'
                      }}</ElTag>
                    </div>
                    <div class="visit-history-meta">
                      <span>{{ record.doctor?.real_name || record.doctor?.name || '未知医生' }}</span>
                      <strong>¥{{ getVisitRecordFee(record).toFixed(2) }}</strong>
                    </div>
                    <div class="visit-history-diagnosis">
                      {{
                        record.diagnosis ||
                        record.chief_complaint ||
                        record.complaint ||
                        '暂无诊疗摘要'
                      }}
                    </div>
                  </div>
                </div>
                <div v-else-if="!historyLoading" class="companion-empty-text">暂无历史就诊记录</div>
              </div>
            </div>
          </ElScrollbar>
        </aside>
      </Transition>

      <div class="register-dialog-shell">
        <header class="register-unified-header">
          <div class="header-left-group">
            <span class="register-dialog-title">{{
              dialogType === 'view' ? '就诊详情' : serviceLabel
            }}</span>
            <ElButton
              v-if="companionPatient && companionDismissed"
              text
              bg
              size="small"
              type="primary"
              @click="companionDismissed = false"
            >
              展开患者档案
            </ElButton>
            <div
              v-if="dialogType !== 'view' && selectedPatientInfo && patientPanelMode === 'view'"
              class="patient-side-actions"
            >
              <ElButton
                text
                bg
                size="small"
                type="primary"
                :disabled="submitting || patientSaving"
                @click="startEditPatient"
                >编辑资料</ElButton
              >
            </div>
          </div>

          <div class="header-right-group">
            <ArtPillTabs
              v-if="dialogType !== 'view'"
              v-model="serviceMode"
              :items="serviceTabs"
              size="small"
              class="registration-mode-tabs"
              aria-label="挂号或预约"
            />
            <ElButton
              text
              circle
              class="dialog-close-btn"
              aria-label="关闭挂号弹窗"
              :disabled="submitting || patientSaving"
              @click="dialogVisible = false"
              ><ElIcon :size="18"><Close /></ElIcon
            ></ElButton>
          </div>
        </header>

        <ElScrollbar class="register-unified-scroll">
          <div class="register-dialog-layout">
            <section class="registration-col patient-info-col">
              <ElForm
                class="patient-profile-form"
                label-position="left"
                label-width="74px"
                require-asterisk-position="right"
                :model="patientProfileForm"
              >
              <ElFormItem label="姓名" required>
                <div class="name-gender-inline">
                  <ElInput
                    v-if="patientPanelMode === 'edit' || dialogType === 'view'"
                    v-model="patientProfileForm.name"
                    :disabled="isPatientNameDisabled"
                    aria-label="患者姓名"
                    placeholder="请输入"
                  />
                  <ElAutocomplete
                    v-else
                    v-model="patientProfileForm.name"
                    :disabled="isPatientNameDisabled"
                    :fetch-suggestions="fetchPatientNameSuggestions"
                    :trigger-on-focus="false"
                    :debounce="250"
                    aria-label="患者姓名"
                    placeholder="搜索或输入新患者"
                    @input="handlePatientNameInput"
                    @select="selectPatientName"
                  >
                    <template #suffix>
                      <button
                        v-if="selectedPatientInfo && !isPatientNameDisabled"
                        type="button"
                        class="clear-patient-btn"
                        title="清除已选患者"
                        aria-label="清除已选患者"
                        @click.stop="clearSelectedPatient"
                      >
                        <ElIcon :size="12"><Close /></ElIcon>
                      </button>
                    </template>
                    <template #default="{ item }">
                      <div class="patient-option">
                        <span>{{ item.name }}</span>
                        <span class="meta"
                          >{{
                            getPatientAge(item as PatientOption) != null
                              ? `${getPatientAge(item as PatientOption)}岁`
                              : ''
                          }}
                          {{ getGenderText(item.gender) }}
                          {{ item.phone ? maskPhone(item.phone) : '' }}</span
                        >
                      </div>
                    </template>
                  </ElAutocomplete>
                  <div
                    class="segmented-control"
                    :class="{ 'is-disabled': isPatientProfileDisabled }"
                    role="radiogroup"
                    aria-label="患者性别"
                  >
                    <button
                      v-for="opt in genderOptions"
                      :key="opt.value"
                      type="button"
                      class="segmented-btn"
                      :class="{ 'is-active': patientProfileForm.gender === opt.value }"
                      :disabled="isPatientProfileDisabled"
                      @click="patientProfileForm.gender = opt.value"
                    >
                      {{ opt.label }}
                    </button>
                  </div>
                </div>
              </ElFormItem>

              <ElFormItem label="年龄" required>
                <div class="age-input">
                  <ElInputNumber
                    v-model="patientProfileForm.age"
                    :disabled="isPatientProfileDisabled"
                    :min="0"
                    :max="150"
                    :precision="0"
                    :controls="false"
                    aria-label="患者年龄"
                    @change="clearPatientBirthday"
                  /><span>岁</span
                  ><ElInputNumber
                    v-model="patientProfileForm.age_months"
                    :disabled="isPatientProfileDisabled"
                    :min="0"
                    :max="11"
                    :precision="0"
                    :controls="false"
                    aria-label="患者年龄月"
                    @change="clearPatientBirthday"
                  /><span>月</span>
                </div>
              </ElFormItem>

              <ElFormItem label="生日">
                <ElDatePicker
                  v-model="patientProfileForm.birth_date"
                  :disabled="isPatientProfileDisabled"
                  type="date"
                  value-format="YYYY-MM-DD"
                  :disabled-date="(date: Date) => date.getTime() > Date.now()"
                  aria-label="患者生日"
                  placeholder="请选择日期"
                  @change="syncPatientAgeFromBirthday"
                />
              </ElFormItem>

              <ElFormItem label="手机号码" required>
                <ElInput
                  v-model="patientProfileForm.phone"
                  :disabled="isPatientProfileDisabled"
                  maxlength="20"
                  aria-label="患者手机号"
                  placeholder="建议填写，以区分同名患者"
                />
              </ElFormItem>

              <ElFormItem label="家庭住址">
                <ElInput
                  v-model="patientProfileForm.address"
                  :disabled="isPatientProfileDisabled"
                  aria-label="患者地址"
                  placeholder="请输入"
                />
              </ElFormItem>

              <ElFormItem label="身高体重">
                <div class="two-col-inline">
                  <div class="unit-input">
                    <ElInput
                      v-model="patientProfileForm.height"
                      :disabled="isPatientProfileDisabled"
                      maxlength="10"
                      aria-label="患者身高"
                      placeholder="身高"
                    />
                    <span class="unit-suffix">cm</span>
                  </div>
                  <div class="unit-input">
                    <ElInput
                      v-model="patientProfileForm.weight"
                      :disabled="isPatientProfileDisabled"
                      maxlength="10"
                      aria-label="患者体重"
                      placeholder="体重"
                    />
                    <span class="unit-suffix">kg</span>
                  </div>
                </div>
              </ElFormItem>

              <ElFormItem label="身份证号">
                <ElInput
                  v-model="patientProfileForm.id_card"
                  :disabled="isPatientProfileDisabled"
                  maxlength="20"
                  placeholder="请输入"
                />
              </ElFormItem>

              <ElFormItem label="医保号">
                <ElInput
                  v-model="patientProfileForm.insurance_no"
                  :disabled="isPatientProfileDisabled"
                  maxlength="50"
                  placeholder="请输入"
                />
              </ElFormItem>

              <ElFormItem label="过敏史">
                <ElInput
                  v-model="patientProfileForm.allergy_history"
                  :disabled="isPatientProfileDisabled"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 3 }"
                  placeholder="请输入"
                />
              </ElFormItem>

              <ElFormItem label="既往病史">
                <ElInput
                  v-model="patientProfileForm.past_history"
                  :disabled="isPatientProfileDisabled"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 3 }"
                  placeholder="请输入"
                />
              </ElFormItem>
            </ElForm>
          </section>

          <section class="registration-col registration-info-col">
            <ElForm
              ref="formRef"
              class="register-main-form"
              label-position="left"
              label-width="74px"
              require-asterisk-position="right"
              :model="formData"
              :rules="rules"
              :validate-on-rule-change="false"
              :disabled="dialogType === 'view' || submitting || patientSaving"
            >
              <ElFormItem label="选择医生" prop="doctor_id">
                <div class="doctor-kind-inline">
                  <ElSelect
                    v-model="formData.doctor_id"
                    placeholder="请选择医生"
                    filterable
                    :filter-method="handleDoctorFilter"
                    clearable
                    aria-label="选择医生"
                  >
                    <ElOption
                      v-for="item in filteredDoctorList"
                      :key="item.id"
                      :label="item.real_name"
                      :value="item.id"
                    />
                  </ElSelect>
                  <div
                    class="segmented-control"
                    :class="{ 'is-disabled': isPatientNameDisabled }"
                    role="radiogroup"
                    aria-label="初诊或复诊"
                  >
                    <button
                      v-for="kind in visitKindOptions"
                      :key="kind"
                      type="button"
                      class="segmented-btn"
                      :class="{ 'is-active': formData.visit_kind === kind }"
                      :disabled="isPatientNameDisabled"
                      @click="formData.visit_kind = kind"
                    >
                      {{ kind }}
                    </button>
                  </div>
                </div>
              </ElFormItem>

              <ElFormItem
                :label="serviceMode === 'appointment' ? '预约时间' : '就诊时间'"
                prop="time_period"
                required
              >
                <ElPopover
                  v-model:visible="visitPickerOpen"
                  trigger="click"
                  placement="bottom-start"
                  :width="520"
                  :disabled="isVisitPickerDisabled"
                  popper-class="visit-datetime-popover"
                  @before-enter="syncVisitCalendarCursor"
                >
                  <template #reference>
                    <button
                      type="button"
                      class="visit-datetime-trigger"
                      :class="{ 'is-open': visitPickerOpen, 'is-disabled': isVisitPickerDisabled }"
                      :disabled="isVisitPickerDisabled"
                      :aria-label="serviceMode === 'appointment' ? '预约日期与时间' : '就诊日期与时间'"
                    >
                      <ElIcon class="trigger-prefix-icon"><Calendar /></ElIcon>
                      <span class="trigger-value">
                        <span :class="{ 'is-placeholder': !formData.visit_date }">{{
                          formData.visit_date || '请选择日期'
                        }}</span>
                        <span class="trigger-sep">·</span>
                        <span :class="{ 'is-placeholder': !selectedVisitTimeText }">{{
                          selectedVisitTimeText ||
                          (bookingMode === 'period' && !directRegistration
                            ? '请选择班次'
                            : '请选择时段')
                        }}</span>
                      </span>
                      <ElIcon class="trigger-arrow" :class="{ 'is-open': visitPickerOpen }">
                        <ArrowDown />
                      </ElIcon>
                    </button>
                  </template>

                  <div class="visit-picker-panel">
                    <div class="visit-picker-calendar">
                      <div class="picker-cal-head">
                        <button
                          type="button"
                          class="cal-nav-btn"
                          :disabled="isPrevMonthDisabled"
                          aria-label="上个月"
                          @click="shiftVisitCalendarMonth(-1)"
                        >
                          <ElIcon><ArrowLeft /></ElIcon>
                        </button>
                        <span class="cal-month-label">{{ visitCalendarMonthLabel }}</span>
                        <div class="cal-head-right">
                          <button
                            type="button"
                            class="cal-today-btn"
                            @click="selectVisitDate(getTodayDate())"
                          >
                            今天
                          </button>
                          <button
                            type="button"
                            class="cal-nav-btn"
                            aria-label="下个月"
                            @click="shiftVisitCalendarMonth(1)"
                          >
                            <ElIcon><ArrowRight /></ElIcon>
                          </button>
                        </div>
                      </div>

                      <div class="picker-cal-weekdays">
                        <span v-for="day in calendarWeekdays" :key="day">{{ day }}</span>
                      </div>

                      <div class="picker-cal-grid">
                        <button
                          v-for="cell in visitCalendarDays"
                          :key="cell.date"
                          type="button"
                          class="cal-day-btn"
                          :class="{
                            'is-other-month': !cell.inMonth,
                            'is-today': cell.isToday,
                            'is-selected': formData.visit_date === cell.date
                          }"
                          :disabled="cell.disabled"
                          @click="selectVisitDate(cell.date)"
                        >
                          {{ cell.day }}
                        </button>
                      </div>
                    </div>

                    <div class="visit-picker-slots">
                      <div class="picker-slots-head">
                        <span class="slots-date-label">{{ selectedDateReadable }}</span>
                        <span class="slots-mode-tip">{{
                          serviceMode === 'appointment' ? '选择号源' : '选择时段'
                        }}</span>
                      </div>

                      <div v-if="serviceMode === 'register'" class="direct-period-list">
                        <button
                          v-for="period in directPeriods"
                          :key="period.key"
                          type="button"
                          class="slot-choice-btn"
                          :class="{
                            'is-active': !occupiesSlot && formData.time_period === period.key
                          }"
                          :disabled="isDirectPeriodExpired(period.key)"
                          @click="selectDirectPeriod(period.key)"
                        >
                          <span class="slot-choice-title">{{ period.label }}</span>
                          <span class="slot-choice-sub">{{ period.start }}-{{ period.end }}</span>
                        </button>

                        <div class="slot-section-divider">
                          <button
                            type="button"
                            class="specified-toggle-btn"
                            :class="{ 'is-active': occupiesSlot }"
                            @click="toggleSpecifiedSlotMode"
                          >
                            <span>指定时间，占用号源</span>
                            <span class="toggle-indicator">{{ occupiesSlot ? '已开启' : '展开' }}</span>
                          </button>
                        </div>
                      </div>

                      <div
                        v-if="!directRegistration"
                        v-loading="slotsLoading"
                        class="booking-slot-list"
                      >
                        <template v-if="bookingSlotOptions.length">
                          <button
                            v-for="slot in bookingSlotOptions"
                            :key="slot.key"
                            type="button"
                            class="slot-choice-btn"
                            :class="{ 'is-active': selectedBookingSlot === slot.key }"
                            :disabled="slot.remaining <= 0 || isBookingSlotExpired(slot)"
                            @click="selectBookingSlotOption(slot.key)"
                          >
                            <span class="slot-choice-title">{{ slot.label }}</span>
                            <span
                              class="slot-remaining-pill"
                              :class="{ 'is-full': slot.remaining <= 0 }"
                            >
                              {{ slot.remaining > 0 ? `余${slot.remaining}` : '已满' }}
                            </span>
                          </button>
                        </template>
                        <div v-else-if="!slotsLoading" class="picker-slots-empty">
                          {{ slotsEmptyReason || '该医生当天暂无可用号源' }}
                        </div>
                      </div>
                    </div>
                  </div>
                </ElPopover>
                <span
                  v-if="
                    !slotsLoading && !directRegistration && (slotsEmptyReason || !hasSchedule)
                  "
                  class="slots-hint"
                  >{{ slotsEmptyReason || '该医生当天暂无可用号源' }}</span
                >
              </ElFormItem>

              <ElFormItem label="诊查费" prop="fee">
                <div class="fee-input compact-field-sm">
                  <ElInputNumber
                    v-model="formData.fee"
                    :min="0"
                    :precision="2"
                    :step="1"
                    :controls="false"
                    aria-label="诊查费"
                  />
                  <span class="fee-suffix">元</span>
                </div>
              </ElFormItem>

              <ElFormItem label="预诊">
                <ElButton class="pre-diagnosis-btn" @click="openPreDiagnosisDialog">{{
                  preDiagnosisSummary ? '查看预诊信息（已填写）' : '查看预诊信息'
                }}</ElButton>
              </ElFormItem>

              <ElFormItem label="备注信息" prop="remark">
                <ElInput
                  v-model="formData.remark"
                  type="textarea"
                  :rows="3"
                  maxlength="100"
                  show-word-limit
                  aria-label="挂号备注"
                  placeholder="请输入备注信息"
                />
              </ElFormItem>
              <ElAlert
                v-if="serviceMode === 'appointment' && settingsReady && !bookingEnabled"
                title="诊所暂未开放预约"
                type="info"
                :closable="false"
              />
            </ElForm>
          </section>
        </div>
      </ElScrollbar>

      <footer class="register-unified-footer">
        <div class="footer-left-actions">
          <template v-if="patientPanelMode === 'edit' && dialogType !== 'view'">
            <ElButton
              v-if="selectedPatientInfo"
              :disabled="submitting || patientSaving"
              @click="cancelPatientProfileEdit"
              >取消修改</ElButton
            >
            <ElButton
              type="primary"
              plain
              :loading="patientSaving"
              :disabled="submitting"
              @click="savePatientProfile"
              >保存资料</ElButton
            >
          </template>
        </div>
        <div class="footer-right-actions">
          <ElButton :disabled="submitting || patientSaving" @click="dialogVisible = false">{{
            dialogType === 'view' ? '关闭' : '取消'
          }}</ElButton>
          <ElButton
            v-if="dialogType !== 'view'"
            type="primary"
            :loading="submitting"
            :disabled="
              patientSaving ||
              !settingsReady ||
              slotsLoading ||
              historyLoading ||
              (serviceMode === 'appointment' && !bookingEnabled)
            "
            @click="handleSubmit"
            >{{ serviceMode === 'appointment' ? '完成预约' : '完成挂号' }}</ElButton
          >
        </div>
      </footer>
      </div>
    </div>
    <ElDialog
      v-model="preDiagnosisVisible"
      title="预诊"
      width="520px"
      class="pre-diagnosis-dialog"
      append-to-body
      align-center
      :close-on-click-modal="false"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="min(420px, calc(75dvh - 140px))"
        ><div class="pre-diagnosis-panel">
          <div v-for="row in preDiagnosisRows" :key="row.key" class="pre-diagnosis-row">
            <div class="pre-diagnosis-label">{{ row.label }}</div>
            <div class="pre-diagnosis-content">
              <ElDatePicker
                v-if="row.key === 'onset_date'"
                v-model="preDiagnosisForm.onset_date"
                type="date"
                value-format="YYYY-MM-DD"
                style="width: 100%"
                placeholder="选填"
              />
              <ElInput
                v-else
                v-model="(preDiagnosisForm as any)[row.key]"
                type="textarea"
                :autosize="{ minRows: 1, maxRows: 3 }"
                placeholder=""
              />
            </div>
          </div> </div
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="preDiagnosisVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmPreDiagnosis">确定</ElButton>
      </template>
    </ElDialog>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick, onUnmounted } from 'vue'
  import { ElMessage } from 'element-plus'
  import { ArrowDown, ArrowLeft, ArrowRight, Calendar, Close } from '@element-plus/icons-vue'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddRegister, fetchGetAvailableSlots } from '@/api/register'
  import {
    fetchGetPatientList,
    fetchAddPatient,
    fetchUpdatePatient,
    fetchGetPatientVisitRecords
  } from '@/api/patient'
  import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import ArtPillTabs from '@/components/core/forms/art-pill-tabs/index.vue'

  type ServiceMode = 'register' | 'appointment'

  interface Props {
    visible: boolean
    type: string
    registerData?: Record<string, any>
    defaultServiceMode?: ServiceMode
    defaultVisitDate?: string
    defaultDoctorId?: number
    availableDoctors?: Array<{ id: number; real_name: string; departmentId?: number }>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit', data: { register_type: ServiceMode; visit_date: string }): void
  }

  type PatientPanelMode = 'view' | 'create' | 'edit'
  type PatientOption = {
    id: number
    name: string
    phone?: string
    age?: number
    age_months?: number | null
    real_time_age?: number
    gender?: number
    birth_date?: string
    height?: string | number | null
    weight?: string | number | null
    id_card?: string
    address?: string
    allergy_history?: string
    past_history?: string
    insurance_no?: string
    created_at?: string
    updated_at?: string
  }
  type DoctorOption = {
    id: number
    real_name: string
    phone?: string
    mobile?: string
    job_number?: string
    employee_no?: string
    work_no?: string
    pinyin?: string
    real_name_pinyin?: string
    spell?: string
    first_letter?: string
    py?: string
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()
  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })
  const dialogType = computed(() => props.type)
  const serviceMode = ref<ServiceMode>('register')
  const serviceLabel = computed(() => (serviceMode.value === 'appointment' ? '预约' : '挂号'))
  const serviceTabs = computed(() => [
    {
      label: '挂号',
      value: 'register',
      icon: 'ri:calendar-check-line',
      disabled: submitting.value || patientSaving.value
    },
    {
      label: '预约',
      value: 'appointment',
      icon: 'ri:calendar-schedule-line',
      disabled: submitting.value || patientSaving.value
    }
  ])
  const bookingEnabled = ref(true)
  const bookingMode = ref<'period' | 'interval'>('period')
  const bookingInterval = ref(30)
  const settingsReady = ref(false)
  let defaultRegistrationFee = 10

  const genderOptions = [
    { label: '男', value: 1 },
    { label: '女', value: 2 }
  ]
  const visitKindOptions = ['初诊', '复诊'] as const
  const isPatientNameDisabled = computed(
    () => dialogType.value === 'view' || submitting.value || patientSaving.value
  )
  const isPatientProfileDisabled = computed(
    () =>
      dialogType.value === 'view' ||
      patientPanelMode.value === 'view' ||
      submitting.value ||
      patientSaving.value
  )

  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? null)
  const currentUserId = computed(() => (userStore.info as any)?.id)

  const patientLoading = ref(false)
  const patientList = ref<PatientOption[]>([])
  const patientSearchCache = new Map<string, PatientOption[]>()
  const departmentList = ref<Array<{ id: number; name: string }>>([])
  const doctorList = ref<DoctorOption[]>([])
  const doctorSearchKeyword = ref('')
  const doctorDeptMap = ref<Record<number, number[]>>({})
  const departmentDoctorCache = new Map<number, DoctorOption[]>()
  const departmentDoctorPromiseCache = new Map<number, Promise<DoctorOption[]>>()
  let departmentLoadPromise: Promise<void> | null = null
  let doctorLoadPromise: Promise<void> | null = null
  let dialogOpenSeq = 0

  const matchedPreviewPatient = ref<PatientOption | null>(null)
  const companionDismissed = ref(false)
  const historyLoading = ref(false)
  const visitHistoryList = ref<any[]>([])
  const patientPanelMode = ref<PatientPanelMode>('view')
  const patientSaving = ref(false)
  const submitting = ref(false)
  const slotOptions = ref<
    Array<{
      period: string
      label: string
      time_range: string
      max: number
      used: number
      remaining: number
    }>
  >([])
  const slotsLoading = ref(false)
  const hasSchedule = ref(true)
  const occupiesSlot = ref(false)
  const directRegistration = computed(() => serviceMode.value === 'register' && !occupiesSlot.value)
  const currentTime = ref(new Date())
  const clockTimer = setInterval(() => {
    currentTime.value = new Date()
  }, 30000)
  onUnmounted(() => clearInterval(clockTimer))
  const directPeriods = [
    { key: 'am', label: '上午', start: '06:00', end: '12:00' },
    { key: 'pm', label: '下午', start: '12:00', end: '18:00' },
    { key: 'night', label: '晚上', start: '18:00', end: '23:59' }
  ]
  const isDirectPeriodExpired = (key: string) => {
    const period = directPeriods.find((item) => item.key === key)
    return (
      !!period &&
      !!formData.visit_date &&
      new Date(`${formData.visit_date}T${period.end}:00`) <= currentTime.value
    )
  }
  const syncDirectVisitTime = () => {
    const period = directPeriods.find((item) => item.key === formData.time_period)
    if (!period) return
    const today = getTodayDate()
    const now = new Date()
    const clock = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    formData.visit_time =
      formData.visit_date === today && clock >= period.start ? clock : period.start
  }
  const setDefaultDirectTime = () => {
    if (!formData.time_period || isDirectPeriodExpired(formData.time_period)) {
      formData.time_period =
        directPeriods.find((item) => !isDirectPeriodExpired(item.key))?.key || ''
    }
    syncDirectVisitTime()
  }
  const registrationTimeChoice = computed({
    get: () => (occupiesSlot.value ? 'specified' : formData.time_period),
    set: (value: string) => {
      occupiesSlot.value = value === 'specified'
      formData.time_period = occupiesSlot.value ? '' : value
      formData.visit_time = ''
      if (!occupiesSlot.value) syncDirectVisitTime()
      formRef.value?.clearValidate('time_period')
    }
  })
  const directTimeLabel = computed(() => {
    const period = directPeriods.find((item) => item.key === formData.time_period)
    if (!period) return ''
    const now = currentTime.value
    const clock = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    const start =
      formData.visit_date === getTodayDate() && clock >= period.start ? clock : period.start
    return `${start}-${period.end}`
  })
  const isBookingSlotExpired = (slot: { time: string; period: string }) => {
    const source = slotOptions.value.find((item) => item.period === slot.period)
    const end = slot.time || source?.time_range.split('-')[1]?.trim()
    return (
      !!end &&
      !!formData.visit_date &&
      new Date(`${formData.visit_date}T${end}:00`) <= currentTime.value
    )
  }

  const preDiagnosisVisible = ref(false)
  const preDiagnosisForm = reactive({
    allergy_history: '',
    auxiliary_exam: '',
    birth_history: '',
    chief_complaint: '',
    onset_date: '',
    infectious_history: '',
    family_history: '',
    past_history: '',
    personal_history: '',
    physical_exam: '',
    present_illness: ''
  })

  const preDiagnosisRows = [
    { key: 'allergy_history', label: '过敏史' },
    { key: 'auxiliary_exam', label: '辅助检查' },
    { key: 'birth_history', label: '出生史' },
    { key: 'chief_complaint', label: '主诉' },
    { key: 'onset_date', label: '发病日期' },
    { key: 'infectious_history', label: '流行病史' },
    { key: 'family_history', label: '家族史' },
    { key: 'past_history', label: '既往史' },
    { key: 'personal_history', label: '个人史' },
    { key: 'physical_exam', label: '体格检查' },
    { key: 'present_illness', label: '现病史' }
  ] as const
  const patientProfileForm = reactive({
    name: '',
    gender: 1,
    age: undefined as number | undefined,
    age_months: undefined as number | undefined,
    phone: '',
    birth_date: '',
    height: '',
    weight: '',
    id_card: '',
    insurance_no: '',
    address: '',
    allergy_history: '',
    past_history: ''
  })

  const formRef = ref<FormInstance>()
  const formData = reactive({
    patient_id: undefined as number | undefined,
    dept_id: undefined as number | undefined,
    doctor_id: undefined as number | undefined,
    visit_kind: '初诊',
    fee: 10,
    visit_date: '',
    time_period: '' as string,
    visit_time: '' as string,
    remark: '',
    pre_diagnosis: ''
  })

  const safeParsePreDiagnosis = (value: string) => {
    try {
      const parsed = JSON.parse(value)
      if (parsed && typeof parsed === 'object') return parsed
    } catch {
      return null
    }
    return null
  }

  const preDiagnosisSummary = computed(() => {
    const value = formData.pre_diagnosis
    if (!value) return ''
    const parsed = safeParsePreDiagnosis(value)
    if (parsed?.chief_complaint) return String(parsed.chief_complaint)
    return '已填写'
  })

  const openPreDiagnosisDialog = () => {
    const parsed = formData.pre_diagnosis ? safeParsePreDiagnosis(formData.pre_diagnosis) : null
    Object.assign(preDiagnosisForm, {
      allergy_history: parsed?.allergy_history ?? '',
      auxiliary_exam: parsed?.auxiliary_exam ?? '',
      birth_history: parsed?.birth_history ?? '',
      chief_complaint: parsed?.chief_complaint ?? '',
      onset_date: parsed?.onset_date ?? '',
      infectious_history: parsed?.infectious_history ?? '',
      family_history: parsed?.family_history ?? '',
      past_history: parsed?.past_history ?? '',
      personal_history: parsed?.personal_history ?? '',
      physical_exam: parsed?.physical_exam ?? '',
      present_illness: parsed?.present_illness ?? ''
    })
    preDiagnosisVisible.value = true
  }

  const confirmPreDiagnosis = () => {
    formData.pre_diagnosis = JSON.stringify({ ...preDiagnosisForm })
    preDiagnosisVisible.value = false
  }

  const rules = computed<FormRules>(() => {
    const baseRules: FormRules = {
      patient_id: [{ required: true, message: '请选择患者', trigger: 'change' }],
      doctor_id: [{ required: true, message: '请选择医生', trigger: 'change' }],
      fee: [{ required: true, message: '请填写费用', trigger: 'blur' }],
      visit_kind: [{ required: true, message: '请选择就诊类型', trigger: 'change' }],
      visit_date: [{ required: true, message: '请选择就诊日期', trigger: 'change' }],
      time_period: [
        {
          required: true,
          message: bookingMode.value === 'period' ? '请选择班次' : '请选择预约时间',
          trigger: 'submit'
        }
      ]
    }

    return baseRules
  })

  const getTodayDate = () => {
    const d = new Date()
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  }

  const maskPhone = (phone: string) => phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')

  const selectedPatientInfo = computed(() => {
    const selectedId = formData.patient_id
    if (!selectedId) return null
    const hit = patientList.value.find((item) => item.id === selectedId)
    if (hit) return hit
    const fallback = (props.registerData as any)?.patient
    return fallback && fallback.id === selectedId ? fallback : null
  })

  const companionPatient = computed<PatientOption | null>(
    () => selectedPatientInfo.value || matchedPreviewPatient.value
  )

  const showCompanionWindow = computed(() => !!companionPatient.value && !companionDismissed.value)

  const companionMemberInfo = computed(() => {
    const patient = companionPatient.value as any
    const visitCount = visitHistoryList.value.length
    const totalSpend = historyTotalFee.value
    const points = Number(patient?.points ?? Math.floor(totalSpend))
    let level = '普通会员'
    let tierClass = 'is-standard'
    if (patient?.member_level) {
      level = String(patient.member_level)
      tierClass = 'is-gold'
    } else if (totalSpend >= 500 || visitCount >= 5) {
      level = '黄金会员'
      tierClass = 'is-gold'
    } else if (visitCount >= 2 || totalSpend >= 150) {
      level = '银卡会员'
      tierClass = 'is-silver'
    }
    const cardNo = patient?.id ? `VIP-${String(patient.id).padStart(6, '0')}` : 'VIP-000000'
    return {
      level,
      tierClass,
      cardNo,
      visitCount,
      totalSpend: totalSpend.toFixed(2),
      points
    }
  })

  const getVisitRecordFee = (record: any) => {
    return Number(record?.fee || record?.register_fee || record?.register?.fee || 0)
  }

  const historyTotalFee = computed(() =>
    visitHistoryList.value.reduce((sum, record) => sum + getVisitRecordFee(record), 0)
  )

  const getGenderText = (gender?: number) => {
    if (gender === 1) return '男'
    if (gender === 2) return '女'
    if (gender === 0) return '未知'
    return ''
  }

  const getPatientAge = (patient?: PatientOption | null) => {
    if (!patient) return undefined
    return patient.real_time_age ?? patient.age
  }

  const formatHistoryDate = (value?: string) => {
    if (!value) return '--'
    const match = value.match(/(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/)
    if (match) return match[2] ? `${match[1]} ${match[2]}` : match[1]
    return value
  }

  const loadVisitHistory = async (targetPatientId?: number) => {
    const patientId = targetPatientId ?? companionPatient.value?.id
    if (!patientId) {
      visitHistoryList.value = []
      historyLoading.value = false
      return
    }

    historyLoading.value = true
    try {
      const res: any = await fetchGetPatientVisitRecords(patientId, { scope: 'current' })
      if (patientId !== companionPatient.value?.id) return
      visitHistoryList.value = res?.list || res || []
      if (dialogType.value !== 'view' && patientId === formData.patient_id) {
        formData.visit_kind = visitHistoryList.value.length ? '复诊' : '初诊'
      }
    } catch (error) {
      if (patientId !== companionPatient.value?.id) return
      console.error('加载就诊历史失败:', error)
      visitHistoryList.value = []
    } finally {
      if (patientId === companionPatient.value?.id) historyLoading.value = false
    }
  }

  const getAgeFromBirthday = (value: string) => {
    const match = value.match(/^(\d{4})-(\d{2})-(\d{2})/)
    if (!match) return null
    const birth = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    if (birth > today || Number.isNaN(birth.getTime())) return null
    const anniversary = (months: number) => {
      const target = new Date(birth.getFullYear(), birth.getMonth() + months, 1)
      const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate()
      target.setDate(Math.min(birth.getDate(), lastDay))
      return target
    }
    let months =
      (today.getFullYear() - birth.getFullYear()) * 12 + today.getMonth() - birth.getMonth()
    if (anniversary(months) > today) months--
    return { age: Math.floor(months / 12), age_months: months % 12 }
  }

  const clearPatientBirthday = () => {
    patientProfileForm.birth_date = ''
  }

  const syncPatientAgeFromBirthday = () => {
    const age = getAgeFromBirthday(patientProfileForm.birth_date || '')
    if (age) Object.assign(patientProfileForm, age)
  }

  const resetPatientProfileForm = (patient?: PatientOption | null) => {
    Object.assign(patientProfileForm, {
      name: patient?.name || '',
      gender: patient?.gender === 2 ? 2 : 1,
      age: getPatientAge(patient),
      age_months: patient?.age_months ?? undefined,
      phone: patient?.phone || '',
      birth_date: patient?.birth_date || '',
      height: patient?.height != null ? String(patient.height) : '',
      weight: patient?.weight != null ? String(patient.weight) : '',
      id_card: patient?.id_card || '',
      insurance_no: patient?.insurance_no || '',
      address: patient?.address || '',
      allergy_history: patient?.allergy_history || '',
      past_history: patient?.past_history || ''
    })
    syncPatientAgeFromBirthday()
  }

  const startEditPatient = () => {
    if (!selectedPatientInfo.value) return
    patientPanelMode.value = 'edit'
    resetPatientProfileForm(selectedPatientInfo.value)
  }

  const cancelPatientProfileEdit = () => {
    patientPanelMode.value = 'view'
    resetPatientProfileForm(selectedPatientInfo.value)
  }

  const upsertPatient = (patient: PatientOption) => {
    const index = patientList.value.findIndex((item) => item.id === patient.id)
    if (index >= 0) {
      patientList.value[index] = { ...patientList.value[index], ...patient }
    } else {
      patientList.value = [patient, ...patientList.value].slice(0, 20)
    }
  }

  const getOptionalValue = (value: string) => {
    const trimmed = value.trim()
    return trimmed || null
  }

  const savePatientProfile = async () => {
    if (patientSaving.value) return false
    if (!patientProfileForm.name.trim()) {
      ElMessage.warning('请填写患者姓名')
      return false
    }
    if (patientProfileForm.age == null && patientProfileForm.age_months == null) {
      ElMessage.warning('请填写年龄')
      return false
    }
    if (!patientProfileForm.phone.trim()) {
      ElMessage.warning('请填写手机号')
      return false
    }
    if (!clinicId.value && patientPanelMode.value === 'create') {
      ElMessage.error('当前用户未绑定诊所')
      return false
    }

    patientSaving.value = true
    try {
      const isCreate = patientPanelMode.value === 'create'
      const submitData: any = {
        name: patientProfileForm.name.trim(),
        gender: patientProfileForm.gender,
        age: patientProfileForm.age ?? 0,
        age_months: patientProfileForm.age_months ?? null,
        phone: patientProfileForm.phone.trim(),
        birth_date: getOptionalValue(patientProfileForm.birth_date),
        height: getOptionalValue(patientProfileForm.height),
        weight: getOptionalValue(patientProfileForm.weight),
        id_card: getOptionalValue(patientProfileForm.id_card),
        insurance_no: getOptionalValue(patientProfileForm.insurance_no),
        address: getOptionalValue(patientProfileForm.address),
        allergy_history: getOptionalValue(patientProfileForm.allergy_history),
        past_history: getOptionalValue(patientProfileForm.past_history)
      }

      let res: any
      if (isCreate) {
        res = await fetchAddPatient({ ...submitData, clinic_id: clinicId.value })
      } else if (selectedPatientInfo.value?.id) {
        res = await fetchUpdatePatient(selectedPatientInfo.value.id, submitData)
      } else {
        return false
      }

      const savedPatient = res?.patient
      if (!savedPatient?.id) {
        ElMessage.error('患者资料保存失败，请重试')
        return false
      }
      upsertPatient(savedPatient)
      formData.patient_id = savedPatient.id
      patientSearchCache.clear()
      patientPanelMode.value = 'view'
      resetPatientProfileForm(savedPatient || selectedPatientInfo.value)
      ElMessage.success(isCreate ? '患者建档成功并已选中' : '患者资料已更新')
      return true
    } catch (error) {
      console.error('保存患者资料失败:', error)
      return false
    } finally {
      patientSaving.value = false
    }
  }

  const normalizeKeyword = (keyword = '') => keyword.trim().toLowerCase()

  const getDoctorSearchText = (doctor: Record<string, any>) => {
    const fields = [
      doctor.real_name,
      doctor.phone,
      doctor.mobile,
      doctor.job_number,
      doctor.employee_no,
      doctor.work_no,
      doctor.pinyin,
      doctor.real_name_pinyin,
      doctor.spell,
      doctor.first_letter,
      doctor.py
    ]
    return fields
      .filter((item) => item != null && String(item).trim() !== '')
      .map((item) => String(item).toLowerCase())
      .join(' ')
  }

  const filteredDoctorList = computed(() => {
    const keyword = normalizeKeyword(doctorSearchKeyword.value)
    if (!keyword) return doctorList.value
    return doctorList.value.filter((doctor) => getDoctorSearchText(doctor).includes(keyword))
  })

  const handleDoctorFilter = (keyword: string) => {
    doctorSearchKeyword.value = keyword
  }

  const loadPatients = async (keyword = '', forceRefresh = false) => {
    const cacheKey = normalizeKeyword(keyword)
    if (!forceRefresh && patientSearchCache.has(cacheKey)) {
      patientList.value = patientSearchCache.get(cacheKey) || []
      return
    }

    patientLoading.value = true
    try {
      const params: any = {
        clinic_id: clinicId.value,
        size: 20
      }
      if (keyword) {
        params.name = keyword
      }
      const res = await fetchGetPatientList(params)
      const list = (res as any).list || []
      patientList.value = list
      patientSearchCache.set(cacheKey, list)
    } finally {
      patientLoading.value = false
    }
  }

  const getNormalizedDoctorId = () => {
    return formData.doctor_id
  }

  const getDoctorDefaultDeptId = (doctorId?: number) => {
    if (!doctorId) return undefined
    return doctorDeptMap.value[doctorId]?.[0]
  }

  const slotsEmptyReason = ref('')
  let slotsRequestSeq = 0

  const loadAvailableSlots = async () => {
    const seq = ++slotsRequestSeq
    if (!formData.doctor_id || !formData.visit_date) {
      slotOptions.value = []
      slotsEmptyReason.value = ''
      slotsLoading.value = false
      return
    }
    slotsLoading.value = true
    hasSchedule.value = true
    slotsEmptyReason.value = ''
    try {
      const res: any = await fetchGetAvailableSlots({
        doctor_id: formData.doctor_id,
        visit_date: formData.visit_date
      })
      if (seq !== slotsRequestSeq) return
      if (directRegistration.value && dialogType.value !== 'view') setDefaultDirectTime()
      if (res?.scheduled && res.slots?.length) {
        hasSchedule.value = true
        slotOptions.value = res.slots || []
        if (!slotOptions.value.length) {
          slotsEmptyReason.value = '该医生当天没有可用时段'
        } else if (slotOptions.value.every((s) => s.remaining <= 0)) {
          slotsEmptyReason.value = '该医生当天号源已全部约满'
        }
      } else {
        hasSchedule.value = false
        slotOptions.value = []
        slotsEmptyReason.value = ''
        if (directRegistration.value && dialogType.value !== 'view') {
          setDefaultDirectTime()
        }
      }
      // 如果当前选中的时段不在可选列表中，清空
      if (
        dialogType.value !== 'view' &&
        !directRegistration.value &&
        formData.time_period &&
        !slotOptions.value.find((s) => s.period === formData.time_period && s.remaining > 0)
      ) {
        formData.time_period = ''
        formData.visit_time = ''
      }
    } catch (error) {
      if (seq !== slotsRequestSeq) return
      console.error('加载号源失败:', error)
      slotOptions.value = []
      slotsEmptyReason.value = '号源加载失败，请重试'
    } finally {
      if (seq === slotsRequestSeq) slotsLoading.value = false
    }
  }

  const handleVisitDateChange = () => {
    formData.time_period = ''
    formData.visit_time = ''
    // 清除时段字段的验证提示，避免切换日期时触发校验影响体验
    formRef.value?.clearValidate('time_period')
    if (directRegistration.value) setDefaultDirectTime()
    loadAvailableSlots()
  }

  const bookingSlotOptions = computed(() => {
    return slotOptions.value.flatMap((slot) => {
      if (bookingMode.value === 'period') {
        return [
          {
            key: slot.period,
            period: slot.period,
            time: '',
            label: `${slot.label} ${slot.time_range}`,
            remaining: slot.remaining
          }
        ]
      }
      const [start, end] = slot.time_range.split('-').map((value) => {
        const [hour, minute] = value.trim().split(':').map(Number)
        return hour * 60 + minute
      })
      if (!Number.isFinite(start) || !Number.isFinite(end) || end <= start) return []
      const options = []
      for (let minute = start; minute < end; minute += bookingInterval.value) {
        const time = `${String(Math.floor(minute / 60)).padStart(2, '0')}:${String(minute % 60).padStart(2, '0')}`
        options.push({
          key: `${slot.period}:${time}`,
          period: slot.period,
          time,
          label: `${slot.label} ${time}`,
          remaining: slot.remaining
        })
      }
      return options
    })
  })

  const selectedBookingSlot = computed({
    get: () =>
      formData.time_period
        ? bookingMode.value === 'period'
          ? formData.time_period
          : `${formData.time_period}:${formData.visit_time}`
        : '',
    set: (key: string) => {
      const slot = bookingSlotOptions.value.find((item) => item.key === key)
      formData.time_period = slot?.period || ''
      formData.visit_time = slot?.time || ''
    }
  })

  const visitPickerOpen = ref(false)
  const isVisitPickerDisabled = computed(
    () => dialogType.value === 'view' || submitting.value || patientSaving.value
  )
  const calendarWeekdays = ['一', '二', '三', '四', '五', '六', '日']
  const visitCalendarCursor = ref(new Date())

  const formatDateKey = (date: Date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`

  const syncVisitCalendarCursor = () => {
    const base = formData.visit_date
      ? new Date(`${formData.visit_date}T00:00:00`)
      : new Date()
    visitCalendarCursor.value = Number.isNaN(base.getTime())
      ? new Date()
      : new Date(base.getFullYear(), base.getMonth(), 1)
  }

  const visitCalendarMonthLabel = computed(
    () =>
      `${visitCalendarCursor.value.getFullYear()}年${visitCalendarCursor.value.getMonth() + 1}月`
  )

  const isPrevMonthDisabled = computed(() => {
    const now = new Date()
    const curYear = visitCalendarCursor.value.getFullYear()
    const curMonth = visitCalendarCursor.value.getMonth()
    return curYear < now.getFullYear() || (curYear === now.getFullYear() && curMonth <= now.getMonth())
  })

  const shiftVisitCalendarMonth = (delta: number) => {
    const next = new Date(
      visitCalendarCursor.value.getFullYear(),
      visitCalendarCursor.value.getMonth() + delta,
      1
    )
    visitCalendarCursor.value = next
  }

  const visitCalendarDays = computed(() => {
    const year = visitCalendarCursor.value.getFullYear()
    const month = visitCalendarCursor.value.getMonth()
    const firstDay = new Date(year, month, 1)
    const startOffset = (firstDay.getDay() + 6) % 7
    const todayKey = getTodayDate()
    const todayStart = new Date(`${todayKey}T00:00:00`).getTime()
    const cells: Array<{
      date: string
      day: number
      inMonth: boolean
      isToday: boolean
      disabled: boolean
    }> = []

    for (let i = 0; i < 42; i++) {
      const current = new Date(year, month, 1 - startOffset + i)
      const dateKey = formatDateKey(current)
      cells.push({
        date: dateKey,
        day: current.getDate(),
        inMonth: current.getMonth() === month,
        isToday: dateKey === todayKey,
        disabled: current.getTime() < todayStart
      })
    }
    return cells
  })

  const selectedDateReadable = computed(() => {
    if (!formData.visit_date) return '请先选择日期'
    const date = new Date(`${formData.visit_date}T00:00:00`)
    if (Number.isNaN(date.getTime())) return formData.visit_date
    const weekNames = ['周日', '周一', '周二', '周三', '周四', '周五', '周六']
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${month}月${day}日 ${weekNames[date.getDay()]}`
  })

  const selectedVisitTimeText = computed(() => {
    if (directRegistration.value) {
      return directTimeLabel.value
    }
    const matched = bookingSlotOptions.value.find((item) => item.key === selectedBookingSlot.value)
    if (matched) return matched.label
    if (formData.time_period) {
      const periodLabel =
        directPeriods.find((item) => item.key === formData.time_period)?.label ||
        formData.time_period
      return formData.visit_time ? `${periodLabel} ${formData.visit_time}` : periodLabel
    }
    return ''
  })

  const selectVisitDate = (dateKey: string) => {
    if (formData.visit_date === dateKey) return
    formData.visit_date = dateKey
    syncVisitCalendarCursor()
    handleVisitDateChange()
  }

  const selectDirectPeriod = (periodKey: string) => {
    registrationTimeChoice.value = periodKey
    visitPickerOpen.value = false
  }

  const toggleSpecifiedSlotMode = () => {
    if (occupiesSlot.value) {
      occupiesSlot.value = false
      setDefaultDirectTime()
    } else {
      registrationTimeChoice.value = 'specified'
    }
  }

  const selectBookingSlotOption = (slotKey: string) => {
    selectedBookingSlot.value = slotKey
    formRef.value?.clearValidate('time_period')
    visitPickerOpen.value = false
  }

  watch(dialogVisible, (open) => {
    if (!open) visitPickerOpen.value = false
  })

  let patientNameSearchSeq = 0
  const syncMatchedPreview = (name: string, patients: PatientOption[]) => {
    if (formData.patient_id) {
      matchedPreviewPatient.value = null
      return
    }
    const exact = patients.find((item) => item.name.trim() === name) || null
    matchedPreviewPatient.value = exact
    if (exact) companionDismissed.value = false
  }

  const fetchPatientNameSuggestions = (
    keyword: string,
    callback: (items: Array<PatientOption & { value: string }>) => void
  ) => {
    const seq = ++patientNameSearchSeq
    const name = keyword.trim()
    if (!name) {
      matchedPreviewPatient.value = null
      return callback([])
    }
    const cacheKey = normalizeKeyword(name)
    const cached = patientSearchCache.get(cacheKey)
    if (cached) {
      syncMatchedPreview(name, cached)
      return callback(cached.map((item) => ({ ...item, value: item.name })))
    }
    void fetchGetPatientList({ clinic_id: clinicId.value, size: 20, name })
      .then((response) => {
        const patients: PatientOption[] = (response as any).list || []
        patientSearchCache.set(cacheKey, patients)
        if (seq === patientNameSearchSeq) {
          syncMatchedPreview(name, patients)
          callback(patients.map((item) => ({ ...item, value: item.name })))
        }
      })
      .catch((error) => {
        if (seq === patientNameSearchSeq) callback([])
        console.error('搜索患者姓名失败:', error)
      })
  }

  const handlePatientNameInput = (name: string | number) => {
    const text = String(name)
    if (!text.trim() || (matchedPreviewPatient.value && matchedPreviewPatient.value.name !== text.trim())) {
      matchedPreviewPatient.value = null
    }
    if (patientPanelMode.value !== 'view' || !formData.patient_id) return
    formData.patient_id = undefined
    patientPanelMode.value = 'create'
    resetPatientProfileForm(null)
    patientProfileForm.name = text
  }

  const selectPatientName = (patient: Record<string, any>) => {
    upsertPatient(patient as PatientOption)
    matchedPreviewPatient.value = null
    companionDismissed.value = false
    formData.patient_id = patient.id
    patientPanelMode.value = 'view'
    resetPatientProfileForm(patient as PatientOption)
  }

  const clearSelectedPatient = () => {
    formData.patient_id = undefined
    matchedPreviewPatient.value = null
    companionDismissed.value = false
    patientPanelMode.value = 'create'
    visitHistoryList.value = []
    if (dialogType.value !== 'view') {
      formData.visit_kind = '初诊'
    }
    resetPatientProfileForm(null)
  }

  const loadDepartments = async () => {
    if (departmentList.value.length) return
    if (departmentLoadPromise) return departmentLoadPromise

    departmentLoadPromise = fetchGetDepartmentList({})
      .then((res) => {
        departmentList.value = (res as any).list || []
      })
      .finally(() => {
        departmentLoadPromise = null
      })
    return departmentLoadPromise
  }

  const loadDepartmentDoctorsWithCache = async (deptId: number) => {
    if (departmentDoctorCache.has(deptId)) {
      return departmentDoctorCache.get(deptId) || []
    }
    if (departmentDoctorPromiseCache.has(deptId)) {
      return departmentDoctorPromiseCache.get(deptId) as Promise<DoctorOption[]>
    }

    const requestPromise = fetchGetDepartmentDoctors(deptId)
      .then((res) => {
        const list = (res as any).list || []
        departmentDoctorCache.set(deptId, list)
        return list
      })
      .finally(() => {
        departmentDoctorPromiseCache.delete(deptId)
      })

    departmentDoctorPromiseCache.set(deptId, requestPromise)
    return requestPromise
  }

  const loadAllDoctors = async () => {
    if (doctorList.value.length && Object.keys(doctorDeptMap.value).length) return
    if (doctorLoadPromise) return doctorLoadPromise

    doctorLoadPromise = (async () => {
      const allDoctors: DoctorOption[] = []
      const doctorSet = new Set<number>()
      const nextDoctorDeptMap: Record<number, number[]> = {}

      await Promise.all(
        departmentList.value.map(async (dept) => {
          try {
            const list = await loadDepartmentDoctorsWithCache(dept.id)
            list.forEach((doctor: any) => {
              if (!nextDoctorDeptMap[doctor.id]) {
                nextDoctorDeptMap[doctor.id] = []
              }
              if (!nextDoctorDeptMap[doctor.id].includes(dept.id)) {
                nextDoctorDeptMap[doctor.id].push(dept.id)
              }
              if (!doctorSet.has(doctor.id)) {
                doctorSet.add(doctor.id)
                allDoctors.push(doctor)
              }
            })
          } catch (error) {
            console.error('加载科室医生失败:', error)
          }
        })
      )

      doctorDeptMap.value = nextDoctorDeptMap
      doctorList.value = allDoctors
    })().finally(() => {
      doctorLoadPromise = null
    })

    return doctorLoadPromise
  }

  const applyCurrentDoctorDefault = () => {
    if (!formData.doctor_id) {
      const currentDoctor = [props.defaultDoctorId, Number(currentUserId.value)].find((id) =>
        doctorList.value.some((doctor) => doctor.id === id)
      )
      const doctorId =
        currentDoctor ?? (doctorList.value.length === 1 ? doctorList.value[0].id : undefined)
      if (doctorId) {
        formData.doctor_id = doctorId
      }
    }
    if (formData.doctor_id && !formData.dept_id) {
      formData.dept_id = doctorDeptMap.value[formData.doctor_id]?.[0]
    }
  }

  const preloadCurrentDoctors = () => {
    if (!props.availableDoctors?.length) return
    doctorList.value = props.availableDoctors.map((doctor) => ({ ...doctor }))
    props.availableDoctors.forEach((doctor) => {
      if (doctor.departmentId && !doctorDeptMap.value[doctor.id]?.length) {
        doctorDeptMap.value[doctor.id] = [doctor.departmentId]
      }
    })
  }

  const initFormData = () => {
    const isView = props.type === 'view' && props.registerData
    matchedPreviewPatient.value = null
    companionDismissed.value = false
    patientPanelMode.value = isView ? 'view' : 'create'
    doctorSearchKeyword.value = ''
    settingsReady.value = false
    hasSchedule.value = true
    occupiesSlot.value = isView ? props.registerData?.occupies_slot !== false : false
    currentTime.value = new Date()
    serviceMode.value = isView
      ? props.registerData?.register_type === 'appointment'
        ? 'appointment'
        : 'register'
      : props.defaultServiceMode || 'register'

    if (isView) {
      Object.assign(formData, {
        patient_id: props.registerData?.patient_id,
        dept_id: props.registerData?.dept_id,
        doctor_id: props.registerData?.doctor_id,
        visit_kind: props.registerData?.visit_kind || '初诊',
        fee: Number(props.registerData?.fee ?? defaultRegistrationFee),
        visit_date: props.registerData?.visit_date || '',
        time_period: props.registerData?.time_period || '',
        visit_time: props.registerData?.visit_time || '',
        remark: props.registerData?.remark || '',
        pre_diagnosis: props.registerData?.pre_diagnosis || ''
      })
      resetPatientProfileForm((props.registerData as any)?.patient || null)
      return
    }

    Object.assign(formData, {
      patient_id: undefined,
      dept_id: undefined,
      doctor_id: undefined,
      visit_kind: '初诊',
      fee: defaultRegistrationFee,
      visit_date:
        props.defaultVisitDate && props.defaultVisitDate >= getTodayDate()
          ? props.defaultVisitDate
          : getTodayDate(),
      time_period: '',
      visit_time: '',
      remark: '',
      pre_diagnosis: ''
    })
    slotOptions.value = []
    slotsEmptyReason.value = ''
    if (directRegistration.value) setDefaultDirectTime()

    resetPatientProfileForm(null)
  }

  watch(
    () => serviceMode.value,
    () => {
      // 切换板块时保留患者、医生和日期，重新选择该板块的号源。
      if (dialogType.value !== 'view') {
        formData.time_period = ''
        formData.visit_time = ''
        if (directRegistration.value) setDefaultDirectTime()
        nextTick(() => formRef.value?.clearValidate())
      }
    }
  )

  watch(
    () => formData.patient_id,
    (patientId) => {
      patientPanelMode.value = patientId || dialogType.value === 'view' ? 'view' : 'create'
      if (patientId) {
        matchedPreviewPatient.value = null
        companionDismissed.value = false
        resetPatientProfileForm(selectedPatientInfo.value)
      }
    }
  )

  watch(
    () => companionPatient.value?.id,
    (patientId) => {
      loadVisitHistory(patientId)
    }
  )

  watch(
    () => formData.doctor_id,
    (doctorId) => {
      const deptId = getDoctorDefaultDeptId(doctorId)
      if (deptId) {
        formData.dept_id = deptId
      } else if (!doctorId) {
        formData.dept_id = undefined
      }
      doctorSearchKeyword.value = ''
      // 医生变更时重新加载号源
      if (dialogType.value !== 'view') {
        formData.time_period = ''
        formData.visit_time = ''
      }
      formRef.value?.clearValidate('time_period')
      loadAvailableSlots()
    }
  )

  watch(
    () => [props.visible, props.type, props.registerData],
    async ([visible]) => {
      if (!visible) return
      const seq = ++dialogOpenSeq
      preloadCurrentDoctors()
      initFormData()
      if (props.type !== 'view') applyCurrentDoctorDefault()
      nextTick(() => formRef.value?.clearValidate())
      try {
        const [, , settings] = await Promise.all([
          loadPatients(),
          loadDepartments(),
          fetchClinicSettings()
        ])
        if (seq !== dialogOpenSeq) return
        if (settings) {
          bookingEnabled.value = settings.registration.booking_enabled
          bookingMode.value = settings.registration.booking_mode
          bookingInterval.value = Number(settings.registration.booking_interval)
          defaultRegistrationFee = Number(settings.registration.registration_fee)
          if (props.type !== 'view') formData.fee = defaultRegistrationFee
          settingsReady.value = true
        }
        await loadAllDoctors()
        if (seq !== dialogOpenSeq) return
        applyCurrentDoctorDefault()
        // 重新打开时默认医生可能未变，仍需恢复初始化时清空的号源。
        await nextTick()
        if (seq !== dialogOpenSeq) return
        await loadAvailableSlots()
      } catch (error) {
        console.error('加载初始化数据失败:', error)
        ElMessage.error('挂号设置加载失败，请关闭弹窗后重试')
      }
      nextTick(() => formRef.value?.clearValidate())
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value || submitting.value || patientSaving.value) return
    if (serviceMode.value === 'appointment' && !bookingEnabled.value) return

    currentTime.value = new Date()
    if (directRegistration.value && isDirectPeriodExpired(formData.time_period)) {
      ElMessage.warning('该就诊时段已结束，请重新选择')
      return
    }
    if (directRegistration.value) syncDirectVisitTime()
    if (!directRegistration.value) {
      const selected = bookingSlotOptions.value.find(
        (slot) => slot.key === selectedBookingSlot.value
      )
      if (selected && isBookingSlotExpired(selected)) {
        ElMessage.warning('该就诊时间已结束，请重新选择')
        return
      }
    }
    await formRef.value.validate(async (valid) => {
      if (!valid) return

      // 具体时间仅在按间隔预约时必选；按班次模式不要求手填时间。
      if (!formData.time_period) {
        ElMessage.warning('请选择时段')
        return
      }
      if ((directRegistration.value || bookingMode.value === 'interval') && !formData.visit_time) {
        ElMessage.warning('请选择就诊时间')
        return
      }

      submitting.value = true
      try {
        const doctorId = getNormalizedDoctorId()
        if (!doctorId) {
          ElMessage.warning('请选择医生')
          return
        }
        if (patientPanelMode.value !== 'view' && !(await savePatientProfile())) return
        if (!formData.patient_id) {
          ElMessage.warning('请选择患者或填写患者信息')
          return
        }

        const submitData = {
          patient_id: formData.patient_id,
          dept_id: formData.dept_id || getDoctorDefaultDeptId(doctorId),
          doctor_id: doctorId,
          type: '普通',
          register_type: serviceMode.value,
          visit_kind: formData.visit_kind,
          fee: formData.fee,
          visit_date: formData.visit_date,
          time_period: formData.time_period,
          visit_time: formData.visit_time || null,
          occupies_slot: serviceMode.value === 'appointment' || occupiesSlot.value,
          remark: formData.remark,
          pre_diagnosis: formData.pre_diagnosis
        }
        await fetchAddRegister(submitData)
        ElMessage.success(`${serviceLabel.value}成功`)

        dialogVisible.value = false
        emit('submit', { register_type: serviceMode.value, visit_date: formData.visit_date })
      } catch (error) {
        console.error('提交失败:', error)
      } finally {
        submitting.value = false
      }
    })
  }
</script>

<style scoped lang="scss">
  .register-dialog-stage {
    display: flex;
    gap: 14px;
    align-items: stretch;
    width: 100%;
    height: min(590px, calc(88dvh - 32px));
    min-height: 0;
  }

  .patient-companion-window {
    display: flex;
    flex: 0 0 306px;
    flex-direction: column;
    min-width: 0;
    height: 100%;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 16px;
    box-shadow: 0 24px 60px rgb(15 23 42 / 22%);
  }

  .companion-pop-enter-active,
  .companion-pop-leave-active {
    transition:
      opacity 0.22s ease,
      transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
  }

  .companion-pop-enter-from,
  .companion-pop-leave-to {
    opacity: 0;
    transform: translateX(18px) scale(0.98);
  }

  .companion-header {
    display: flex;
    flex-shrink: 0;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding: 14px 14px 12px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .companion-identity {
    display: flex;
    gap: 10px;
    align-items: center;
    min-width: 0;
  }

  .companion-avatar {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    font-size: 15px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: 10px;

    &.female {
      color: var(--el-color-danger);
      background: color-mix(in srgb, var(--el-color-danger) 12%, transparent);
    }
  }

  .companion-title-block {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  .companion-name-row {
    display: flex;
    gap: 6px;
    align-items: baseline;
    min-width: 0;
  }

  .companion-name {
    overflow: hidden;
    font-size: 15px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .companion-tag {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .companion-phone {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .companion-match-banner {
    display: flex;
    flex-shrink: 0;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding: 8px 14px;
    font-size: 12px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .companion-scroll {
    flex: 1;
    min-height: 0;
  }

  .companion-body {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 14px 16px 16px;
  }

  .companion-member-card {
    padding: 12px 14px;
    color: #fff;
    background: linear-gradient(125deg, var(--el-color-primary) 0%, var(--el-color-primary-light-3) 100%);
    border-radius: 12px;
    box-shadow: 0 8px 18px -6px color-mix(in srgb, var(--el-color-primary) 42%, transparent);

    &.is-gold {
      background: linear-gradient(125deg, #b45309 0%, #d97706 55%, #f59e0b 100%);
      box-shadow: 0 8px 18px -6px rgb(217 119 6 / 40%);
    }

    &.is-silver {
      background: linear-gradient(125deg, #334155 0%, #475569 55%, #64748b 100%);
      box-shadow: 0 8px 18px -6px rgb(71 85 105 / 38%);
    }
  }

  .member-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .member-badge {
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    background: rgb(255 255 255 / 20%);
    border-radius: 999px;
  }

  .member-no {
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: rgb(255 255 255 / 82%);
    letter-spacing: 0.04em;
  }

  .member-metrics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
  }

  .member-metric {
    display: flex;
    flex-direction: column;
    gap: 2px;

    strong {
      font-size: 14px;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
    }

    span {
      font-size: 11px;
      color: rgb(255 255 255 / 78%);
    }
  }

  .companion-allergy-alert {
    padding: 9px 11px;
    background: color-mix(in srgb, var(--el-color-warning) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-warning) 28%, transparent);
    border-radius: 10px;

    .allergy-label {
      display: inline-block;
      margin-bottom: 3px;
      font-size: 11px;
      font-weight: 600;
      color: var(--el-color-warning-dark-2);
    }

    p {
      margin: 0;
      font-size: 12px;
      line-height: 1.5;
      color: var(--el-text-color-primary);
    }
  }

  .companion-section {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .companion-section-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .section-count {
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .companion-info-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin: 0;
    font-size: 12px;

    > div {
      display: flex;
      gap: 10px;
      align-items: baseline;
      justify-content: space-between;
    }

    dt {
      flex-shrink: 0;
      color: var(--el-text-color-secondary);
    }

    dd {
      margin: 0;
      color: var(--el-text-color-primary);
      text-align: right;
      overflow-wrap: anywhere;
    }
  }

  .companion-history-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .companion-empty-text {
    padding: 14px 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-align: center;
  }

  .register-dialog-shell {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    height: 100%;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 16px;
    box-shadow: 0 24px 60px rgb(15 23 42 / 22%);
  }

  .register-unified-header {
    display: flex;
    flex-shrink: 0;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    height: 54px;
    padding: 0 20px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .header-left-group,
  .header-right-group {
    display: flex;
    gap: 12px;
    align-items: center;
    height: 100%;
  }

  .registration-mode-tabs {
    flex-shrink: 0;
  }

  .registration-mode-tabs :deep(.pill-track) {
    background: var(--el-fill-color-light);
  }

  .register-dialog-title {
    font-size: 15px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .dialog-close-btn {
    color: var(--el-text-color-secondary);

    &:hover {
      color: var(--el-text-color-primary);
      background: var(--el-fill-color-light);
    }
  }

  .register-unified-scroll {
    flex: 1;
    min-width: 0;
    min-height: 0;
  }

  .register-dialog-layout {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    align-items: start;
    padding: 20px 20px 10px;
    background: var(--el-bg-color);
  }

  .registration-col {
    min-width: 0;
  }

  .register-unified-footer {
    display: flex;
    flex-shrink: 0;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    height: 60px;
    padding: 0 20px;
    background: var(--el-bg-color);
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .footer-left-actions,
  .footer-right-actions {
    display: flex;
    gap: 10px;
    align-items: center;

    .el-button {
      min-width: 84px;
    }

    .el-button + .el-button {
      margin-left: 0;
    }
  }

  .side-tabs {
    display: flex;
    gap: 20px;
    align-items: center;
    height: 100%;
  }

  .side-tab {
    position: relative;
    display: inline-flex;
    align-items: center;
    height: 100%;
    padding: 0 2px;
    font-size: 14px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    transition: color 0.18s ease;

    &:hover {
      color: var(--el-text-color-primary);
    }
  }

  .side-tab.active {
    font-weight: 600;
    color: var(--el-color-primary);

    &::after {
      position: absolute;
      right: 0;
      bottom: 0;
      left: 0;
      height: 2px;
      content: '';
      background: var(--el-color-primary);
      border-radius: 2px 2px 0 0;
    }
  }

  .patient-side-actions {
    display: flex;
    gap: 6px;

    .el-button + .el-button {
      margin-left: 0;
    }
  }

  .registration-col :deep(.el-form-item) {
    margin-bottom: 18px;
  }

  .registration-col :deep(.el-form-item__label) {
    padding-right: 12px;
    font-size: 13px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
  }

  .registration-col :deep(.el-autocomplete),
  .registration-col :deep(.el-input),
  .registration-col :deep(.el-select),
  .registration-col :deep(.el-date-editor.el-input),
  .registration-col :deep(.el-input-number) {
    width: 100%;
    min-width: 0;
  }

  .registration-col :deep(.compact-field-sm) {
    width: 136px !important;
  }

  .registration-col :deep(.el-input__wrapper),
  .registration-col :deep(.el-select__wrapper) {
    min-height: 36px;
    border-radius: 6px;
  }

  .two-col-inline {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
  }

  .name-gender-inline {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 84px;
    gap: 6px;
    align-items: center;
    width: 100%;
  }

  .doctor-kind-inline {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 92px;
    gap: 6px;
    align-items: center;
    width: 100%;
  }

  .segmented-control {
    box-sizing: border-box;
    display: grid;
    grid-auto-columns: 1fr;
    grid-auto-flow: column;
    gap: 3px;
    align-items: stretch;
    width: 100%;
    height: 36px;
    padding: 3px;
    overflow: hidden;
    line-height: 1;
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;

    &.is-disabled {
      opacity: 0.65;
    }
  }

  .segmented-btn {
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    min-height: 0;
    padding: 0 4px;
    margin: 0;
    font-size: 12px;
    font-weight: 500;
    line-height: 1;
    color: var(--el-text-color-regular);
    white-space: nowrap;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;
    outline: none;
    transition: all 0.16s ease;

    &:hover:not(:disabled, .is-active) {
      color: var(--el-text-color-primary);
    }

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 2px rgb(15 23 42 / 10%);
    }

    &:disabled {
      cursor: not-allowed;
    }
  }

  .unit-input {
    display: flex;
    gap: 4px;
    align-items: center;
    width: 100%;
    min-width: 0;
    height: 36px;
    padding: 0 10px 0 4px;
    background: var(--el-fill-color-blank);
    border-radius: 6px;
    box-shadow: 0 0 0 1px var(--el-border-color) inset;
    transition: box-shadow var(--el-transition-duration-fast);

    &:hover {
      box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
    }

    &:focus-within {
      box-shadow: 0 0 0 1px var(--el-color-primary) inset;
    }

    .unit-suffix {
      flex-shrink: 0;
      font-size: 13px;
      color: var(--el-text-color-regular);
    }

    :deep(.el-input__wrapper) {
      min-height: 34px;
      padding: 0 6px;
      background: transparent;
      box-shadow: none;
    }

    &:has(.el-input.is-disabled) {
      color: var(--el-disabled-text-color);
      background: var(--el-disabled-bg-color);
      box-shadow: 0 0 0 1px var(--el-disabled-border-color) inset;
    }
  }

  .fee-input {
    display: flex;
    gap: 4px;
    align-items: center;
    height: 36px;
    padding: 0 10px 0 4px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-blank);
    border-radius: 6px;
    box-shadow: 0 0 0 1px var(--el-border-color) inset;
    transition: box-shadow var(--el-transition-duration-fast);

    &:hover {
      box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
    }

    &:focus-within {
      box-shadow: 0 0 0 1px var(--el-color-primary) inset;
    }

    .fee-suffix {
      flex-shrink: 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }

    .el-input-number {
      flex: 1;
      min-width: 0;
    }

    :deep(.el-input__wrapper) {
      min-height: 34px;
      padding: 0 6px;
      background: transparent;
      box-shadow: none;
    }

    :deep(.el-input__inner) {
      font-variant-numeric: tabular-nums;
      text-align: left;
    }

    &:has(.el-input.is-disabled) {
      color: var(--el-disabled-text-color);
      background: var(--el-disabled-bg-color);
      box-shadow: 0 0 0 1px var(--el-disabled-border-color) inset;
    }
  }

  .age-input {
    display: flex;
    align-items: center;
    width: 100%;
    min-width: 0;
    height: 36px;
    padding: 0 12px 0 6px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    background: var(--el-fill-color-blank);
    border-radius: 6px;
    box-shadow: 0 0 0 1px var(--el-border-color) inset;
    transition: box-shadow var(--el-transition-duration-fast);

    &:hover {
      box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
    }

    &:focus-within {
      box-shadow: 0 0 0 1px var(--el-color-primary) inset;
    }

    .el-input-number {
      flex: 1;
      min-width: 0;
    }

    :deep(.el-input__wrapper) {
      min-height: 34px;
      padding-right: 6px;
      padding-left: 6px;
      background: transparent;
      box-shadow: none;
    }

    :deep(.el-input.is-disabled .el-input__wrapper) {
      background: transparent;
      box-shadow: none;
    }

    &:has(.el-input.is-disabled) {
      color: var(--el-disabled-text-color);
      background: var(--el-disabled-bg-color);
      box-shadow: 0 0 0 1px var(--el-disabled-border-color) inset;
    }
  }

  .pre-diagnosis-btn {
    width: 100%;
    height: 36px;
    font-weight: 400;
    color: var(--el-color-primary);
    background: var(--el-fill-color-blank);
    border: 1px solid var(--el-border-color);
    border-radius: 6px;

    &:hover {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 5%, var(--el-fill-color-blank));
      border-color: var(--el-color-primary-light-5);
    }
  }

  .visit-datetime-trigger {
    box-sizing: border-box;
    display: flex;
    gap: 8px;
    align-items: center;
    width: 100%;
    min-height: 36px;
    padding: 0 11px;
    font-size: 14px;
    color: var(--el-text-color-regular);
    text-align: left;
    cursor: pointer;
    background: var(--el-fill-color-blank);
    border: 0;
    border-radius: 6px;
    outline: none;
    box-shadow: 0 0 0 1px var(--el-border-color) inset;
    transition: box-shadow var(--el-transition-duration-fast);

    &:hover:not(:disabled) {
      box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
    }

    &.is-open {
      box-shadow: 0 0 0 1px var(--el-color-primary) inset;
    }

    &.is-disabled {
      color: var(--el-disabled-text-color);
      cursor: not-allowed;
      background: var(--el-disabled-bg-color);
      box-shadow: 0 0 0 1px var(--el-disabled-border-color) inset;
    }
  }

  .trigger-prefix-icon {
    flex-shrink: 0;
    font-size: 14px;
    color: var(--el-text-color-placeholder);
  }

  .trigger-value {
    display: inline-flex;
    flex: 1;
    gap: 6px;
    align-items: center;
    min-width: 0;
    overflow: hidden;
    font-variant-numeric: tabular-nums;
    text-overflow: ellipsis;
    white-space: nowrap;

    .is-placeholder {
      color: var(--el-text-color-placeholder);
    }
  }

  .trigger-sep {
    color: var(--el-text-color-placeholder);
  }

  .trigger-arrow {
    flex-shrink: 0;
    font-size: 13px;
    color: var(--el-text-color-placeholder);
    transition: transform 0.18s ease;

    &.is-open {
      transform: rotate(180deg);
    }
  }

  :global(.visit-datetime-popover.el-popover) {
    max-width: calc(100vw - 24px);
    padding: 0 !important;
    overflow: hidden;
    border-radius: 12px !important;
  }

  .visit-picker-panel {
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
    min-height: 286px;
  }

  .visit-picker-calendar {
    padding: 14px 14px 12px;
    border-right: 1px solid var(--el-border-color-lighter);
  }

  .picker-cal-head {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .cal-month-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .cal-head-right {
    display: inline-flex;
    gap: 4px;
    align-items: center;
  }

  .cal-nav-btn,
  .cal-today-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 24px;
    padding: 0 6px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 6px;
    outline: none;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;

    &:hover:not(:disabled) {
      color: var(--el-color-primary);
      background: var(--el-fill-color-light);
    }

    &:disabled {
      color: var(--el-disabled-text-color);
      cursor: not-allowed;
    }
  }

  .cal-today-btn {
    font-weight: 500;
    color: var(--el-color-primary);
  }

  .picker-cal-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    margin-bottom: 4px;
    text-align: center;

    span {
      font-size: 11px;
      line-height: 24px;
      color: var(--el-text-color-secondary);
    }
  }

  .picker-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
  }

  .cal-day-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 30px;
    padding: 0;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 6px;
    outline: none;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;

    &:hover:not(:disabled, .is-selected) {
      color: var(--el-color-primary);
      background: var(--el-fill-color-light);
    }

    &.is-other-month {
      color: var(--el-text-color-placeholder);
    }

    &.is-today:not(.is-selected) {
      font-weight: 600;
      color: var(--el-color-primary);
      box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--el-color-primary) 42%, transparent);
    }

    &.is-selected {
      font-weight: 600;
      color: #fff;
      background: var(--el-color-primary);
    }

    &:disabled {
      color: var(--el-disabled-text-color);
      cursor: not-allowed;
      opacity: 0.45;
    }
  }

  .visit-picker-slots {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 14px 12px 12px;
  }

  .picker-slots-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 10px;
    margin-bottom: 10px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .slots-date-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .slots-mode-tip {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .direct-period-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .slot-section-divider {
    padding-top: 8px;
    margin-top: 4px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }

  .specified-toggle-btn {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 7px 10px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 0;
    border-radius: 7px;
    outline: none;
    transition:
      background-color 0.15s ease,
      color 0.15s ease;

    &:hover {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &.is-active {
      font-weight: 500;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    }
  }

  .toggle-indicator {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .booking-slot-list {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 6px;
    max-height: 200px;
    margin-top: 8px;
    overflow-y: auto;
  }

  .slot-choice-btn {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 8px 10px;
    font-size: 12px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 7px;
    outline: none;
    transition:
      background-color 0.15s ease,
      border-color 0.15s ease,
      color 0.15s ease;

    &:hover:not(:disabled, .is-active) {
      background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
      border-color: var(--el-color-primary-light-5);
    }

    &.is-active {
      color: #fff;
      background: var(--el-color-primary);
      border-color: var(--el-color-primary);

      .slot-choice-sub,
      .slot-remaining-pill {
        color: rgb(255 255 255 / 88%);
        background: rgb(255 255 255 / 18%);
      }
    }

    &:disabled {
      color: var(--el-disabled-text-color);
      cursor: not-allowed;
      background: var(--el-fill-color-extra-light);
      opacity: 0.6;
    }
  }

  .slot-choice-title {
    font-weight: 500;
  }

  .slot-choice-sub {
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .slot-remaining-pill {
    padding: 1px 6px;
    font-size: 11px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    border-radius: 999px;

    &.is-full {
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color);
    }
  }

  .picker-slots-empty {
    padding: 20px 8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-align: center;
  }

  .slots-hint {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    margin-top: 8px;
    font-size: 12px;
    line-height: 1.4;
    color: var(--el-color-warning);
    background: var(--el-color-warning-light-9);
    border-radius: 6px;
  }

  .slot-remaining {
    float: right;
    margin-left: 16px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .patient-option {
    display: flex;
    gap: 8px;
    justify-content: space-between;

    .meta {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .clear-patient-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    padding: 0;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: var(--el-fill-color);
    border: 0;
    border-radius: 50%;
    transition: all 0.16s ease;

    &:hover {
      color: var(--el-color-danger);
      background: var(--el-color-danger-light-9);
    }
  }

  .visit-history-count {
    margin-bottom: 12px;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  .visit-history-card {
    padding: 12px;
    margin-bottom: 10px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 8px;
  }

  .visit-history-head,
  .visit-history-meta {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  .visit-history-meta {
    margin-top: 6px;
    color: var(--el-text-color-secondary);
  }

  .visit-history-diagnosis {
    margin-top: 8px;
    font-size: 13px;
    line-height: 1.5;
    color: var(--el-text-color-regular);
  }

  .pre-diagnosis-panel {
    overflow: hidden;
    border: 1px solid var(--el-border-color-light);
    border-radius: 8px;
  }

  .pre-diagnosis-row {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr);
    border-bottom: 1px solid var(--el-border-color-light);

    &:last-child {
      border-bottom: 0;
    }
  }

  .pre-diagnosis-label {
    padding: 8px 10px;
    font-size: 13px;
    font-weight: 500;
    line-height: 30px;
    color: var(--el-text-color-regular);
    background: var(--el-fill-color-extra-light);
    border-right: 1px solid var(--el-border-color-light);
  }

  .pre-diagnosis-content {
    display: flex;
    align-items: stretch;
    min-width: 0;
    padding: 0;
  }

  .pre-diagnosis-content :deep(.el-textarea),
  .pre-diagnosis-content :deep(.el-date-editor) {
    flex: 1;
    width: 100%;
    min-width: 0;
  }

  .pre-diagnosis-content :deep(.el-textarea__inner),
  .pre-diagnosis-content :deep(.el-input__wrapper) {
    padding: 8px 10px;
    background: transparent;
    border-radius: 0;
    box-shadow: none;
  }

  .pre-diagnosis-content :deep(.el-textarea__inner) {
    min-height: 46px !important;
    resize: none;
  }

  .pre-diagnosis-content :deep(.el-input__wrapper) {
    min-height: 46px;
  }

  .pre-diagnosis-content :deep(.el-textarea__inner:hover),
  .pre-diagnosis-content :deep(.el-textarea__inner:focus),
  .pre-diagnosis-content :deep(.el-input__wrapper:hover),
  .pre-diagnosis-content :deep(.el-input__wrapper.is-focus) {
    box-shadow: inset 0 0 0 1px var(--el-color-primary);
  }

  :global(.pre-diagnosis-dialog.el-dialog) {
    max-width: calc(100vw - 32px);
  }

  :global(.register-unified-dialog.el-dialog) {
    display: flex;
    flex-direction: column;
    max-width: calc(100vw - 32px);
    max-height: calc(100dvh - 32px);
    padding: 0 !important;
    overflow: visible !important;
    background: transparent !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    transition: width 0.24s cubic-bezier(0.22, 1, 0.36, 1);
  }

  :global(.register-unified-dialog .el-dialog__header) {
    display: none;
  }

  :global(.register-unified-dialog .el-dialog__body) {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    padding: 0 !important;
    overflow: visible !important;
  }

  @media (width <= 960px) {
    .register-dialog-stage {
      flex-direction: column;
      height: auto;
      max-height: calc(88dvh - 32px);
      overflow-y: auto;
    }

    .patient-companion-window {
      flex: none;
      width: 100%;
      height: auto;
      max-height: 300px;
    }

    .register-dialog-shell {
      height: auto;
    }
  }

  @media (width <= 760px) {
    .register-dialog-layout {
      grid-template-columns: minmax(0, 1fr);
      gap: 20px;
    }
  }

  @media (width <= 600px) {
    .visit-picker-panel {
      grid-template-columns: minmax(0, 1fr);
    }

    .visit-picker-calendar {
      border-right: 0;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
  }
</style>
