<!-- 中间病历和处方组件 -->
<template>
  <div class="medical-record-container">
    <PatientHeaderBar
      v-if="isQuickMode || patient"
      v-model:age="quickAgeInput"
      v-model:form="quickForm"
      v-model:month="quickMonthInput"
      :editable="isNewQuickPatient"
      :draft="isQuickMode"
      :patient="patientProfile"
      :name-placeholder="quickNamePlaceholder"
      :fetch-suggestions="searchPatientsForAutocomplete"
      :format-gender="formatGender"
      @select-patient="handlePatientSelect"
      @delete-draft="handleDeleteDraft"
      @show-patient-detail="loadPatientDetail"
      @edit-patient="openPatientArchiveDialog"
    >
      <template #patient-popover>
        <div class="pi-container" v-loading="loadingPatientInfo">
          <ElScrollbar max-height="68vh">
            <div class="pi-header">
              <div class="pi-identity">
                <div class="pi-name-line">
                  <strong class="pi-name">{{
                    getProfileValue(['name', 'patient_name']) || '未命名患者'
                  }}</strong>
                  <span
                    class="pi-member-badge"
                    :class="{ 'is-vip': patientMemberLevel === '会员' }"
                  >
                    {{ patientMemberLevel }}
                  </span>
                  <span v-if="patientHeaderMeta" class="pi-meta">{{ patientHeaderMeta }}</span>
                </div>
                <div v-if="patientUnpaidAmount > 0" class="pi-unpaid-tip">
                  待结 / 欠费 ¥{{ patientUnpaidAmount.toFixed(2) }}
                </div>
              </div>
              <button class="pi-action-btn" type="button" @click="openPatientArchiveDialog">
                编辑
              </button>
            </div>

            <div class="pi-metrics">
              <div class="pi-metric-item">
                <span class="pi-metric-label">就诊次数</span>
                <strong class="pi-metric-value">{{ patientVisitCount }} 次</strong>
              </div>
              <div class="pi-metric-item">
                <span class="pi-metric-label">累计消费</span>
                <strong class="pi-metric-value">¥{{ patientTotalAmount.toFixed(2) }}</strong>
              </div>
              <div class="pi-metric-item">
                <span class="pi-metric-label">会员积分</span>
                <strong class="pi-metric-value is-accent">{{ patientPoints }} 分</strong>
              </div>
              <div class="pi-metric-item">
                <span class="pi-metric-label">最近到诊</span>
                <strong class="pi-metric-value">{{ patientLastVisitDate || '暂无' }}</strong>
              </div>
            </div>

            <div v-if="patientHealthTags.length" class="pi-tags">
              <span
                v-for="tag in patientHealthTags"
                :key="tag"
                class="pi-tag"
                :class="{ 'is-danger': tag === '过敏史' }"
              >
                {{ tag }}
              </span>
            </div>

            <div class="pi-divider"></div>

            <div class="pi-grid">
              <div
                v-for="field in patientProfileFields"
                :key="field.key"
                class="pi-row"
                :class="{ 'pi-full': field.full }"
              >
                <span class="pi-label">{{ field.label }}</span>
                <span class="pi-val" :class="{ empty: !field.value, 'is-wrap': field.full }">
                  {{ field.value || '—' }}
                </span>
              </div>
            </div>

            <div class="pi-divider"></div>

            <div class="pi-clinical">
              <div class="pi-clinical-item" :class="{ 'is-alert': Boolean(patientAllergyHistory) }">
                <span class="pi-label">过敏史</span>
                <span class="pi-val is-wrap" :class="{ empty: !patientAllergyHistory }">
                  {{ patientAllergyHistory || '暂无记录' }}
                </span>
              </div>
              <div class="pi-clinical-item">
                <span class="pi-label">既往史</span>
                <span class="pi-val is-wrap" :class="{ empty: !patientPastHistory }">
                  {{ patientPastHistory || '暂无记录' }}
                </span>
              </div>
            </div>

            <template v-if="patientFamilyMembers.length">
              <div class="pi-divider"></div>
              <div class="pi-family">
                <span class="pi-label">家庭成员</span>
                <div class="pi-family-list">
                  <span
                    v-for="member in patientFamilyMembers"
                    :key="member.patient_id || member.name"
                    class="pi-family-chip"
                  >
                    {{ member.name }}<em v-if="member.relationship">（{{ member.relationship }}）</em>
                  </span>
                </div>
              </div>
            </template>
          </ElScrollbar>
        </div>
      </template>
    </PatientHeaderBar>

    <div v-if="patientArchiveDialogVisible" class="patient-archive-popover">
      <div class="patient-archive-header">
        <span>编辑患者档案</span>
        <div class="patient-archive-actions">
          <ElButton
            type="primary"
            size="small"
            :loading="patientArchiveSaving"
            @click="savePatientArchive"
          >
            保存
          </ElButton>
          <ElButton size="small" @click="closePatientArchiveDialog">取消</ElButton>
        </div>
      </div>

      <div class="patient-archive-form">
        <div class="form-grid">
          <label>姓名<span class="required">*</span></label>
          <ElInput v-model="patientArchiveForm.name" placeholder="请输入姓名" />

          <label>性别</label>
          <ElSelect
            v-model="patientArchiveForm.gender"
            popper-class="patient-archive-popper"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption label="男" :value="1" />
            <ElOption label="女" :value="2" />
          </ElSelect>

          <label>年龄</label>
          <div class="inline-field">
            <ElInputNumber
              v-model="patientArchiveAgeInput"
              :min="0"
              :max="150"
              :controls="false"
              placeholder="岁"
              class="age-num"
            />
            <span class="unit-suffix">岁</span>
            <ElInputNumber
              v-model="patientArchiveMonthInput"
              :min="0"
              :max="11"
              :controls="false"
              placeholder="月"
              class="age-num"
            />
            <span class="unit-suffix">月</span>
          </div>

          <label>手机号<span class="required">*</span></label>
          <ElInput v-model="patientArchiveForm.phone" placeholder="请输入手机号" maxlength="11" />

          <label>身份证号</label>
          <div class="inline-field span-4">
            <ElOption
              v-for="item in certTypeOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
            <ElInput v-model="patientArchiveForm.idCard" placeholder="请输入证件号" />
          </div>

          <label
            >生日<span
              v-if="patientArchiveBirthEstimated"
              class="estimated-birth-label"
              title="根据年龄和月龄推算，可核对后修改"
              >推算</span
            ></label
          >
          <ElDatePicker
            v-model="patientArchiveForm.birthDate"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="选择日期"
            popper-class="patient-archive-popper"
            @change="patientArchiveBirthEstimated = false"
          />

          <label>民族</label>
          <ElSelect
            v-model="patientArchiveForm.ethnicity"
            clearable
            filterable
            placeholder="请选择"
            popper-class="patient-archive-popper"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption
              v-for="item in ethnicityOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </ElSelect>

          <label>婚姻</label>
          <ElSelect
            v-model="patientArchiveForm.maritalStatus"
            clearable
            placeholder="请选择"
            popper-class="patient-archive-popper"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption
              v-for="item in maritalStatusOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </ElSelect>

          <label>身高</label>
          <ElInput v-model="patientArchiveForm.height">
            <template #suffix>cm</template>
          </ElInput>

          <label>体重</label>
          <ElInput v-model="patientArchiveForm.weight">
            <template #suffix>kg</template>
          </ElInput>

          <label>职业</label>
          <ElInput v-model="patientArchiveForm.occupation" placeholder="请输入职业" />

          <label>邮箱</label>
          <ElInput v-model="patientArchiveForm.email" placeholder="选填" />

          <label>微信</label>
          <ElInput v-model="patientArchiveForm.wechat" placeholder="选填" />

          <label>紧急联系人</label>
          <ElInput v-model="patientArchiveForm.guardianName" placeholder="选填" />
        </div>

        <div class="remark-field">
          <label>备注</label>
          <ElInput v-model="patientArchiveForm.remark" />
        </div>

        <div class="address-field">
          <label>地址</label>
          <ElCascader
            v-model="patientArchiveForm.regionCode"
            :options="regionOptions"
            :props="{ expandTrigger: 'hover' }"
            placeholder="省 / 市 / 区"
            clearable
            filterable
            popper-class="patient-archive-popper"
            :suffix-icon="OutpatientDropdownArrow"
          />
          <ElInput v-model="patientArchiveForm.addressDetail" />
        </div>
      </div>
    </div>

    <div v-if="showBlankWorkspace" class="medical-workspace-placeholder art-card-xs">
      <ElEmpty description="暂无接诊患者" :image-size="96" />
    </div>

    <!-- 病历和处方区域 -->
    <ElScrollbar
      v-else
      class="medical-cards-wrapper app-scrollbar"
      view-class="medical-cards-view"
      v-loading="loadingVisitData"
      element-loading-text="加载就诊记录中..."
      view-style="display: flex"
    >
      <!-- 小程序诊前补充与患者反馈提醒 -->
      <OutpatientPortalPrecheckBar
        v-if="activePortalPatientId && canViewPatientPortal"
        :items="portalItems"
        :readonly="isReadOnly"
        @apply-chief="applyPortalPrecheck('chiefComplaint', $event)"
        @apply-present="applyPortalPrecheck('presentIllness', $event)"
      />

      <RevisitPanel
        v-if="visitKind === '复诊'"
        v-model="revisit"
        :patient-id="Number(getPatientId(isQuickMode ? selectedExistingPatient : patient)) || undefined"
        :register-id="Number(getRegisterId(patient)) || undefined"
        :readonly="isReadOnly"
        :can-link-plan="canViewPatientPortal && canEditPatientPortal"
        :key="String(getPatientId(isQuickMode ? selectedExistingPatient : patient) || 0) + '/' + String(getRegisterId(patient) || 0)"
      />

      <!-- 写病历卡片 -->
      <div class="medical-record-card art-card-xs">
        <div class="card-header">
          <span class="card-title">
            <ArtSvgIcon icon="ri:stethoscope-line" class="card-title-icon" />
            <span>{{ $t('menus.outpatient.medicalRecord.title') }}</span>
          </span>
          <div class="header-actions">
            <MedicalFormatPicker
              :model-value="currentTemplate"
              :fields="fieldEnabledState"
              :disabled="isReadOnly || submittingVisit"
              @update:model-value="handleTemplateChange"
              @toggle="toggleFormatField"
            />
          </div>
        </div>
        <div class="card-content">
          <div class="editable-table">
            <div
              v-for="field in medicalRows"
              :key="field.key"
              class="table-row"
              :class="{
                'allergy-highlight': field.key === 'allergyHistory' && medicalRecord[field.key],
                'tcm-inspection-row': field.key === TCM_INSPECTION_FIELD_KEY,
                'pe-row-container': field.key === 'physicalExamination'
              }"
            >
              <div class="row-label">
                <ElIcon
                  v-if="field.key === 'allergyHistory' && medicalRecord[field.key]"
                  class="allergy-icon"
                  :size="16"
                  ><Warning
                /></ElIcon>
                {{ field.label }}<span v-if="field.required" class="required-mark">*</span>
              </div>
              <div
                v-if="field.key === 'chiefComplaint'"
                class="row-content chief-complaint-content"
                @click="handleFieldClick(field.key, $event)"
              >
                <ElInput
                  v-model="medicalRecord.chiefComplaint"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  :placeholder="field.placeholder"
                  :aria-label="field.label"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input chief-complaint-input"
                  @focus="handleFieldFocus(field.key, $event)"
                />
                <div
                  v-if="fieldEnabledState.onsetDate"
                  class="chief-complaint-onset"
                  @pointerdown.capture="activeQuickTermField = null"
                  @focusin.stop="activeQuickTermField = null"
                  @click.stop="activeQuickTermField = null"
                >
                  <span class="onset-date-label">发病日期：</span>
                  <ElDatePicker
                    v-model="medicalRecord.onsetDate"
                    type="date"
                    format="YYYY-MM-DD"
                    value-format="YYYY-MM-DD"
                    placeholder="请选择日期"
                    aria-label="发病日期"
                    placement="bottom-end"
                    popper-class="onset-date-popper"
                    :shortcuts="[{ text: '今天', value: () => new Date() }]"
                    :show-confirm="false"
                    :clearable="false"
                    :disabled-date="isFutureOnsetDate"
                    :disabled="isReadOnly"
                    class="borderless-input onset-date-picker"
                  />
                </div>
              </div>
              <div
                v-else-if="field.key === TCM_INSPECTION_FIELD_KEY"
                class="row-content tcm-single-content"
                @click="handleFieldClick(TCM_INSPECTION_FIELD_KEY, $event)"
              >
                <ElInput
                  v-model="tcmInspectionValue"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 4 }"
                  placeholder="请输入或选择望闻问切内容"
                  aria-label="望闻问切"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus(TCM_INSPECTION_FIELD_KEY, $event)"
                />
                <div class="tcm-inline-actions">
                  <ElButton
                    size="small"
                    text
                    :disabled="isReadOnly"
                    @click.stop="openTcmTermPanel($event)"
                  >
                    <ArtSvgIcon icon="ri:camera-line" class="mr-1" />舌面拍照
                  </ElButton>
                  <ElButton
                    size="small"
                    text
                    :disabled="isReadOnly"
                    @click.stop="openTcmTermPanel($event)"
                  >
                    <ArtSvgIcon icon="ri:pulse-line" class="mr-1" />脉象选择
                  </ElButton>
                </div>
              </div>
              <div
                v-else-if="field.key === 'physicalExamination'"
                class="row-content pe-single-content"
                @click="handlePhysicalExamClick($event)"
              >
                <ElInput
                  v-model="physicalExamText"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 4 }"
                  placeholder="请输入或选择体格检查"
                  aria-label="体格检查"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handlePhysicalExamClick($event)"
                />
              </div>
              <div v-else class="row-content" @click="handleFieldClick(field.key, $event)">
                <ElInput
                  v-model="medicalRecord[field.key]"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  :placeholder="field.placeholder"
                  :aria-label="field.label"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus(field.key, $event)"
                />
              </div>
            </div>
          </div>
        </div>
      </div>

      <PrescriptionEditor
        :key="String(patient?.registerId || patient?.register_id || patient?.id || 'new')"
        v-model="prescriptionList"
        v-model:services="prescriptionServices"
        v-model:regimen="herbalRegimen"
        :readonly="isReadOnly || submittingVisit"
        @save="handleSaveRecord"
        @clear-herbal="clearTcmPrescription"
      >
        <template #herbal-details>
          <div v-if="tcmPrescriptionData" class="tcm-prescription-section">
            <div class="tcm-formula-header">
              <span class="formula-name">{{
                tcmPrescriptionData.formulaName || $t('menus.outpatient.prescription.tcmFormula')
              }}</span>
              <span class="herb-count"
                >{{ tcmPrescriptionData.herbs.length
                }}{{ $t('menus.outpatient.prescription.herbUnit') }} · 每剂用量</span
              >
            </div>
            <div class="tcm-herb-list">
              <div
                v-for="(herb, idx) in tcmPrescriptionData.herbs"
                :key="idx"
                class="tcm-herb-item"
              >
                <div class="herb-main">
                  <ElTag
                    v-if="herb.role"
                    :type="herbRoleColorMap[herb.role] || 'info'"
                    size="small"
                    class="herb-role-tag"
                  >
                    {{ herb.role }}
                  </ElTag>
                  <span class="herb-name">{{ herb.name }}</span>
                  <span class="herb-dosage">{{ herb.dosage }}</span>
                </div>
                <span v-if="herb.effect" class="herb-effect">{{ herb.effect }}</span>
              </div>
            </div>
            <div class="tcm-meta">
              <div v-if="tcmPrescriptionData.decoction" class="meta-row">
                <span class="meta-label">{{
                  $t('menus.outpatient.aiAssist.tcm.result.decoction')
                }}</span>
                <span class="meta-value">{{ tcmPrescriptionData.decoction }}</span>
              </div>
              <div v-if="tcmPrescriptionData.course" class="meta-row">
                <span class="meta-label">{{
                  $t('menus.outpatient.aiAssist.tcm.result.course')
                }}</span>
                <span class="meta-value">{{
                  /^\d+$/.test(tcmPrescriptionData.course)
                    ? `${tcmPrescriptionData.course}剂`
                    : tcmPrescriptionData.course
                }}</span>
              </div>
            </div>
          </div>
        </template>
      </PrescriptionEditor>

      <!-- 医嘱建议卡片 -->
      <div class="advice-card art-card-xs" aria-label="医嘱">
        <div class="card-content">
          <div class="editable-table">
            <div class="table-row">
              <div class="row-label">医嘱</div>
              <div class="row-content" @click="handleFieldClick('advice', $event)">
                <ElInput
                  v-model="adviceRecord.advice"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  placeholder="请输入医嘱建议，或点击选择通用词条"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus('advice', $event)"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </ElScrollbar>

    <!-- 底部就诊操作栏 -->
    <div v-if="canShowMedicalWorkspace" class="visit-action-bar art-card-xs">
      <div class="visit-action-fields">
        <ElSelect
          v-if="isQuickMode"
          v-model="quickForm.doctorId"
          class="footer-doctor"
          aria-label="接诊医生"
          placeholder="接诊医生"
          :suffix-icon="OutpatientDropdownArrow"
        >
          <ElOption
            v-for="doctor in quickDoctorOptions"
            :key="doctor.id"
            :label="footerDoctorLabel(doctor)"
            :value="doctor.id"
          />
        </ElSelect>
        <span v-else class="footer-doctor footer-readonly">{{
          [patient?.doctor || '医生', patient?.department].filter(Boolean).join('-')
        }}</span>
        <ElSelect
          v-model="visitKind"
          class="footer-visit"
          aria-label="就诊类型"
          :disabled="isReadOnly || submittingVisit || loadingVisitData"
          :suffix-icon="OutpatientDropdownArrow"
        >
          <ElOption label="初诊" value="初诊" /><ElOption label="复诊" value="复诊" />
        </ElSelect>
        <div class="footer-fee"
          ><span>¥</span
          ><ElInputNumber
            :model-value="registerFee"
            :min="0"
            :precision="2"
            :controls="false"
            :disabled="!isQuickMode"
            aria-label="挂号费用"
            @update:model-value="quickForm.fee = Number($event || 0)"
        /></div>
        <ElSelect
          v-model="quickForm.paymentMethod"
          class="footer-payment"
          aria-label="付费方式"
          :disabled="!isQuickMode"
          :suffix-icon="OutpatientDropdownArrow"
        >
          <ElOption label="自费" value="自费" /><ElOption label="医保" value="医保" />
        </ElSelect>
      </div>
      <div class="visit-action-buttons">
        <ElDropdown
          v-if="!isReadOnly || hasInjectionDrugs"
          trigger="click"
          @command="handleFooterCommand"
        >
          <ElButton text class="footer-more" aria-label="更多就诊操作"
            ><ArtSvgIcon icon="ri:more-fill"
          /></ElButton>
          <template #dropdown
            ><ElDropdownMenu>
              <ElDropdownItem
                v-if="!isReadOnly"
                command="draft"
                :disabled="savingRecord || submittingVisit"
                >暂存就诊</ElDropdownItem
              >
              <ElDropdownItem v-if="hasInjectionDrugs" command="execution"
                >打印执行单</ElDropdownItem
              >
            </ElDropdownMenu></template
          >
        </ElDropdown>
        <ElButton link type="primary" @click="feePreviewVisible = true">费用预览</ElButton>
        <ElButton link type="primary" @click="handlePrint">打印</ElButton>
        <ElButton
          v-if="!isReadOnly"
          type="primary"
          class="footer-save"
          :loading="submittingVisit"
          :disabled="savingRecord"
          title="保存并完成就诊"
          @click="handleSubmit"
          >保存</ElButton
        >
      </div>
    </div>
    <MedicalPrintPreview
      v-model="printPreviewVisible"
      :document="medicalPrintDocument"
      :draft="isQuickMode || !currentVisitId"
    />
    <FeePreviewDialog
      v-model="feePreviewVisible"
      v-model:amount-override="prescriptionAmountOverride"
      :register-fee="registerFee"
      :register-fee-note="visitKind"
      :prescriptions="prescriptionList"
      :services="prescriptionServices"
      :herbal-regimen="herbalRegimen"
      :can-edit-price="doctorPriceEdit"
      :readonly="isReadOnly"
    />

    <AdviceTermsEditor
      :open="activeQuickTermField === 'advice' && !isReadOnly"
      :position="quickTermPanelPosition"
      :storage-key="`medical_advice_terms_${workspaceStore.type}_${workspaceStore.id}_${userStore.info.id}`"
      :default-terms="medicalQuickTerms.advice.flatMap((group) => group.terms)"
      @select="handleQuickTermClick"
      @close="closeAdviceTerms"
    />
    <!-- 快捷词条浮动面板 -->
    <QuickTermsPicker
      :open="!!activeQuickTermField && activeQuickTermField !== 'advice' && !isReadOnly"
      :position="quickTermPanelPosition"
      :storage-key="`medical_quick_terms_${workspaceStore.type}_${workspaceStore.id}_${userStore.info.id}_${activeQuickTermField}`"
      :default-groups="getCurrentQuickTerms"
      @select="handleQuickTermClick"
    />

    <!-- 体格检查词条面板 -->
    <Teleport to="body">
      <div
        v-show="physicalExamPanelVisible"
        class="physical-exam-terms-panel"
        :style="{
          top: physicalExamPanelPosition.top + 'px',
          left: physicalExamPanelPosition.left + 'px',
          width: physicalExamPanelPosition.width + 'px'
        }"
        @mousedown.prevent
      >
        <ElScrollbar class="pe-term-tabs app-scrollbar" view-style="display: flex">
          <button
            v-for="group in physicalExamTermGroups"
            :key="group.key"
            type="button"
            class="pe-term-tab"
            :class="{ active: activePhysicalExamGroup === group.key }"
            @click="activePhysicalExamGroup = group.key"
          >
            {{ group.label }}
          </button>
        </ElScrollbar>
        <ElScrollbar
          class="pe-term-content app-scrollbar"
          view-style="display: grid; padding: 12px 18px"
          max-height="118px"
        >
          <button
            v-for="term in currentPhysicalExamTerms"
            :key="term.label"
            type="button"
            class="pe-term-item"
            @click="handlePhysicalExamTermClick(term)"
          >
            {{ term.label }}
          </button>
        </ElScrollbar>
        <div class="pe-term-footer">
          <span class="pe-smart-tip">智能体征提示</span>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { Warning } from '@element-plus/icons-vue'
  import { fetchAddDiagnosis, fetchAddPrescription } from '@/api/medical'
  import {
    fetchAddVisitRecord,
    fetchUpdateVisitRecord,
    fetchCompleteVisit,
    fetchGetPatientVisitRecords
  } from '@/api/patient'
  import {
    fetchAddPatient,
    fetchGetPatientList,
    fetchGetPatientDetail,
    fetchUpdatePatient
  } from '@/api/patient'
  import { fetchGetDrugList } from '@/api/drug'
  import { fetchAddRegister, fetchResumeFromExamination } from '@/api/register'
  import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { medicalQuickTerms, type QuickTermGroup } from '../config/medicalQuickTerms'
  import { useI18n } from 'vue-i18n'
  import { regionData, codeToText } from 'element-china-area-data'
  import OutpatientDropdownArrow from './OutpatientDropdownArrow.vue'
  import RevisitPanel from './RevisitPanel.vue'
  import { emptyRevisit } from '../utils/revisit'
  import PatientHeaderBar from './PatientHeaderBar.vue'
  import PrescriptionEditor from './PrescriptionEditor.vue'
  import AdviceTermsEditor from './AdviceTermsEditor.vue'
  import QuickTermsPicker from './QuickTermsPicker.vue'
  import { estimatePatientBirthDate, getPatientAgeParts } from '../utils/patientAge'
  import MedicalFormatPicker from './MedicalFormatPicker.vue'
  import MedicalPrintPreview from './MedicalPrintPreview.vue'
  import FeePreviewDialog from './FeePreviewDialog.vue'
  import { buildMedicalPrintDocument } from '../utils/medicalPrint'
  import {
    medicalFormatOptions,
    getDefaultMedicalFields,
    extraMedicalFieldKeys,
    tcmInspectionKeys,
    isMedicalTemplate,
    type MedicalTemplate
  } from '../config/medicalRecordFormat'
  import type { PrescriptionLine, PrescriptionService, HerbalRegimen } from './prescriptionTypes'
  import { resolveAiPrescriptionFields } from '@/api/ai'
  import type { AiPrescriptionDraft } from '../utils/aiPrescriptionFields'
  import { herbalStockIssue, type AiHerbalPrescription } from '../utils/aiHerbalPrescription'
  import { numberInfusionGroups, prescriptionKind } from './prescriptionTypes'
  import { fetchAddFee } from '@/api/finance'
  import { fetchPortalItems, type PortalItem } from '@/api/patient-portal'
  import OutpatientPortalPrecheckBar from './OutpatientPortalPrecheckBar.vue'

  const { t, te } = useI18n()

  interface Props {
    patient: any
    copiedRecord?: any // 从历史记录复制的数据
  }

  const props = defineProps<Props>()

  // 定义事件
  const emit = defineEmits<{
    (e: 'record-saved'): void
    (e: 'visit-completed'): void
    (e: 'quick-registered', patient: any): void
    (e: 'draft-patient-selected', patient: any): void
    (e: 'patient-template-cleared'): void
  }>()

  // 保存状态
  const loadingVisitData = ref(false) // 加载就诊记录状态
  const savingRecord = ref(false) // 保存病历状态
  const submittingVisit = ref(false) // 完成就诊状态

  // ========== 只读模式（已完成就诊） ==========
  const isReadOnly = computed(() => props.patient?.rawStatus === 3)

  // ========== 快速接诊模式 ==========
  const isQuickMode = ref(true)
  const departmentList = ref<any[]>([])
  const doctorList = ref<any[]>([])
  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const regionOptions = regionData
  type PatientArchiveSelectOption = {
    label: string
    value: string
  }

  const toTextOptions = (items: string[]): PatientArchiveSelectOption[] =>
    items.map((item) => ({ label: item, value: item }))

  const certTypeOptions = toTextOptions([
    '身份证',
    '护照',
    '港澳居民居住证',
    '台湾居民居住证',
    '港澳通行证',
    '台湾通行证',
    '军官证',
    '出生医学证明',
    '医保电子凭证',
    '其他'
  ])

  const ethnicityOptions = toTextOptions([
    '汉族',
    '蒙古族',
    '回族',
    '藏族',
    '维吾尔族',
    '苗族',
    '彝族',
    '壮族',
    '布依族',
    '朝鲜族',
    '满族',
    '侗族',
    '瑶族',
    '白族',
    '土家族',
    '哈尼族',
    '哈萨克族',
    '傣族',
    '黎族',
    '傈僳族',
    '佤族',
    '畲族',
    '高山族',
    '拉祜族',
    '水族',
    '东乡族',
    '纳西族',
    '景颇族',
    '柯尔克孜族',
    '土族',
    '达斡尔族',
    '仫佬族',
    '羌族',
    '布朗族',
    '撒拉族',
    '毛南族',
    '仡佬族',
    '锡伯族',
    '阿昌族',
    '普米族',
    '塔吉克族',
    '怒族',
    '乌孜别克族',
    '俄罗斯族',
    '鄂温克族',
    '德昂族',
    '保安族',
    '裕固族',
    '京族',
    '塔塔尔族',
    '独龙族',
    '鄂伦春族',
    '赫哲族',
    '门巴族',
    '珞巴族',
    '基诺族',
    '其他'
  ])
  const maritalStatusOptions = toTextOptions(['未婚', '已婚', '离异', '丧偶', '再婚', '未说明'])

  const quickDoctorOptions = computed(() => {
    if (doctorList.value.length > 0) return doctorList.value
    const currentUser = userStore.info as any
    return currentUser?.id ? [currentUser] : []
  })

  const feePreviewVisible = ref(false)
  const printPreviewVisible = ref(false)
  const printClinicProfile = ref<{ name: string; address: string; phone: string } | null>(null)
  const footerDoctorLabel = (doctor: any) => {
    const department = departmentList.value.find((dept) => dept.id === quickForm.value.deptId)
    return [
      doctor.real_name || doctor.name || '医生',
      doctor.department?.name || department?.name || props.patient?.department
    ]
      .filter(Boolean)
      .join('-')
  }
  const handleFooterCommand = (command: string) => {
    if (command === 'draft') handleSaveVisit()
    if (command === 'execution') handlePrintExecution()
  }

  const quickForm = ref({
    name: '',
    gender: 1 as number | null,
    birthDate: null as string | null,
    phone: '',
    idCard: '',
    deptId: null as number | null,
    doctorId: null as number | null,
    fee: 20,
    visitType: '初诊',
    paymentMethod: '自费'
  })
  const quickNamePlaceholder = computed(() => t('menus.outpatient.form.name'))
  const canShowMedicalWorkspace = computed(() => isQuickMode.value || Boolean(props.patient))
  const showBlankWorkspace = computed(() => !canShowMedicalWorkspace.value)

  const getAgeParts = (birthDate: string | null) => {
    if (!birthDate) return null
    const birth = new Date(birthDate)
    if (Number.isNaN(birth.getTime())) return null
    const today = new Date()
    let totalMonths = (today.getFullYear() - birth.getFullYear()) * 12
    totalMonths += today.getMonth() - birth.getMonth()
    if (today.getDate() < birth.getDate()) totalMonths--
    if (totalMonths < 0) return null
    return {
      years: Math.floor(totalMonths / 12),
      months: totalMonths % 12
    }
  }

  const setQuickBirthDateFromAge = (years?: number, months?: number) => {
    const safeYears = Number(years) || 0
    const safeMonths = Number(months) || 0
    const today = new Date()
    const birth = new Date(today.getFullYear() - safeYears, today.getMonth() - safeMonths, 1)
    const yyyy = birth.getFullYear()
    const mm = String(birth.getMonth() + 1).padStart(2, '0')
    quickForm.value.birthDate = `${yyyy}-${mm}-01`
  }

  // 根据出生日期计算年龄
  const quickAgeParts = computed(() => getAgeParts(quickForm.value.birthDate))

  const quickAgeInput = computed<number | undefined>({
    get: () => quickAgeParts.value?.years ?? undefined,
    set: (age) => {
      if (age === undefined || age === null) {
        quickForm.value.birthDate = null
        return
      }

      setQuickBirthDateFromAge(Number(age), quickAgeParts.value?.months ?? 0)
    }
  })

  const quickMonthInput = computed<number | undefined>({
    get: () => quickAgeParts.value?.months ?? undefined,
    set: (months) => {
      if (months == null && quickAgeParts.value == null) return
      setQuickBirthDateFromAge(quickAgeParts.value?.years ?? 0, Number(months) || 0)
    }
  })

  // ========== 患者姓名搜索 ==========
  const patientSearchLoading = ref(false)
  const patientSearchResults = ref<any[]>([])
  const selectedExistingPatient = ref<any>(null)
  const revisit = ref(emptyRevisit())
  const registeredKind = ref<string>()
  const visitKind = computed({
    get: () => isQuickMode.value ? quickForm.value.visitType : registeredKind.value || props.patient?.rawData?.visit_kind || props.patient?.visit_kind || '初诊',
    set: (kind: string) => { if (isQuickMode.value) quickForm.value.visitType = kind
      else registeredKind.value = kind }
  })
  const savedRevisit = () => visitKind.value === '复诊' ? {
    ...revisit.value,
    previous_visit_id: revisit.value.source === 'clinic' ? revisit.value.previous_visit_id : null,
    external_summary: revisit.value.source === 'external' ? revisit.value.external_summary : ''
  } : null
  watch(() => selectedExistingPatient.value?.id, (id, oldId) => {
    if (isQuickMode.value && oldId && id !== oldId) revisit.value = emptyRevisit()
  }, { flush: 'sync' })
  const quickDraftReady = ref(false)
  let quickModeVersion = 0
  const quickDraftStorageKey = computed(() =>
    workspaceStore.type && workspaceStore.id && userStore.info.id
      ? `outpatient_quick_draft_v1_${workspaceStore.type}_${workspaceStore.id}_${userStore.info.id}`
      : null
  )
  watch(
    () => quickForm.value.name,
    (name) => {
      if (!selectedExistingPatient.value || name.trim() === selectedExistingPatient.value.name)
        return
      selectedExistingPatient.value = null
      quickForm.value.gender = 1
      quickForm.value.birthDate = null
      quickForm.value.phone = ''
      quickForm.value.idCard = ''
    },
    { flush: 'sync' }
  )
  const quickPatientValidationAttempted = ref(false)
  const isNewQuickPatient = computed(
    () => isQuickMode.value && !getPatientId(selectedExistingPatient.value)
  )
  const missingQuickPatientFields = computed(() => {
    const missing: string[] = []
    if (!quickForm.value.name.trim()) missing.push('姓名')
    if (![1, 2].includes(quickForm.value.gender as number)) missing.push('性别')
    if (!quickAgeParts.value) missing.push('年龄或月龄')
    if (!quickForm.value.phone.trim()) missing.push('手机号')
    return missing
  })
  const validateQuickPatient = () => {
    if (!isNewQuickPatient.value) return true
    quickPatientValidationAttempted.value = true
    if (!missingQuickPatientFields.value.length) return true
    ElMessage.warning(`请补充新患者资料：${missingQuickPatientFields.value.join('、')}`)
    return false
  }

  // ========== 患者信息悬浮面板 ==========
  const patientInfoData = ref<any>(null)
  const loadingPatientInfo = ref(false)
  const loadedPatientInfoId = ref<number | null>(null)

  type PatientProfileField = {
    key: string
    label: string
    value: string
    full?: boolean
  }

  const getPatientId = (patient: any) => patient?.patientId || patient?.patient_id || patient?.id
  const getRegisterId = (patient: any) => patient?.registerId || patient?.register_id

  const patientProfile = computed(() => ({
    ...((isQuickMode.value ? selectedExistingPatient.value : props.patient) || {}),
    ...(patientInfoData.value || {})
  }))

  const normalizeProfileValue = (value: any) => {
    if (value === undefined || value === null) return ''
    return String(value).trim()
  }

  const getProfileValue = (keys: string[], formatter?: (value: any) => string) => {
    const source = patientProfile.value
    for (const key of keys) {
      const raw = source?.[key]
      if (raw !== undefined && raw !== null && String(raw).trim() !== '') {
        return formatter ? formatter(raw) : normalizeProfileValue(raw)
      }
    }
    return ''
  }

  const formatProfileDate = (value: any) => normalizeProfileValue(value).slice(0, 10)
  const formatProfileUnit = (unit: string) => (value: any) =>
    normalizeProfileValue(value) ? `${value}${unit}` : ''

  const patientHeaderMeta = computed(() => {
    const gender = getProfileValue(['gender'], formatGender)
    const age = getPatientAgeParts(patientProfile.value)
    const ageText = age ? (age.months ? `${age.years}岁${age.months}月` : `${age.years}岁`) : ''
    return [gender, ageText].filter(Boolean).join(' · ')
  })

  const patientVisitCount = computed(() => Number(patientProfile.value?.visit_count || 0))
  const patientTotalAmount = computed(() => Number(patientProfile.value?.total_amount || 0))
  const patientUnpaidAmount = computed(() => Number(patientProfile.value?.unpaid_amount || 0))
  const patientPoints = computed(() =>
    patientProfile.value?.points !== undefined && patientProfile.value?.points !== null
      ? Number(patientProfile.value.points)
      : Math.floor(patientTotalAmount.value)
  )
  const patientLastVisitDate = computed(() =>
    getProfileValue(['last_visit_date', 'lastVisitDate'], formatProfileDate)
  )
  const patientMemberLevel = computed(
    () =>
      getProfileValue(['member_level', 'memberLevel']) ||
      (patientVisitCount.value >= 3 || patientTotalAmount.value >= 300 ? '会员' : '普通')
  )
  const patientHealthTags = computed<string[]>(() => {
    const tags = patientProfile.value?.health_tags
    return Array.isArray(tags) ? tags.filter(Boolean) : []
  })
  const patientFamilyMembers = computed<any[]>(() => {
    const members = patientProfile.value?.family_members
    return Array.isArray(members) ? members : []
  })
  const patientAllergyHistory = computed(() => getProfileValue(['allergy_history']))
  const patientPastHistory = computed(() => getProfileValue(['past_history']))

  const patientProfileFields = computed<PatientProfileField[]>(() => {
    const archiveNo =
      getProfileValue(['archive_no', 'archiveNo']) ||
      (getPatientId(patientProfile.value) ? String(getPatientId(patientProfile.value)) : '')

    const coreFields: PatientProfileField[] = [
      {
        key: 'phone',
        label: '手机',
        value: getProfileValue(['phone', 'mobile'])
      },
      {
        key: 'birth_date',
        label: '生日',
        value: getProfileValue(['birth_date', 'birthDate'], formatProfileDate)
      },
      {
        key: 'ethnicity',
        label: '民族',
        value: getProfileValue(['ethnicity'])
      },
      {
        key: 'marital_status',
        label: '婚姻',
        value: getProfileValue(['marital_status'])
      },
      {
        key: 'height',
        label: '身高',
        value: getProfileValue(['height'], formatProfileUnit('cm'))
      },
      {
        key: 'weight',
        label: '体重',
        value: getProfileValue(['weight'], formatProfileUnit('kg'))
      },
      {
        key: 'occupation',
        label: '职业',
        value: getProfileValue(['occupation'])
      },
      {
        key: 'guardian_name',
        label: '紧急联系人',
        value: getProfileValue(['guardian_name'])
      },
      {
        key: 'wechat',
        label: '微信',
        value: getProfileValue(['wechat'])
      },
      {
        key: 'email',
        label: '邮箱',
        value: getProfileValue(['email'])
      },
      {
        key: 'archive_no',
        label: '档案号',
        value: archiveNo
      },
      {
        key: 'created_at',
        label: '建档',
        value: getProfileValue(['created_at'], formatProfileDate)
      },
      {
        key: 'id_card',
        label: '身份证号',
        value: getProfileValue(['id_card', 'idCard']),
        full: true
      },
      {
        key: 'address',
        label: '地址',
        value: getProfileValue(['address']),
        full: true
      },
      {
        key: 'remark',
        label: '备注',
        value: getProfileValue(['remark']),
        full: true
      }
    ]

    const extraFields: PatientProfileField[] = [
      { key: 'source', label: '来源', value: getProfileValue(['source']) },
      { key: 'insurance_no', label: '医保号', value: getProfileValue(['insurance_no']) },
      {
        key: 'chronic_disease',
        label: '慢特病',
        value: getProfileValue(['chronic_disease', 'special_disease']),
        full: true
      }
    ].filter((field) => Boolean(field.value))

    return [...coreFields, ...extraFields]
  })

  const loadPatientDetail = async () => {
    const pid = Number(getPatientId(patientProfile.value))
    if (!pid) return false
    if (loadedPatientInfoId.value === pid && patientInfoData.value) return true
    loadingPatientInfo.value = true
    try {
      const res: any = await fetchGetPatientDetail(pid)
      if (Number(getPatientId(patientProfile.value)) !== pid) return false
      patientInfoData.value = res?.patient || res?.data?.patient || res?.data || res
      loadedPatientInfoId.value = pid
      return true
    } catch {
      return false
    } finally {
      if (Number(getPatientId(patientProfile.value)) === pid) loadingPatientInfo.value = false
    }
  }

  // ElAutocomplete 的 fetch-suggestions 回调
  const searchPatientsForAutocomplete = (query: string, cb: (results: any[]) => void) => {
    const name = query.trim()

    if (!name) {
      cb([])
      return
    }

    patientSearchLoading.value = true
    fetchGetPatientList({ name, size: 10 })
      .then((res: any) => {
        const list = res?.list || res || []
        // ElAutocomplete 需要每项有 value 字段
        const results = list.map((p: any) => ({ ...p, value: p.name }))
        cb(results)
      })
      .catch(() => {
        cb([])
      })
      .finally(() => {
        patientSearchLoading.value = false
      })
  }

  // 选中已有患者时自动填充表单
  const handlePatientSelect = async (item: any) => {
    if (getPatientId(item) !== getPatientId(selectedExistingPatient.value)) revisit.value = emptyRevisit()
    patientInfoData.value = null
    loadedPatientInfoId.value = null
    closePatientArchiveDialog()
    selectedExistingPatient.value = item
    quickPatientValidationAttempted.value = false
    quickForm.value.name = item.name
    quickForm.value.gender = item.gender ?? 1
    quickForm.value.birthDate = item.birth_date || null
    quickForm.value.phone = item.phone || ''
    quickForm.value.idCard = item.id_card || ''
    emit('draft-patient-selected', item)
    const loaded = await loadPatientDetail()
    if (Number(getPatientId(patientProfile.value)) !== Number(getPatientId(item))) return
    if (!loaded) {
      ElMessage.warning('患者完整档案加载失败，请将鼠标移至患者信息处重试')
      return
    }
    const profile = patientProfile.value
    selectedExistingPatient.value = { ...profile }
    quickForm.value.gender = profile.gender ?? null
    quickForm.value.birthDate = profile.birth_date || profile.birthDate || null
    quickForm.value.phone = profile.phone || ''
    quickForm.value.idCard = profile.id_card || profile.idCard || ''
    if (!medicalRecord.value.pastHistory)
      medicalRecord.value.pastHistory = profile.past_history || ''
    if (!medicalRecord.value.allergyHistory)
      medicalRecord.value.allergyHistory = profile.allergy_history || ''
    emit('draft-patient-selected', profile)
  }

  const getDeptId = (patient: any) => patient?.deptId || patient?.dept_id
  const getDoctorId = (patient: any) => patient?.doctorId || patient?.doctor_id
  const normalizeVisitPatient = (patient: any, fallback: Record<string, any> = {}) => {
    const patientId = getPatientId(patient) || fallback.patientId
    const registerId = getRegisterId(patient) || fallback.registerId
    const deptId = getDeptId(patient) || fallback.deptId
    const doctorId = getDoctorId(patient) || fallback.doctorId

    return {
      ...patient,
      id: patientId,
      patientId,
      patient_id: patientId,
      registerId,
      register_id: registerId,
      deptId,
      dept_id: deptId,
      doctorId,
      doctor_id: doctorId,
      name: patient?.name || fallback.name,
      gender: patient?.gender ?? fallback.gender,
      age: patient?.age ?? fallback.age,
      phone: patient?.phone || fallback.phone,
      department: patient?.department || fallback.department || '',
      doctor: patient?.doctor || fallback.doctor || '',
      registerTime: patient?.registerTime || patient?.register_time || fallback.registerTime,
      rawStatus: patient?.rawStatus ?? fallback.rawStatus ?? 2
    }
  }

  const createQuickPatient = async () => {
    if (!validateQuickPatient()) return null
    const name = quickForm.value.name.trim()
    const phone = quickForm.value.phone.trim()
    const clinicId = workspaceStore.current?.clinic_id

    if (!name) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.selectPatientFirst'))
      return null
    }
    if (!phone) {
      ElMessage.warning('请输入患者手机号')
      return null
    }
    if (!clinicId) {
      ElMessage.warning('无法获取当前诊所信息')
      return null
    }

    const submitData: any = {
      name,
      gender: quickForm.value.gender,
      age: quickAgeParts.value!.years,
      age_months: quickAgeParts.value!.months,
      birth_date: quickForm.value.birthDate || undefined,
      phone,
      id_card: quickForm.value.idCard || undefined,
      clinic_id: clinicId
    }

    try {
      const patientRes = (await fetchAddPatient(submitData)) as any
      const savedPatient = patientRes?.patient || patientRes?.data || patientRes
      return {
        ...submitData,
        ...savedPatient,
        birth_date: submitData.birth_date,
        id_card: submitData.id_card
      }
    } catch (error: any) {
      const existingPatient =
        error?.response?.data?.data?.existing_patient || error?.data?.existing_patient
      if (existingPatient?.id) {
        return existingPatient
      }
      throw error
    }
  }

  const ensureVisitPatient = async () => {
    if (props.patient) {
      return normalizeVisitPatient(props.patient)
    }

    if (!isQuickMode.value) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.selectPatientFirst'))
      return null
    }

    let patient = selectedExistingPatient.value
    if (!getPatientId(patient)) {
      patient = await createQuickPatient()
      if (!patient) return null
      selectedExistingPatient.value = patient
    }

    const patientId = getPatientId(patient)
    const deptId = quickForm.value.deptId || getDeptId(patient)
    const doctorId = quickForm.value.doctorId || getDoctorId(patient)

    if (!patientId) {
      ElMessage.warning('无法获取患者信息')
      return null
    }
    if (!deptId || !doctorId) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.missingDeptDoctor'))
      return null
    }

    let registerId = getRegisterId(patient)
    let registerData: any = null
    if (!registerId) {
      registerData = (await fetchAddRegister({
        patient_id: patientId,
        dept_id: deptId,
        doctor_id: doctorId,
        type: '普通',
        visit_kind: quickForm.value.visitType,
        time_period: new Date().getHours() < 12 ? 'am' : new Date().getHours() < 18 ? 'pm' : 'night',
        fee: Number(quickForm.value.fee) || 0,
        visit_date: getTodayOnsetDate()
      })) as any
      registerId = registerData?.id || registerData?.data?.id
    }

    const visitPatient = normalizeVisitPatient(patient, {
      patientId,
      registerId,
      deptId,
      doctorId,
      name: quickForm.value.name.trim(),
      gender: quickForm.value.gender,
      age: quickAgeParts.value?.years ?? '--',
      phone: quickForm.value.phone.trim(),
      registerTime: registerData?.register_time || new Date().toISOString(),
      rawStatus: 2
    })

    visitPatient.visit_kind = quickForm.value.visitType
    selectedExistingPatient.value = visitPatient
    isQuickMode.value = false
    emit('quick-registered', visitPatient)

    return visitPatient
  }

  const defaultPatientRegionCode = ['430000', '430600', '430626']

  const createEmptyPatientArchiveForm = () => ({
    name: '',
    gender: 1,
    birthDate: null as string | null,
    phonePrefix: '+86',
    age: undefined as number | undefined,
    ageMonths: undefined as number | undefined,
    phone: '',
    certType: '身份证',
    idCard: '',
    archiveNo: '',
    source: '快速接诊',
    ethnicity: '汉族',
    maritalStatus: '',
    height: '',
    weight: '',
    nationality: '中国',
    category: '普通患者',
    occupation: '',
    email: '',
    workUnit: '',
    wechat: '',
    enterpriseWechat: '',
    guardianName: '',
    arrival: '',
    remark: '',
    regionCode: [...defaultPatientRegionCode] as string[],
    addressDetail: ''
  })

  const patientArchiveDialogVisible = ref(false)
  const patientArchiveSaving = ref(false)
  const editingPatientId = ref<number | null>(null)
  const patientArchiveForm = reactive(createEmptyPatientArchiveForm())
  const patientArchiveBirthEstimated = ref(false)

  const patientArchiveAgeParts = computed(() =>
    getPatientAgeParts({
      birth_date: patientArchiveForm.birthDate,
      age: patientArchiveForm.age,
      age_months: patientArchiveForm.ageMonths
    })
  )
  const patientArchiveAge = computed(() => patientArchiveAgeParts.value?.years ?? null)

  const setPatientArchiveAge = (years: number, months: number) => {
    patientArchiveForm.birthDate = estimatePatientBirthDate(years, months)
    patientArchiveBirthEstimated.value = Boolean(patientArchiveForm.birthDate)
    patientArchiveForm.age = years
    patientArchiveForm.ageMonths = months
  }

  const patientArchiveAgeInput = computed<number | undefined>({
    get: () => patientArchiveAge.value ?? undefined,
    set: (age) => {
      if (age === undefined || age === null) {
        patientArchiveForm.birthDate = null
        patientArchiveForm.age = undefined
        patientArchiveForm.ageMonths = undefined
        patientArchiveBirthEstimated.value = false
        return
      }

      setPatientArchiveAge(Number(age), patientArchiveAgeParts.value?.months ?? 0)
    }
  })

  // 岁与月龄共用档案年龄，兼容未记录生日的历史档案。
  const patientArchiveMonthInput = computed<number | undefined>({
    get: () => patientArchiveAgeParts.value?.months ?? undefined,
    set: (month) => {
      if (month === undefined || month === null) return
      setPatientArchiveAge(patientArchiveAge.value ?? 0, Number(month))
    }
  })

  const closePatientArchiveDialog = () => {
    patientArchiveDialogVisible.value = false
    editingPatientId.value = null
  }

  const fillPatientArchiveForm = (data: any) => {
    const age = getPatientAgeParts(data)
    const recordedBirthDate = data?.birth_date || data?.birthDate || null
    const inferredBirthDate =
      !recordedBirthDate && age ? estimatePatientBirthDate(age.years, age.months) : null
    patientArchiveBirthEstimated.value = Boolean(inferredBirthDate)
    Object.assign(patientArchiveForm, createEmptyPatientArchiveForm(), {
      name: data?.name || data?.patient_name || '',
      gender: data?.gender ?? 1,
      birthDate: recordedBirthDate || inferredBirthDate,
      age: age?.years,
      ageMonths: age?.months,
      phonePrefix: data?.phone_prefix || '+86',
      phone: data?.phone || '',
      certType: data?.cert_type || '身份证',
      idCard: data?.id_card || data?.idCard || '',
      archiveNo: data?.archive_no || data?.archiveNo || '',
      source: data?.source || '快速接诊',
      ethnicity: data?.ethnicity || '汉族',
      maritalStatus: data?.marital_status || '',
      height: data?.height || '',
      weight: data?.weight || '',
      nationality: data?.nationality || '中国',
      category: data?.category || '普通患者',
      occupation: data?.occupation || '',
      email: data?.email || '',
      workUnit: data?.work_unit || data?.workUnit || '',
      wechat: data?.wechat || '',
      enterpriseWechat: data?.enterprise_wechat || '',
      guardianName: data?.guardian_name || '',
      arrival: data?.arrival || '',
      remark: data?.remark || '',
      regionCode: data?.address ? [] : [...defaultPatientRegionCode],
      addressDetail: data?.address || ''
    })
  }

  const openPatientArchiveDialog = async () => {
    const pid = Number(getPatientId(patientProfile.value))
    if (!pid) return
    if (!(await loadPatientDetail()) || Number(getPatientId(patientProfile.value)) !== pid) return
    editingPatientId.value = pid
    fillPatientArchiveForm(patientProfile.value)
    nextTick(() => {
      patientArchiveDialogVisible.value = true
    })
  }

  const getPatientArchiveAddress = () => {
    const region = patientArchiveForm.regionCode
      .map((code) => (codeToText as any)[code] || '')
      .filter(Boolean)
      .join('')
    return region + (patientArchiveForm.addressDetail || '')
  }

  const savePatientArchive = async () => {
    if (!editingPatientId.value) return
    const patientId = editingPatientId.value
    if (!patientArchiveForm.name.trim()) {
      ElMessage.warning('请输入患者姓名')
      return
    }
    if (patientArchiveAge.value === null) {
      ElMessage.warning('请填写患者年龄或出生日期')
      return
    }
    if (!patientArchiveForm.phone.trim()) {
      ElMessage.warning('请输入手机号')
      return
    }

    patientArchiveSaving.value = true
    try {
      const submitData: any = {
        name: patientArchiveForm.name.trim(),
        gender: patientArchiveForm.gender,
        age: patientArchiveAge.value ?? 0,
        age_months: patientArchiveAgeParts.value?.months ?? 0,
        birth_date: patientArchiveForm.birthDate || undefined,
        phone: patientArchiveForm.phone.trim(),
        phone_prefix: patientArchiveForm.phonePrefix || undefined,
        cert_type: patientArchiveForm.certType || undefined,
        id_card: patientArchiveForm.idCard || undefined,
        address: getPatientArchiveAddress() || undefined,
        archive_no: patientArchiveForm.archiveNo || undefined,
        source: patientArchiveForm.source || undefined,
        ethnicity: patientArchiveForm.ethnicity || undefined,
        marital_status: patientArchiveForm.maritalStatus || undefined,
        height: patientArchiveForm.height || undefined,
        weight: patientArchiveForm.weight || undefined,
        nationality: patientArchiveForm.nationality || undefined,
        category: patientArchiveForm.category || undefined,
        occupation: patientArchiveForm.occupation || undefined,
        email: patientArchiveForm.email || undefined,
        work_unit: patientArchiveForm.workUnit || undefined,
        wechat: patientArchiveForm.wechat || undefined,
        enterprise_wechat: patientArchiveForm.enterpriseWechat || undefined,
        guardian_name: patientArchiveForm.guardianName || undefined,
        arrival: patientArchiveForm.arrival || undefined,
        remark: patientArchiveForm.remark || undefined,
        clinic_id: workspaceStore.current?.clinic_id
      }

      const patientRes = (await fetchUpdatePatient(patientId, submitData)) as any
      if (Number(getPatientId(patientProfile.value)) !== patientId) return
      const savedPatient = patientRes?.patient || patientRes?.data || patientRes

      selectedExistingPatient.value = {
        ...submitData,
        ...savedPatient,
        birth_date: submitData.birth_date,
        id_card: submitData.id_card
      }
      quickForm.value.name = submitData.name
      quickForm.value.gender = submitData.gender
      quickForm.value.birthDate = submitData.birth_date || null
      quickForm.value.phone = submitData.phone
      quickForm.value.idCard = submitData.id_card || ''
      patientInfoData.value = {
        ...(patientInfoData.value || {}),
        ...submitData,
        ...savedPatient
      }
      loadedPatientInfoId.value = Number(getPatientId(patientInfoData.value)) || patientId
      if (isQuickMode.value) emit('draft-patient-selected', patientProfile.value)

      patientArchiveDialogVisible.value = false
      editingPatientId.value = null
      ElMessage.success('患者档案已更新')
    } catch (error: any) {
      console.error('更新患者失败:', error)
      ElMessage.error(error?.response?.data?.msg || error?.message || '更新患者失败')
    } finally {
      patientArchiveSaving.value = false
    }
  }

  // 进入快速接诊模式
  const enterQuickMode = async () => {
    const version = ++quickModeVersion
    quickDraftReady.value = false
    const currentUser = userStore.info as any
    patientInfoData.value = null
    loadedPatientInfoId.value = null
    loadingPatientInfo.value = false
    isQuickMode.value = true
    medicalRecord.value = createEmptyMedicalRecord()
    resetPhysicalExam()
    prescriptionList.value = []
    prescriptionServices.value = []
    herbalRegimen.value = defaultHerbalRegimen()
    setAdviceRecord(null)
    tcmPrescriptionData.value = null
    prescriptionAmountOverride.value = undefined
    // 重置表单
    quickForm.value = {
      name: '',
      gender: 1,
      birthDate: null,
      phone: '',
      idCard: '',
      deptId: null,
      doctorId: currentUser?.id || null,
      fee: 20,
      visitType: '初诊',
      paymentMethod: '自费'
    }
    // 重置搜索状态
    patientSearchResults.value = []
    selectedExistingPatient.value = null
    quickPatientValidationAttempted.value = false
    revisit.value = emptyRevisit()
    restoreQuickDraft()
    quickDraftReady.value = true
    // 加载科室列表
    await loadDepartments()
    if (version !== quickModeVersion || !isQuickMode.value) return

    // 自动填充当前登录用户的科室和医生信息
    if (currentUser?.id) {
      // 设置当前用户为医生
      quickForm.value.doctorId ||= currentUser.id

      // 尝试从科室列表中匹配用户所属科室
      // 先加载所有医生来找到当前用户所属科室
      if (quickForm.value.deptId) {
        const res = (await fetchGetDepartmentDoctors(quickForm.value.deptId)) as any
        if (version !== quickModeVersion || !isQuickMode.value) return
        doctorList.value = res?.list || res || []
      } else if (departmentList.value.length > 0) {
        for (const dept of departmentList.value) {
          try {
            const res = (await fetchGetDepartmentDoctors(dept.id)) as any
            if (version !== quickModeVersion || !isQuickMode.value) return
            const doctors = res?.list || res || []
            const found = doctors.find((d: any) => d.id === currentUser.id)
            if (found) {
              quickForm.value.deptId = dept.id
              doctorList.value = doctors
              break
            }
          } catch {
            // 忽略错误，继续下一个科室
          }
        }
      }
    }
  }

  onMounted(() => {
    if (!props.patient) {
      enterQuickMode()
    } else {
      isQuickMode.value = false
    }
  })

  // 加载科室列表
  const loadDepartments = async () => {
    try {
      const res = (await fetchGetDepartmentList({ status: 1 })) as any
      departmentList.value = res?.list || res || []
    } catch (error) {
      console.error('获取科室列表失败:', error)
    }
  }

  const handleDeleteDraft = async () => {
    try {
      await ElMessageBox.confirm('确认删除当前草稿病历吗？删除后草稿内容将不会保留。', '删除草稿', {
        confirmButtonText: '删除',
        cancelButtonText: '取消',
        type: 'warning',
        confirmButtonClass: 'el-button--danger'
      })
      quickDraftReady.value = false
      clearQuickDraft()
      enterQuickMode()
      emit('patient-template-cleared')
    } catch {
      // 用户取消删除
    }
  }

  // 格式化性别
  const formatGender = (gender: number | string): string => {
    if (gender === 1 || gender === '1' || gender === '男')
      return t('menus.outpatient.medicalRecord.genderMale')
    if (gender === 2 || gender === '2' || gender === '女')
      return t('menus.outpatient.medicalRecord.genderFemale')
    return t('menus.outpatient.medicalRecord.genderUnknown')
  }

  // 问诊模式与逐项格式设置。
  const currentTemplate = ref<MedicalTemplate>('western')
  const fieldEnabledState = ref<Record<string, boolean>>(getDefaultMedicalFields('western'))
  const templateFieldSettings: Partial<Record<MedicalTemplate, Record<string, boolean>>> = {}
  const formatSettingsKey = computed(
    () => `medical_record_settings_v2_${workspaceStore.type}_${workspaceStore.id}_${userStore.info.id}`
  )
  const availableFields = computed(() => {
    const definitions = [
      ...medicalFormatOptions.filter((option) => !['tcmInspection', 'advice'].includes(option.key)),
      { key: 'familyHistory', label: '家族史' },
      { key: 'differentialDiagnosis', label: '鉴别诊断' },
      { key: 'lookDiagnosis', label: '望诊' },
      { key: 'listenDiagnosis', label: '闻诊' },
      { key: 'askDiagnosis', label: '问诊' },
      { key: 'pulseDiagnosis', label: '切诊' }
    ]
    return definitions.map((definition) => {
      const labelKey = `menus.outpatient.medicalRecord.${definition.key === 'physicalExamination' ? 'physicalExam' : definition.key}`
      const placeholderKey = `menus.outpatient.medicalRecord.placeholders.${definition.key}`
      const label =
        definition.key === 'diagnosis'
          ? currentTemplate.value === 'chinese'
            ? '病名诊断'
            : '诊断结果'
          : definition.key === 'syndrome'
            ? '证型'
            : te(labelKey)
              ? t(labelKey)
              : definition.label
      return {
        key: definition.key,
        label,
        get enabled() {
          return Boolean(fieldEnabledState.value[definition.key])
        },
        required: 'required' in definition && Boolean(definition.required),
        placeholder:
          definition.key === 'diagnosis' && currentTemplate.value === 'chinese'
            ? '请输入病名（必填），与下方证型分开填写'
            : te(placeholderKey)
              ? t(placeholderKey)
              : `请输入${label}${'required' in definition && definition.required ? '（必填）' : ''}`,
        category: ['syndrome', 'treatment', ...tcmInspectionKeys].includes(definition.key)
          ? 'chinese'
          : 'common',
        isSpecial: definition.key === 'physicalExamination'
      }
    })
  })

  // 病历数据
  const getTodayOnsetDate = () => {
    const today = new Date()
    return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`
  }
  const createEmptyMedicalRecord = (): Record<string, string> => ({
    onsetDate: getTodayOnsetDate()
  })
  const medicalRecord = ref<Record<string, string>>(createEmptyMedicalRecord())

  const isFutureOnsetDate = (date: Date) => {
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    return date.getTime() > today.getTime()
  }

  const TCM_INSPECTION_FIELD_KEY = 'tcmInspection'
  const tcmInspectionFieldKeys = [
    'lookDiagnosis',
    'listenDiagnosis',
    'askDiagnosis',
    'pulseDiagnosis'
  ]

  type TcmQuickTermGroup = QuickTermGroup & {
    targetKey: string
  }

  const tcmInspectionTermGroups: TcmQuickTermGroup[] = [
    {
      label: '神色',
      targetKey: 'lookDiagnosis',
      terms: [
        '面色淡白',
        '面色萎黄',
        '面色晦暗',
        '面色少华',
        '面色黑',
        '面色青',
        '面色红',
        '目光乏神',
        '精神不振'
      ]
    },
    {
      label: '舌色',
      targetKey: 'lookDiagnosis',
      terms: ['舌淡红', '舌淡白', '舌色暗', '舌红', '舌尖红', '舌边红', '舌青紫', '舌淡紫', '舌绛']
    },
    {
      label: '舌形',
      targetKey: 'lookDiagnosis',
      terms: [
        '舌有齿痕',
        '舌有裂纹',
        '舌体胖大',
        '舌体瘦小',
        '舌有点刺',
        '舌尖点刺',
        '舌边点刺',
        '舌老',
        '舌嫩'
      ]
    },
    {
      label: '络脉',
      targetKey: 'lookDiagnosis',
      terms: ['络脉短', '络脉细', '络脉粗', '络脉曲张', '络脉暗红', '络脉青紫', '络脉分叉']
    },
    {
      label: '苔质',
      targetKey: 'lookDiagnosis',
      terms: ['苔薄', '苔厚', '苔润', '苔滑', '苔燥', '苔腻', '苔腐', '苔剥落', '少苔', '无苔']
    },
    {
      label: '苔色',
      targetKey: 'lookDiagnosis',
      terms: ['苔白', '苔黄', '苔灰', '苔黑']
    },
    {
      label: '声音',
      targetKey: 'listenDiagnosis',
      terms: ['语声低微', '语声洪亮', '声音嘶哑', '咳声重浊', '咳声清脆', '呃逆', '嗳气', '喘息']
    },
    {
      label: '气味',
      targetKey: 'listenDiagnosis',
      terms: ['口气臭秽', '口气酸腐', '无明显异味', '汗味重', '大便臭秽']
    },
    {
      label: '寒热',
      targetKey: 'askDiagnosis',
      terms: ['恶寒发热', '但热不寒', '寒热往来', '潮热', '五心烦热', '畏寒肢冷', '手足不温']
    },
    {
      label: '汗出',
      targetKey: 'askDiagnosis',
      terms: ['无汗', '自汗', '盗汗', '头汗', '半身汗', '手足心汗']
    },
    {
      label: '饮食',
      targetKey: 'askDiagnosis',
      terms: [
        '食欲正常',
        '食欲减退',
        '厌食',
        '多食易饥',
        '口渴多饮',
        '口淡无味',
        '口苦',
        '口甜',
        '口中黏腻'
      ]
    },
    {
      label: '二便',
      targetKey: 'askDiagnosis',
      terms: [
        '大便正常',
        '大便干结',
        '大便溏薄',
        '大便黏滞',
        '小便正常',
        '小便频数',
        '小便短赤',
        '夜尿频多'
      ]
    },
    {
      label: '睡眠',
      targetKey: 'askDiagnosis',
      terms: ['睡眠正常', '入睡困难', '多梦易醒', '早醒', '彻夜不眠', '嗜睡']
    },
    {
      label: '单脉',
      targetKey: 'pulseDiagnosis',
      terms: [
        '脉浮',
        '脉沉',
        '脉迟',
        '脉数',
        '脉细',
        '脉滑',
        '脉涩',
        '脉迟',
        '脉洪',
        '脉弱',
        '脉虚',
        '脉濡',
        '脉缓',
        '脉紧'
      ]
    },
    {
      label: '合脉',
      targetKey: 'pulseDiagnosis',
      terms: [
        '脉沉细',
        '脉沉迟',
        '脉沉弱',
        '脉细数',
        '脉细弱',
        '脉弦滑',
        '脉弦细',
        '脉弦数',
        '脉滑数',
        '脉浮数'
      ]
    },
    {
      label: '按诊',
      targetKey: 'pulseDiagnosis',
      terms: ['腹部柔软', '腹部压痛', '腹部拒按', '喜按', '肌肤灼热', '肌肤湿冷', '四肢厥冷']
    }
  ]

  // 体格检查数据
  const physicalExam = ref({
    temperature: null as number | null,
    systolicPressure: null as number | null,
    diastolicPressure: null as number | null,
    heartRate: null as number | null,
    respiratoryRate: null as number | null,
    height: null as number | null,
    weight: null as number | null
  })

  const physicalExamPanelVisible = ref(false)
  const physicalExamPanelPosition = ref({ top: 0, left: 0, width: 860 })
  const physicalExamFieldElement = ref<HTMLElement | null>(null)
  const activePhysicalExamGroup = ref('vital')

  type PhysicalExamTerm = {
    label: string
    field?: keyof typeof physicalExam.value
    value?: number
    systolicPressure?: number
    diastolicPressure?: number
    text?: string
  }

  type PhysicalExamTermGroup = {
    key: string
    label: string
    terms: PhysicalExamTerm[]
  }

  const createNumberTerms = (
    start: number,
    end: number,
    step = 1,
    formatter: (value: number) => string = (value) => String(value)
  ) => {
    const terms: PhysicalExamTerm[] = []
    for (let value = start; value <= end; value += step) {
      const normalizedValue = Number(value.toFixed(1))
      terms.push({ label: formatter(normalizedValue), value: normalizedValue })
    }
    return terms
  }

  const physicalExamTermGroups: PhysicalExamTermGroup[] = [
    {
      key: 'vital',
      label: '体征',
      terms: [
        { label: '体温正常', field: 'temperature', value: 36.5 },
        { label: '脉搏正常', field: 'heartRate', value: 76 },
        { label: '呼吸正常', field: 'respiratoryRate', value: 18 },
        { label: '血压正常', systolicPressure: 120, diastolicPressure: 80 },
        { label: '神志清楚', text: '神志清楚' },
        { label: '精神可', text: '精神可' },
        { label: '查体合作', text: '查体合作' }
      ]
    },
    {
      key: 'temperature',
      label: '体温',
      terms: createNumberTerms(35, 42, 0.1, (value) => value.toFixed(1))
    },
    {
      key: 'heartRate',
      label: '脉搏',
      terms: createNumberTerms(40, 180)
    },
    {
      key: 'respiratoryRate',
      label: '呼吸',
      terms: createNumberTerms(10, 39)
    },
    {
      key: 'bloodPressure',
      label: '血压',
      terms: [
        '90/60',
        '100/60',
        '100/70',
        '110/70',
        '120/70',
        '120/80',
        '130/80',
        '130/90',
        '140/90',
        '150/90',
        '160/100'
      ].map((item) => {
        const [systolicPressure, diastolicPressure] = item.split('/').map(Number)
        return { label: item, systolicPressure, diastolicPressure }
      })
    },
    {
      key: 'weight',
      label: '体重',
      terms: createNumberTerms(30, 120)
    },
    {
      key: 'height',
      label: '身高',
      terms: createNumberTerms(120, 200)
    },
    {
      key: 'oxygen',
      label: '血氧',
      terms: createNumberTerms(90, 100, 1, (value) => `${value}%`)
    },
    {
      key: 'glucose',
      label: '血糖',
      terms: createNumberTerms(3, 20, 0.1, (value) => value.toFixed(1))
    }
  ]

  // 格式化体格检查文本
  const formatPhysicalExamText = () => {
    const parts = []
    if (physicalExam.value.temperature)
      parts.push(
        t('menus.outpatient.medicalRecord.peTextTemperature', {
          value: physicalExam.value.temperature
        })
      )
    if (physicalExam.value.systolicPressure && physicalExam.value.diastolicPressure) {
      parts.push(
        t('menus.outpatient.medicalRecord.peTextBP', {
          systolic: physicalExam.value.systolicPressure,
          diastolic: physicalExam.value.diastolicPressure
        })
      )
    } else if (physicalExam.value.systolicPressure) {
      parts.push(
        t('menus.outpatient.medicalRecord.peTextSystolicBP', {
          value: physicalExam.value.systolicPressure
        })
      )
    } else if (physicalExam.value.diastolicPressure) {
      parts.push(
        t('menus.outpatient.medicalRecord.peTextDiastolicBP', {
          value: physicalExam.value.diastolicPressure
        })
      )
    }
    if (physicalExam.value.heartRate)
      parts.push(
        t('menus.outpatient.medicalRecord.peTextHeartRate', { value: physicalExam.value.heartRate })
      )
    if (physicalExam.value.respiratoryRate)
      parts.push(
        t('menus.outpatient.medicalRecord.peTextRespiratoryRate', {
          value: physicalExam.value.respiratoryRate
        })
      )
    if (physicalExam.value.height)
      parts.push(
        t('menus.outpatient.medicalRecord.peTextHeight', { value: physicalExam.value.height })
      )
    if (physicalExam.value.weight)
      parts.push(
        t('menus.outpatient.medicalRecord.peTextWeight', { value: physicalExam.value.weight })
      )
    for (const term of splitMedicalTerms(medicalRecord.value.physicalExamination || '')) {
      if (!parts.includes(term)) {
        parts.push(term)
      }
    }
    return parts.join(t('menus.outpatient.medicalRecord.peTextSeparator'))
  }

  const physicalExamText = computed({
    get: () => formatPhysicalExamText() || medicalRecord.value.physicalExamination || '',
    set: (value: string) => {
      medicalRecord.value.physicalExamination = value
    }
  })

  const currentPhysicalExamTerms = computed(() => {
    return (
      physicalExamTermGroups.find((group) => group.key === activePhysicalExamGroup.value)?.terms ||
      []
    )
  })

  const getPhysicalExamTargetField = (term: PhysicalExamTerm) => {
    if (term.field) return term.field
    const map: Record<string, keyof typeof physicalExam.value> = {
      temperature: 'temperature',
      heartRate: 'heartRate',
      respiratoryRate: 'respiratoryRate',
      weight: 'weight',
      height: 'height'
    }
    return map[activePhysicalExamGroup.value]
  }

  const appendPhysicalExamText = (text: string) => {
    const parts = splitMedicalTerms(medicalRecord.value.physicalExamination || '')
    if (!parts.includes(text)) {
      parts.push(text)
    }
    medicalRecord.value.physicalExamination = parts.join('，')
  }

  const handlePhysicalExamTermClick = (term: PhysicalExamTerm) => {
    if (isReadOnly.value) return

    if (term.systolicPressure && term.diastolicPressure) {
      physicalExam.value.systolicPressure = term.systolicPressure
      physicalExam.value.diastolicPressure = term.diastolicPressure
      return
    }

    if (term.text) {
      appendPhysicalExamText(term.text)
      return
    }

    const targetField = getPhysicalExamTargetField(term)
    if (targetField && term.value !== undefined) {
      physicalExam.value[targetField] = term.value
      return
    }

    if (activePhysicalExamGroup.value === 'oxygen') {
      appendPhysicalExamText(`血氧 ${term.label}`)
      return
    }

    if (activePhysicalExamGroup.value === 'glucose') {
      appendPhysicalExamText(`血糖 ${term.label} mmol/L`)
    }
  }

  const updatePhysicalExamPanelPosition = () => {
    if (!physicalExamPanelVisible.value || !physicalExamFieldElement.value) return
    const rect = physicalExamFieldElement.value.getBoundingClientRect()
    if (rect.bottom < 0 || rect.top > window.innerHeight) {
      closePhysicalExamPanel()
      return
    }
    physicalExamPanelPosition.value = {
      top: rect.bottom + 4,
      left: rect.left,
      width: Math.min(rect.width, window.innerWidth - 32)
    }
  }

  const handlePhysicalExamClick = (event: Event) => {
    if (isReadOnly.value) return
    event.stopPropagation()

    let target = event.target as HTMLElement
    if (target.tagName !== 'TEXTAREA') {
      const textarea = target.querySelector('textarea')
      if (textarea) {
        target = textarea
      } else {
        const rowTextarea = target.closest('.row-content')?.querySelector('textarea')
        if (rowTextarea) {
          target = rowTextarea
        }
      }
    }

    physicalExamFieldElement.value = (target.closest('.row-content') as HTMLElement) || target
    physicalExamPanelVisible.value = true
    activeQuickTermField.value = null
    activeFieldElement.value = null
    updatePhysicalExamPanelPosition()
  }

  const closePhysicalExamPanel = () => {
    physicalExamPanelVisible.value = false
    physicalExamFieldElement.value = null
  }

  // 重置体格检查
  const resetPhysicalExam = () => {
    physicalExam.value = {
      temperature: null,
      systolicPressure: null,
      diastolicPressure: null,
      heartRate: null,
      respiratoryRate: null,
      height: null,
      weight: null
    }
  }

  // ========== 快捷词条功能 ==========
  const activeQuickTermField = ref<string | null>(null)
  const quickTermPanelPosition = ref({ top: 0, left: 0, width: 0, maxHeight: 240 })
  const activeFieldElement = ref<HTMLElement | null>(null)
  const closeAdviceTerms = () => {
    activeQuickTermField.value = null
    activeFieldElement.value = null
  }
  const QUICK_TERM_PANEL_GAP = 6
  const QUICK_TERM_PANEL_MARGIN = 16
  const QUICK_TERM_PANEL_MAX_HEIGHT = 240
  const QUICK_TERM_PANEL_MIN_HEIGHT = 112

  const splitMedicalTerms = (value: string) => {
    return value
      ? value
          .split(/[、，,]/)
          .map((item) => item.trim())
          .filter(Boolean)
      : []
  }

  const getTcmInspectionParts = () => {
    const parts: string[] = []
    for (const fieldKey of tcmInspectionFieldKeys) {
      for (const term of splitMedicalTerms(medicalRecord.value[fieldKey] || '')) {
        if (!parts.includes(term)) {
          parts.push(term)
        }
      }
    }
    return parts
  }

  const tcmInspectionValue = computed({
    get: () => getTcmInspectionParts().join('，'),
    set: (value: string) => {
      medicalRecord.value.lookDiagnosis = value
      medicalRecord.value.listenDiagnosis = ''
      medicalRecord.value.askDiagnosis = ''
      medicalRecord.value.pulseDiagnosis = ''
    }
  })

  const openTcmTermPanel = (event: Event) => {
    handleFieldClick(TCM_INSPECTION_FIELD_KEY, event)
  }

  const getTcmTermTargetKey = (term: string, groupIndex?: number) => {
    const matchedGroup =
      groupIndex === undefined
        ? tcmInspectionTermGroups.find((group) => group.terms.includes(term))
        : tcmInspectionTermGroups[groupIndex]
    return matchedGroup?.targetKey || 'lookDiagnosis'
  }

  const getQuickTermPanelPosition = (
    rect: DOMRect,
    contentHeight = QUICK_TERM_PANEL_MAX_HEIGHT
  ) => {
    const panelWidth = Math.min(rect.width, window.innerWidth - QUICK_TERM_PANEL_MARGIN * 2)
    const scrollBounds = activeFieldElement.value
      ?.closest('.el-scrollbar__wrap')
      ?.getBoundingClientRect()
    const bottomBoundary = Math.min(window.innerHeight, scrollBounds?.bottom ?? window.innerHeight)
    const topBoundary = Math.max(0, scrollBounds?.top ?? 0)
    const availableBelow = Math.max(0, bottomBoundary - rect.bottom - QUICK_TERM_PANEL_MARGIN)
    const availableAbove = Math.max(0, rect.top - topBoundary - QUICK_TERM_PANEL_MARGIN)
    const shouldOpenAbove =
      availableBelow < QUICK_TERM_PANEL_MIN_HEIGHT && availableAbove > availableBelow
    const availableHeight = shouldOpenAbove ? availableAbove : availableBelow
    const maxHeight = Math.max(
      QUICK_TERM_PANEL_MIN_HEIGHT,
      Math.min(QUICK_TERM_PANEL_MAX_HEIGHT, availableHeight || QUICK_TERM_PANEL_MAX_HEIGHT)
    )
    const renderedHeight = Math.min(contentHeight, maxHeight)

    return {
      top: shouldOpenAbove
        ? Math.max(
            topBoundary + QUICK_TERM_PANEL_MARGIN,
            rect.top - renderedHeight - QUICK_TERM_PANEL_GAP
          )
        : Math.min(
            rect.bottom + QUICK_TERM_PANEL_GAP,
            bottomBoundary - renderedHeight - QUICK_TERM_PANEL_MARGIN
          ),
      left: Math.max(
        QUICK_TERM_PANEL_MARGIN,
        Math.min(rect.left, window.innerWidth - panelWidth - QUICK_TERM_PANEL_MARGIN)
      ),
      width: panelWidth,
      maxHeight
    }
  }

  const getAdvicePanelHeight = () =>
    (document.querySelector<HTMLElement>('.advice-terms-picker .el-scrollbar__wrap')
      ?.scrollHeight || 200) + 40

  // 处理输入框点击(包括边框区域)
  const handleFieldClick = (fieldKey: string, event: Event) => {
    if (isReadOnly.value) return
    event.stopPropagation() // 阻止事件冒泡

    // 词条面板统一跟随整行输入区域，避免望闻问切右侧按钮挤窄弹窗。
    const eventTarget = event.target as HTMLElement
    const target = eventTarget.closest<HTMLElement>('.row-content') || eventTarget

    const rect = target.getBoundingClientRect()

    // 显示快捷词条面板 - 使用fixed定位，直接使用视口坐标
    activeQuickTermField.value = fieldKey
    activeFieldElement.value = target
    closePhysicalExamPanel()
    quickTermPanelPosition.value = getQuickTermPanelPosition(
      rect,
      fieldKey === 'advice' ? getAdvicePanelHeight() : QUICK_TERM_PANEL_MAX_HEIGHT
    )
    if (fieldKey === 'advice') {
      nextTick(() => {
        if (activeQuickTermField.value === fieldKey && activeFieldElement.value === target) {
          updateQuickTermPosition()
        }
      })
    }
  }

  // 更新面板位置（滚动时调用）
  const updateQuickTermPosition = () => {
    if (!activeFieldElement.value || !activeQuickTermField.value) return
    const rect = activeFieldElement.value.getBoundingClientRect()
    // 如果输入框滚出视口，关闭面板
    if (rect.bottom < 0 || rect.top > window.innerHeight) {
      activeQuickTermField.value = null
      activeFieldElement.value = null
      return
    }
    const isAdvice = activeQuickTermField.value === 'advice'
    quickTermPanelPosition.value = getQuickTermPanelPosition(
      rect,
      isAdvice ? getAdvicePanelHeight() : QUICK_TERM_PANEL_MAX_HEIGHT
    )
  }

  // 处理输入框聚焦
  const handleFieldFocus = (fieldKey: string, event: Event) => {
    if (isReadOnly.value) return
    handleFieldClick(fieldKey, event)
  }

  // 点击快捷词条
  const handleQuickTermClick = (term: string, groupIndex?: number) => {
    if (!activeQuickTermField.value) return

    if (activeQuickTermField.value === TCM_INSPECTION_FIELD_KEY) {
      const targetKey = getTcmTermTargetKey(term, groupIndex)
      const parts = splitMedicalTerms(medicalRecord.value[targetKey] || '')
      const index = parts.indexOf(term)

      if (index !== -1) {
        parts.splice(index, 1)
      } else {
        parts.push(term)
      }

      medicalRecord.value[targetKey] = parts.join('，')
      return
    }

    if (activeQuickTermField.value === 'advice') {
      const parts = adviceRecord.value.advice
        .split(/\n/)
        .map((item) => item.trim())
        .filter(Boolean)
      const index = parts.indexOf(term)

      if (index !== -1) {
        parts.splice(index, 1)
      } else {
        parts.push(term)
      }

      adviceRecord.value.advice = parts.join('\n')
      return
    }

    const currentValue = medicalRecord.value[activeQuickTermField.value] || ''
    // 按顿号分割，处理可能存在的空格
    const parts = splitMedicalTerms(currentValue)

    const index = parts.indexOf(term)
    if (index !== -1) {
      // 如果已存在，则移除（实现反选/切换功能）
      parts.splice(index, 1)
    } else {
      // 如果不存在，则添加
      parts.push(term)
    }

    medicalRecord.value[activeQuickTermField.value] = parts.join('、')
  }

  // 点击外部区域关闭面板
  const handleClickOutside = (event: MouseEvent) => {
    const target = event.target as HTMLElement

    // 检查是否点击在快捷词条面板内
    const panel = document.querySelector('.quick-terms-floating-panel')
    if (panel && panel.contains(target)) {
      return
    }

    const physicalExamPanel = document.querySelector('.physical-exam-terms-panel')
    if (physicalExamPanel && physicalExamPanel.contains(target)) {
      return
    }

    // 检查是否点击在输入框内
    const isInputClick =
      target.tagName === 'TEXTAREA' ||
      target.closest('.row-content') !== null ||
      target.closest('.pe-row-container') !== null

    if (!isInputClick) {
      activeQuickTermField.value = null
      activeFieldElement.value = null
      closePhysicalExamPanel()
    }
  }

  // 挂载时添加全局点击监听
  onMounted(() => {
    document.addEventListener('click', handleClickOutside)
    // 使用 capture 模式监听所有滚动事件，确保能捕获任意容器的滚动
    document.addEventListener('scroll', updateQuickTermPosition, { capture: true, passive: true })
    document.addEventListener('scroll', updatePhysicalExamPanelPosition, {
      capture: true,
      passive: true
    })
  })

  // 卸载时移除监听
  onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
    document.removeEventListener('scroll', updateQuickTermPosition, { capture: true })
    document.removeEventListener('scroll', updatePhysicalExamPanelPosition, { capture: true })
  })

  // 获取当前字段的快捷词条
  const getCurrentQuickTerms = computed(() => {
    if (!activeQuickTermField.value) return []
    if (activeQuickTermField.value === TCM_INSPECTION_FIELD_KEY) {
      return tcmInspectionTermGroups.map(({ label, terms }) => ({ label, terms }))
    }
    return medicalQuickTerms[activeQuickTermField.value] || []
  })

  // 计算已启用的字段（不包括诊断结果）
  const enabledFields = computed(() => {
    const enabled = availableFields.value.filter(
      (field) => field.enabled && !field.isSpecial && field.key !== 'diagnosis'
    )

    // 确保主诉在第一位
    const chiefComplaint = enabled.find((f) => f.key === 'chiefComplaint')
    const others = enabled.filter((f) => f.key !== 'chiefComplaint')

    const result = []
    if (chiefComplaint) result.push(chiefComplaint)
    result.push(...others)

    return result
  })

  // 判断诊断结果是否启用
  const isDiagnosisEnabled = computed(() => {
    const field = availableFields.value.find((f) => f.key === 'diagnosis')
    return field?.enabled ?? true
  })

  // 获取诊断结果字段
  const diagnosisField = computed(() => {
    return availableFields.value.find((f) => f.key === 'diagnosis')
  })

  const getAvailableField = (key: string) => {
    return availableFields.value.find((field) => field.key === key)
  }

  const medicalRows = computed(() => {
    const keys = [
      'chiefComplaint',
      'presentIllness',
      'pastHistory',
      'personalHistory',
      'allergyHistory',
      'menstrualHistory',
      'epidemiologicalHistory',
      'familyHistory',
      TCM_INSPECTION_FIELD_KEY,
      'physicalExamination',
      'auxiliaryExamination',
      'differentialDiagnosis',
      'diagnosis',
      'syndrome',
      'treatment',
      'formula',
      'disposition'
    ]
    return keys.flatMap((key) => {
      if (key === TCM_INSPECTION_FIELD_KEY) {
        return tcmInspectionKeys.some((field) => fieldEnabledState.value[field])
          ? [{ key, label: '望闻问切', required: false, placeholder: '' }]
          : []
      }
      const field = getAvailableField(key)
      return field?.enabled ? [field] : []
    })
  })

  const normalizeFormatFields = (source: Record<string, unknown>, mode: MedicalTemplate) => {
    const fields = getDefaultMedicalFields(mode)
    for (const key of Object.keys(fields)) {
      if (typeof source[key] === 'boolean') fields[key] = source[key] as boolean
    }
    fields.chiefComplaint = true
    fields.diagnosis = true
    return fields
  }
  const saveSettingsToLocal = () => {
    templateFieldSettings[currentTemplate.value] = { ...fieldEnabledState.value }
    try {
      localStorage.setItem(
        formatSettingsKey.value,
        JSON.stringify({
          currentTemplate: currentTemplate.value,
          templateFields: templateFieldSettings
        })
      )
    } catch {
      /* 本机设置存储不可用时仍可继续编辑病历。 */
    }
  }
  const applyTemplate = (template: MedicalTemplate) => {
    templateFieldSettings[currentTemplate.value] = { ...fieldEnabledState.value }
    currentTemplate.value = template
    fieldEnabledState.value = normalizeFormatFields(templateFieldSettings[template] || {}, template)
    closeAdviceTerms()
    closePhysicalExamPanel()
    saveSettingsToLocal()
  }
  const handleTemplateChange = (value: MedicalTemplate) => {
    if (!isReadOnly.value && !submittingVisit.value && isMedicalTemplate(value))
      applyTemplate(value)
  }
  const toggleFormatField = (key: string, enabled: boolean) => {
    if (isReadOnly.value || submittingVisit.value || ['chiefComplaint', 'diagnosis'].includes(key))
      return
    if (key === 'tcmInspection') {
      for (const field of tcmInspectionKeys) fieldEnabledState.value[field] = enabled
    } else if (key in fieldEnabledState.value) {
      fieldEnabledState.value[key] = enabled
    }
    closeAdviceTerms()
    closePhysicalExamPanel()
  }
  const loadSettingsFromLocal = () => {
    try {
      const raw = localStorage.getItem(formatSettingsKey.value)
      if (!raw) return
      const saved = JSON.parse(raw)
      const mode: MedicalTemplate = isMedicalTemplate(saved.currentTemplate)
        ? saved.currentTemplate
        : 'western'
      for (const template of ['western', 'chinese'] as const) {
        if (saved.templateFields?.[template])
          templateFieldSettings[template] = normalizeFormatFields(
            saved.templateFields[template],
            template
          )
      }
      // 兼容原来的两种模板设置；治法默认收起。
      const legacy = Array.isArray(saved.enabledFields)
        ? Object.fromEntries(
            saved.enabledFields
              .filter(
                (field: any) => typeof field?.key === 'string' && typeof field.enabled === 'boolean'
              )
              .map((field: any) => [field.key, field.enabled])
          )
        : {}
      if (!saved.templateFields) legacy.treatment = false
      currentTemplate.value = mode
      fieldEnabledState.value = normalizeFormatFields(templateFieldSettings[mode] || legacy, mode)
    } catch {
      /* 设置格式无效时沿用默认布局。 */
    }
  }
  const getRecordFormat = () => ({
    enabled_fields: { ...fieldEnabledState.value },
    fields: Object.fromEntries(
      extraMedicalFieldKeys.map((key) => [key, medicalRecord.value[key] || null])
    )
  })
  const restoreRecordFormat = (record: any) => {
    const mode = isMedicalTemplate(record.template_type) ? record.template_type : 'western'
    currentTemplate.value = mode
    fieldEnabledState.value = normalizeFormatFields(
      record.record_format?.enabled_fields ||
        Object.fromEntries(
          availableFields.value
            .filter((field) => medicalRecord.value[field.key])
            .map((field) => [field.key, true])
        ),
      mode
    )
    for (const key of extraMedicalFieldKeys) {
      medicalRecord.value[key] =
        typeof record.record_format?.fields?.[key] === 'string'
          ? record.record_format.fields[key]
          : ''
    }
  }
  watch(fieldEnabledState, saveSettingsToLocal, { deep: true })
  onMounted(loadSettingsFromLocal)

  // 当前就诊记录ID（保存病历后会更新）
  const currentVisitId = ref<number | null>(null)

  // 处方列表
  const prescriptionList = ref<PrescriptionLine[]>([])
  const prescriptionServices = ref<PrescriptionService[]>([])
  const defaultHerbalRegimen = (): HerbalRegimen => ({
    doses: 1,
    dailyDoses: 1,
    form: '饮片',
    processing: false,
    processingMethod: '自煎',
    usage: '煎服',
    frequency: '1日2次',
    volume: 150
  })
  const herbalRegimen = ref<HerbalRegimen>(defaultHerbalRegimen())

  // 编辑器快照用于恢复布局与草稿；正式处方和收费仍通过各自接口提交。
  const getPrescriptionEditorState = () => ({
    items: numberInfusionGroups(prescriptionList.value),
    services: prescriptionServices.value,
    regimen: herbalRegimen.value
  })
  const restorePrescriptionEditor = (record: any) => {
    const state = record.prescription_editor
    if (!state) return
    if (Array.isArray(state.items)) prescriptionList.value = state.items
    if (Array.isArray(state.services)) prescriptionServices.value = state.services
    herbalRegimen.value = { ...defaultHerbalRegimen(), ...state.regimen }
  }

  // 医嘱建议
  const adviceRecord = ref({
    advice: ''
  })

  const getAdviceText = () => adviceRecord.value.advice.trim()

  const normalizeAdviceText = (source: any) => {
    if (!source) return ''
    if (typeof source === 'string') return source.trim()
    if (source.advice) return String(source.advice).trim()
    if (source.raw) return String(source.raw).trim()

    const parts: string[] = []
    if (source.advice_medication) parts.push(`用药指导：${source.advice_medication}`)
    if (source.advice_lifestyle) parts.push(`生活建议：${source.advice_lifestyle}`)
    if (source.advice_precautions) parts.push(String(source.advice_precautions))
    if (source.medication) parts.push(`用药指导：${source.medication}`)
    if (source.lifestyle) parts.push(`生活建议：${source.lifestyle}`)
    if (source.precautions) parts.push(String(source.precautions))
    if (source.medication_guide) parts.push(`用药指导：${source.medication_guide}`)
    if (source.diet) parts.push(`饮食：${source.diet}`)
    if (source.warning_signs?.length) parts.push(`警惕症状：${source.warning_signs.join('、')}`)

    return parts.join('\n').trim()
  }

  const setAdviceRecord = (source: any) => {
    adviceRecord.value = {
      advice: normalizeAdviceText(source)
    }
  }

  // ========== 小程序诊前补充读取 ==========
  const portalItems = ref<PortalItem[]>([])
  let portalLoadGeneration = 0
  const canViewPatientPortal = computed(() =>
    [...workspaceStore.permissions, ...workspaceStore.buttons].includes('PATIENT_VIEW')
  )
  const canEditPatientPortal = computed(() =>
    [...workspaceStore.permissions, ...workspaceStore.buttons].includes('PATIENT_EDIT')
  )
  const activePortalPatientId = computed(() => Number(getPatientId(patientProfile.value)) || 0)

  const loadOutpatientPortalItems = async () => {
    const pid = activePortalPatientId.value
    const current = ++portalLoadGeneration
    if (!pid || !canViewPatientPortal.value) {
      portalItems.value = []
      return
    }
    try {
      const res = await fetchPortalItems(pid, 1)
      if (current === portalLoadGeneration) {
        portalItems.value = Array.isArray(res?.list) ? res.list : []
      }
    } catch {
      if (current === portalLoadGeneration) {
        portalItems.value = []
      }
    }
  }

  const applyPortalPrecheck = (field: 'chiefComplaint' | 'presentIllness', text: string) => {
    if (isReadOnly.value) return
    const clean = text.trim()
    if (!clean) return
    if (field === 'presentIllness') {
      fieldEnabledState.value.presentIllness = true
    }
    const existing = (medicalRecord.value[field] || '').trim()
    if (existing.includes(clean)) {
      ElMessage.info(`该诊前补充已包含在${field === 'chiefComplaint' ? '主诉' : '现病史'}中`)
      return
    }
    medicalRecord.value[field] = existing ? `${existing}；${clean}` : clean
    ElMessage.success(`已带入${field === 'chiefComplaint' ? '主诉' : '现病史'}`)
  }

  watch(
    () => [activePortalPatientId.value, canViewPatientPortal.value] as const,
    () => {
      void loadOutpatientPortalItems()
    },
    { immediate: true }
  )

  const doctorPriceEdit = ref(false)
  const prescriptionAmountOverride = ref<number>()
  onMounted(async () => {
    try {
      const settings = await fetchClinicSettings()
      doctorPriceEdit.value = settings.fee.doctor_price_edit
      printClinicProfile.value = settings.clinic
    } catch {
      doctorPriceEdit.value = false
    }
  })
  watch(
    () => props.patient,
    () => {
      prescriptionAmountOverride.value = undefined
    }
  )
  // ========== 费用计算 ==========
  // 挂号费
  const registerFee = computed(() => {
    if (isQuickMode.value) return Number(quickForm.value.fee) || 0
    return (
      Number(
        props.patient?.fee ?? props.patient?.registerFee ?? props.patient?.register_fee ?? 0
      ) || 0
    )
  })

  const prefillPatientHistory = async (patient: any) => {
    if (!patient || patient.rawStatus !== 1) return
    const patientId = Number(getPatientId(patient))
    await loadPatientDetail()
    if (
      Number(getPatientId(props.patient)) !== patientId ||
      currentVisitId.value ||
      isReadOnly.value
    )
      return
    const profile = patientInfoData.value
    if (!medicalRecord.value.pastHistory && profile?.past_history)
      medicalRecord.value.pastHistory = profile.past_history
    if (!medicalRecord.value.allergyHistory && profile?.allergy_history)
      medicalRecord.value.allergyHistory = profile.allergy_history
  }
  onMounted(() => prefillPatientHistory(props.patient))

  // 监听患者变化，重置就诊记录ID
  watch(
    () => props.patient,
    (newPatient) => {
      if (submittingVisit.value && getRegisterId(newPatient) && getRegisterId(newPatient) === getRegisterId(selectedExistingPatient.value)) return
      quickDraftReady.value = false
      registeredKind.value = undefined
      revisit.value = emptyRevisit()
      ++quickModeVersion
      currentVisitId.value = null
      selectedExistingPatient.value = null
      closePatientArchiveDialog()
      patientInfoData.value = null
      loadedPatientInfoId.value = null
      loadingPatientInfo.value = false
      // 清空表单数据
      medicalRecord.value = createEmptyMedicalRecord()
      resetPhysicalExam()
      prescriptionList.value = []
      prescriptionServices.value = []
      herbalRegimen.value = defaultHerbalRegimen()
      setAdviceRecord(null)
      tcmPrescriptionData.value = null

      if (newPatient) {
        isQuickMode.value = false
        // 已完成（status=3）：加载后端记录（只读）
        if (newPatient.rawStatus === 3) {
          loadCompletedVisitData(newPatient)
        } else if (newPatient.rawStatus === 5) {
          // 待回诊（status=5）：恢复就诊状态并加载之前的病历
          handleResumeFromExamination(newPatient)
        } else if (newPatient.rawStatus === 2) {
          // 就诊中（status=2）：先尝试加载后端已有的就诊记录，如果没有则恢复本地暂存
          loadInProgressVisitData(newPatient)
        } else {
          // 待诊（status=1）：尝试恢复本地暂存的病历
          restoreDraftRecord()
          prefillPatientHistory(newPatient)
        }
      } else {
        enterQuickMode()
      }
    }
  )

  // 加载就诊中患者的就诊记录
  const loadInProgressVisitData = async (patient: any) => {
    loadingVisitData.value = true
    try {
      const patientId = patient.id || patient.patient_id
      const registerId = patient.registerId
      if (!patientId) {
        restoreDraftRecord()
        return
      }

      const visitData = (await fetchGetPatientVisitRecords(patientId, { scope: 'current', register_id: getRegisterId(patient) })) as any
      if (getRegisterId(patient) !== getRegisterId(props.patient) || getPatientId(patient) !== getPatientId(props.patient)) return
      const records = visitData?.list || visitData || []

      if (!Array.isArray(records) || records.length === 0) {
        restoreDraftRecord()
        return
      }

      // 通过 register_id 匹配当前挂号对应的就诊记录
      const matchedRecord = records.find((r: any) => r.register_id === registerId)
      if (!matchedRecord) {
        restoreDraftRecord()
        return
      }

      // 设置就诊记录ID
      currentVisitId.value = matchedRecord.id

      // 回填病历数据
      medicalRecord.value = {
        chiefComplaint: matchedRecord.complaint || matchedRecord.chief_complaint || '',
        presentIllness: matchedRecord.present_illness || '',
        pastHistory: matchedRecord.past_history || '',
        allergyHistory: matchedRecord.allergy_history || '',
        familyHistory: matchedRecord.family_history || '',
        personalHistory: matchedRecord.personal_history || '',
        lookDiagnosis: matchedRecord.look_diagnosis || '',
        listenDiagnosis: matchedRecord.listen_diagnosis || '',
        askDiagnosis: matchedRecord.ask_diagnosis || '',
        pulseDiagnosis: matchedRecord.pulse_diagnosis || '',
        syndrome: matchedRecord.syndrome || '',
        treatment: matchedRecord.treatment || '',
        diagnosis: matchedRecord.diagnosis || ''
      }

      registeredKind.value = matchedRecord.revisit ? '复诊' : matchedRecord.register?.visit_kind
      revisit.value = { ...emptyRevisit(), ...matchedRecord.revisit }
      restoreRecordFormat(matchedRecord)

      // 回填体格检查
      if (matchedRecord.pe_temperature)
        physicalExam.value.temperature = matchedRecord.pe_temperature
      if (matchedRecord.pe_systolic_bp)
        physicalExam.value.systolicPressure = matchedRecord.pe_systolic_bp
      if (matchedRecord.pe_diastolic_bp)
        physicalExam.value.diastolicPressure = matchedRecord.pe_diastolic_bp
      if (matchedRecord.pe_heart_rate) physicalExam.value.heartRate = matchedRecord.pe_heart_rate
      if (matchedRecord.pe_respiratory_rate)
        physicalExam.value.respiratoryRate = matchedRecord.pe_respiratory_rate
      if (matchedRecord.pe_height) physicalExam.value.height = matchedRecord.pe_height
      if (matchedRecord.pe_weight) physicalExam.value.weight = matchedRecord.pe_weight

      // 回填处方
      const prescriptions = matchedRecord.prescription_orders || []
      if (prescriptions.length > 0 && prescriptions[0].drug_items) {
        prescriptionList.value = prescriptions[0].drug_items.map((item: any) => ({
          drugId: item.drug_id,
          name: item.drug?.name || item.drug_name || '',
          spec: item.spec || '',
          unit: item.unit || '',
          price: parseFloat(item.unit_price) || 0,
          quantity: item.quantity || 1,
          usage: item.usage || item.drug?.usage || '',
          dosage: String(item.dosage || item.drug?.dosage || ''),
          dosageUnit: item.dosage_unit || item.drug?.dosage_unit || item.unit || '',
          groupNo: item.group_no || 0,
          dropRate: item.drop_rate || '',
          skinTest: item.skin_test || '',
          remark: item.remark || item.drug?.remark || '',
          frequency: item.frequency || item.drug?.frequency || '',
          days: item.course || item.drug?.default_days || 3
        }))
      }

      // 回填医嘱
      setAdviceRecord(matchedRecord)
      restorePrescriptionEditor(matchedRecord)
      restoreDraftRecord()
    } catch (error) {
      console.error('加载就诊记录失败:', error)
      restoreDraftRecord()
    } finally {
      loadingVisitData.value = false
    }
  }

  // 恢复待回诊患者的就诊
  const handleResumeFromExamination = async (patient: any) => {
    try {
      // 调用后端接口恢复就诊状态
      await fetchResumeFromExamination(patient.registerId)
      // 更新本地状态
      patient.rawStatus = 2
      ElMessage.success('患者已恢复就诊')
      // 加载之前的病历数据
      loadCompletedVisitData(patient)
      // 刷新患者列表
      emit('visit-completed')
    } catch (err: any) {
      ElMessage.error(err?.message || '恢复就诊失败')
    }
  }

  // 加载已诊患者的就诊记录数据
  const loadCompletedVisitData = async (patient: any) => {
    loadingVisitData.value = true
    try {
      const patientId = patient.id || patient.patient_id
      if (!patientId) return

      const visitData = (await fetchGetPatientVisitRecords(patientId, { scope: 'current', register_id: getRegisterId(patient) })) as any
      if (getRegisterId(patient) !== getRegisterId(props.patient) || getPatientId(patient) !== getPatientId(props.patient)) return
      const records = visitData?.list || visitData || []

      if (!Array.isArray(records) || records.length === 0) return

      // 通过 register_id 匹配当前挂号对应的就诊记录
      const matchedRecord =
        records.find((r: any) => r.register_id === patient.registerId)

      if (!matchedRecord) return

      // 设置就诊记录ID
      currentVisitId.value = matchedRecord.id

      // 回填病历数据
      medicalRecord.value = {
        chiefComplaint: matchedRecord.complaint || matchedRecord.chief_complaint || '',
        presentIllness: matchedRecord.present_illness || '',
        pastHistory: matchedRecord.past_history || '',
        allergyHistory: matchedRecord.allergy_history || '',
        familyHistory: matchedRecord.family_history || '',
        personalHistory: matchedRecord.personal_history || '',
        lookDiagnosis: matchedRecord.look_diagnosis || '',
        listenDiagnosis: matchedRecord.listen_diagnosis || '',
        askDiagnosis: matchedRecord.ask_diagnosis || '',
        pulseDiagnosis: matchedRecord.pulse_diagnosis || '',
        syndrome: matchedRecord.syndrome || '',
        treatment: matchedRecord.treatment || '',
        differentialDiagnosis: matchedRecord.differential_diagnosis || '',
        diagnosis: matchedRecord.diagnosis || ''
      }

      registeredKind.value = matchedRecord.revisit ? '复诊' : matchedRecord.register?.visit_kind
      revisit.value = { ...emptyRevisit(), ...matchedRecord.revisit }
      restoreRecordFormat(matchedRecord)

      // 回填体格检查数据
      physicalExam.value = {
        temperature: matchedRecord.pe_temperature ?? null,
        systolicPressure: matchedRecord.pe_systolic_bp ?? null,
        diastolicPressure: matchedRecord.pe_diastolic_bp ?? null,
        heartRate: matchedRecord.pe_heart_rate ?? null,
        respiratoryRate: matchedRecord.pe_respiratory_rate ?? null,
        height: matchedRecord.pe_height ?? null,
        weight: matchedRecord.pe_weight ?? null
      }

      // 回填医嘱建议
      setAdviceRecord(matchedRecord)

      // 从诊断单回填诊断（仅当就诊记录中没有诊断时）
      const diagnoses = matchedRecord.diagnosis_orders || []
      if (diagnoses.length > 0) {
        const mainDiagnosis = diagnoses[0]
        if (mainDiagnosis.conclusion && !medicalRecord.value.diagnosis) {
          medicalRecord.value.diagnosis = mainDiagnosis.conclusion
        }
      }

      // 回填处方数据
      const prescriptions = matchedRecord.prescription_orders || []
      if (prescriptions.length > 0) {
        const allDrugs: any[] = []
        prescriptions.forEach((p: any) => {
          if (p.drug_items) {
            p.drug_items.forEach((item: any) => {
              const drug = item.drug || {}
              const isSplit = !!item.is_split_sale
              allDrugs.push({
                drugId: item.drug_id,
                name: drug.name || item.drug_name || '',
                spec: item.spec || '',
                quantity: item.quantity || 1,
                unit: item.unit || '盒',
                originalUnit: isSplit ? drug.unit || '盒' : item.unit || '盒',
                usage: item.usage || drug.usage || '',
                dosage: item.dosage || drug.dosage || '',
                dosageUnit: item.dosage_unit || drug.dosage_unit || item.unit || '',
                groupNo: item.group_no || 0,
                dropRate: item.drop_rate || '',
                skinTest: item.skin_test || '',
                remark: item.remark || drug.remark || '',
                frequency: item.frequency || drug.frequency || '',
                days: item.course || item.days || drug.default_days || 3,
                price: isSplit
                  ? parseFloat(drug.sell_price) || 0
                  : parseFloat(item.unit_price) || 0,
                categoryName: drug.category?.name || item.category_name || '',
                allowSplitSale: drug.allow_split_sale === 1,
                splitPrice: parseFloat(drug.split_price) || parseFloat(item.unit_price) || 0,
                minPackQty: drug.min_pack_qty || 1,
                minPackUnit: drug.min_pack_unit || '片',
                isSplitSale: isSplit
              })
            })
          }
        })
        prescriptionList.value = allDrugs
      }

      restorePrescriptionEditor(matchedRecord)
    } catch (error) {
      console.error('加载就诊记录失败:', error)
    } finally {
      loadingVisitData.value = false
    }
  }

  // 监听复制的历史记录数据
  watch(
    () => props.copiedRecord,
    (newRecord) => {
      if (newRecord) {
        // 填充病历数据
        medicalRecord.value = {
          onsetDate: medicalRecord.value.onsetDate || getTodayOnsetDate(),
          chiefComplaint: newRecord.complaint || '',
          presentIllness: newRecord.presentIllness || '',
          pastHistory: newRecord.pastHistory || '',
          allergyHistory: newRecord.allergyHistory || '',
          diagnosis: newRecord.diagnosis || ''
        }

        // 填充处方数据
        if (newRecord.prescriptionItems && newRecord.prescriptionItems.length > 0) {
          prescriptionList.value = newRecord.prescriptionItems.map((item: any) => ({
            name: item.drug_name || item.name,
            spec: item.spec || '',
            quantity: item.quantity || 1,
            unit: item.unit || '盒',
            usage: item.usage || '',
            dosage: item.dosage || '',
            dosageUnit: item.dosageUnit || item.dosage_unit || item.unit || '',
            groupNo: item.groupNo || item.group_no || 0,
            dropRate: item.dropRate || item.drop_rate || '',
            skinTest: item.skinTest || item.skin_test || '',
            remark: item.remark || '',
            frequency: item.frequency || '',
            days: item.days || 3,
            price: item.price || 0,
            categoryName: item.category_name || item.categoryName || ''
          }))
        }

        // 填充医嘱建议
        if (newRecord.advice) {
          setAdviceRecord(newRecord.advice)
        }

        ElMessage.success(t('menus.outpatient.medicalRecord.copiedHistory'))
      }
    },
    { deep: true }
  )

  const isInjectionDrug = (drug: any) => {
    const usageStr = drug.usage || ''
    const categoryStr = drug.type || drug.category || drug.dosageForm || ''
    return ['注射', '滴注', '静推', '输液', '皮下', '肌注', '静脉', '静滴'].some(
      (k) => usageStr.includes(k) || categoryStr.includes(k)
    )
  }

  const hasInjectionDrugs = computed(() => {
    return prescriptionList.value.some(isInjectionDrug)
  })

  const medicalPrintDocument = computed(() => {
    const profile =
      isQuickMode.value && !selectedExistingPatient.value
        ? { ...quickForm.value, birth_date: quickForm.value.birthDate }
        : patientProfile.value
    const age = getPatientAgeParts(profile)
    const doctor = quickDoctorOptions.value.find(
      (item: any) => item.id === quickForm.value.doctorId
    )
    const department = departmentList.value.find((item: any) => item.id === quickForm.value.deptId)
    const vitalSigns = [
      ['体温', physicalExam.value.temperature, '℃'],
      ['心率', physicalExam.value.heartRate, '次/分'],
      ['呼吸', physicalExam.value.respiratoryRate, '次/分'],
      ['身高', physicalExam.value.height, 'cm'],
      ['体重', physicalExam.value.weight, 'kg']
    ]
      .filter(([, value]) => value !== null && value !== undefined)
      .map(([label, value, unit]) => `${label} ${value}${unit}`)
    if (
      physicalExam.value.systolicPressure !== null ||
      physicalExam.value.diastolicPressure !== null
    )
      vitalSigns.push(
        `血压 ${physicalExam.value.systolicPressure ?? '—'}/${physicalExam.value.diastolicPressure ?? '—'} mmHg`
      )
    const fields = [
      ['主诉', medicalRecord.value.chiefComplaint],
      ['现病史', medicalRecord.value.presentIllness],
      ['既往史', medicalRecord.value.pastHistory],
      ['过敏史', medicalRecord.value.allergyHistory],
      ['个人史', medicalRecord.value.personalHistory],
      ['家族史', medicalRecord.value.familyHistory],
      ['月经婚育史', medicalRecord.value.menstrualHistory],
      ['流行病史', medicalRecord.value.epidemiologicalHistory],
      ['望诊', medicalRecord.value.lookDiagnosis],
      ['闻诊', medicalRecord.value.listenDiagnosis],
      ['问诊', medicalRecord.value.askDiagnosis],
      ['切诊', medicalRecord.value.pulseDiagnosis],
      ['体格检查', medicalRecord.value.physicalExamination],
      ['辅助检查', medicalRecord.value.auxiliaryExamination],
      ['诊断', medicalRecord.value.diagnosis],
      ['鉴别诊断', medicalRecord.value.differentialDiagnosis],
      ['中医辨证', medicalRecord.value.syndrome],
      ['治法', medicalRecord.value.treatment],
      ['方药', medicalRecord.value.formula],
      ['处置', medicalRecord.value.disposition],
      ['医嘱', getAdviceText()]
    ]
    const buildGroupedDrugRows = (kind: 'western' | 'external') => {
      const kindLines = prescriptionList.value.filter((item) => prescriptionKind(item) === kind)
      const groupNos = [
        ...new Set(kindLines.map((item) => item.groupNo || 0).filter((num) => num > 0))
      ].sort((a, b) => a - b)
      const groupOrdinals = new Map(groupNos.map((num, index) => [num, String(index + 1)]))
      const ordered = [
        ...groupNos.flatMap((num) => kindLines.filter((item) => (item.groupNo || 0) === num)),
        ...kindLines.filter((item) => !item.groupNo)
      ]
      return ordered.map((item) => ({
        groupLabel: item.groupNo ? groupOrdinals.get(item.groupNo) || String(item.groupNo) : '—',
        name: item.name,
        spec: item.spec || '',
        dosage: item.dosage ? `${item.dosage}${item.dosageUnit || ''}` : '',
        usage: item.usage || '',
        frequency: item.frequency || '',
        course: item.days ? `${item.days}天` : '',
        quantity:
          `${item.quantity ?? ''}${item.isSplitSale ? item.minPackUnit || '' : item.unit || ''}`.trim(),
        remark: item.remark || ''
      }))
    }
    const westernDrugs = buildGroupedDrugRows('western')
    const externalDrugs = buildGroupedDrugRows('external')
    const infusionLines = prescriptionList.value.filter(
      (item) => prescriptionKind(item) === 'infusion'
    )
    const infusionGroupMap = new Map<number, PrescriptionLine[]>()
    for (const item of infusionLines) {
      const num = item.groupNo || 1
      if (!infusionGroupMap.has(num)) infusionGroupMap.set(num, [])
      infusionGroupMap.get(num)!.push(item)
    }
    const infusionGroups = [...infusionGroupMap.entries()]
      .sort(([a], [b]) => a - b)
      .map(([, groupItems], index) => {
        const first = groupItems[0]
        return {
          groupLabel: String(index + 1),
          regimen: [
            first?.usage || '静脉滴注',
            first?.dropRate || '',
            first?.frequency || '',
            first?.days ? `共 ${first.days} 天` : ''
          ]
            .filter(Boolean)
            .join(' · '),
          items: groupItems.map((item) => ({
            name: item.name,
            spec: item.spec || '',
            skinTest: item.skinTest || '',
            dosage: item.dosage ? `${item.dosage}${item.dosageUnit || ''}` : '',
            quantity:
              `${item.quantity ?? ''}${item.isSplitSale ? item.minPackUnit || '' : item.unit || ''}`.trim(),
            remark: item.remark || ''
          }))
        }
      })
    const herbalLines = prescriptionList.value.filter((item) => prescriptionKind(item) === 'herbal')
    const aiFallbackHerbs = tcmPrescriptionData.value?.herbs || []
    let herbalPrescription = null
    if (herbalLines.length) {
      const form = herbalRegimen.value.form || '饮片'
      const processing =
        form === '饮片'
          ? herbalRegimen.value.processingMethod ||
            (herbalRegimen.value.processing ? '代煎' : '自煎')
          : ''
      const unitTotals = new Map<string, number>()
      herbalLines.forEach((item) => {
        const qty = Number(item.quantity || 0)
        if (!Number.isFinite(qty) || qty <= 0) return
        const unit = (item.isSplitSale ? item.minPackUnit : item.unit) || item.originalUnit || 'g'
        unitTotals.set(unit, (unitTotals.get(unit) || 0) + qty)
      })
      const totalSummary = [...unitTotals.entries()]
        .map(([unit, total]) => `${Number(total.toFixed(1))}${unit}`)
        .join(' + ')
      herbalPrescription = {
        form,
        processing,
        doses: Math.max(1, Number(herbalRegimen.value.doses || 1)),
        usage: herbalRegimen.value.usage || '煎服',
        dailyDoses: herbalRegimen.value.dailyDoses ? `1日${herbalRegimen.value.dailyDoses}剂` : '',
        frequency: herbalRegimen.value.frequency || '',
        volume:
          herbalRegimen.value.usage !== '外用' && herbalRegimen.value.volume
            ? `每次${herbalRegimen.value.volume}ml`
            : '',
        totalWeight: totalSummary,
        herbs: herbalLines.map((item) => ({
          name: item.name,
          spec: item.spec || '',
          quantity: `${item.quantity ?? ''}${item.isSplitSale ? item.minPackUnit || '' : item.unit || 'g'}`,
          remark: item.remark || ''
        }))
      }
    } else if (aiFallbackHerbs.length) {
      herbalPrescription = {
        form: '饮片',
        processing: '',
        doses: Number(tcmPrescriptionData.value?.course || 1),
        usage: tcmPrescriptionData.value?.decoction || '煎服',
        dailyDoses: '',
        frequency: '',
        volume: '',
        totalWeight: '',
        herbs: aiFallbackHerbs.map((herb: any) => ({
          name: herb.name,
          spec: '',
          quantity: String(herb.dosage ?? ''),
          remark: ''
        }))
      }
    }
    return buildMedicalPrintDocument({
      clinicName: printClinicProfile.value?.name || workspaceStore.current?.name || '门诊',
      clinicContact: [printClinicProfile.value?.address, printClinicProfile.value?.phone]
        .filter(Boolean)
        .join('  ·  '),
      patientName: profile.name || '未填写',
      gender: formatGender(profile.gender),
      age: age ? `${age.years}岁${age.months ? `${age.months}个月` : ''}` : '未填写',
      department: isQuickMode.value ? department?.name || '' : props.patient?.department || '',
      doctor: isQuickMode.value
        ? doctor?.real_name || doctor?.name || ''
        : props.patient?.doctor || '',
      visitDate: String(
        props.patient?.registerTime || props.patient?.register_time || getTodayOnsetDate()
      ).slice(0, 10),
      visitType: visitKind.value,
      visitNo: String(getRegisterId(props.patient) || ''),
      archiveNo: profile.archive_no || profile.archiveNo || '',
      draft: isQuickMode.value || !currentVisitId.value,
      vitalSigns,
      sections: fields
        .filter(
          ([label, value]) =>
            value ||
            ['主诉', '现病史', '既往史', '过敏史', '体格检查', '诊断', '医嘱'].includes(label)
        )
        .map(([label, value]) => ({
          label,
          value: value || '',
          highlight: label === '诊断'
        })),
      westernDrugs,
      externalDrugs,
      infusionGroups,
      herbalPrescription,
      services: prescriptionServices.value.map((item) => ({
        name: item.name,
        frequency: item.frequency || '',
        course: item.days ? `${item.days}天` : '',
        quantity: `${item.quantity}次`,
        remark: item.remark || ''
      }))
    })
  })

  const handlePrint = () => {
    if (!(isQuickMode.value ? quickForm.value.name.trim() : props.patient?.name)) {
      ElMessage.warning('请先填写或选择患者')
      return
    }
    printPreviewVisible.value = true
  }

  // 打印执行单 (供护士使用)
  const handlePrintExecution = () => {
    if (!props.patient) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.selectPatientFirst'))
      return
    }

    const patientName = props.patient.name || '--'
    const gender = formatGender(props.patient.gender) || '--'
    const age = props.patient.age || '--'
    const dept = props.patient.department || '--'
    const registerId = props.patient.registerId || props.patient.register_id || '--'
    const printTime = new Date().toLocaleString()
    const visitDateStr = props.patient.registerTime
      ? new Date(props.patient.registerTime).toLocaleDateString()
      : new Date().toLocaleDateString()

    const injectionDrugs = prescriptionList.value.filter(isInjectionDrug)
    let executionRows = ''
    injectionDrugs.forEach((drug, idx) => {
      executionRows += `
        <tr>
          <td>${idx + 1}</td>
          <td style="text-align: left;">${drug.name} <br/> <small style="color: #666;">${drug.spec || '-'}</small></td>
          <td>${drug.quantity} ${drug.isSplitSale ? drug.minPackUnit : drug.unit}</td>
          <td>${drug.usage || ''} 每次${drug.dosage || ''}<br/>${drug.frequency || ''}</td>
          <td></td>
          <td></td>
          <td></td>
        </tr>
      `
    })

    const printHtml = `
      <html>
        <head>
          <title>注射/输液执行单</title>
          <style>
            body { margin: 0; padding: 0; font-family: "Microsoft YaHei", "SimSun", sans-serif; color: #000; font-size: 14px; line-height: 1.5; }
            .print-wrapper { max-width: 800px; margin: 0 auto; padding: 20px 30px; box-sizing: border-box; }
            .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; position: relative; }
            .header h1 { font-size: 26px; margin: 0 0 8px 0; font-weight: bold; letter-spacing: 2px; }
            .header h2 { font-size: 16px; margin: 0; font-weight: normal; letter-spacing: 1px; color: #333; }

            .info-bar { display: flex; flex-wrap: wrap; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #333; }
            .info-item { margin-right: 20px; line-height: 24px; font-size: 14px; display: flex;}
            .info-item .val { font-weight: bold; padding: 0 5px; min-width: 40px; border-bottom: 1px solid #999; text-align: center; }

            .exec-table { width: 100%; border-collapse: collapse; margin-top: 15px; text-align: center; }
            .exec-table th, .exec-table td { border: 1px solid #000; padding: 8px 5px; font-size: 14px; }
            .exec-table th { background: #f5f5f5; font-weight: bold; }

            .footer { margin-top: 40px; display: flex; justify-content: space-between; font-size: 14px; }
            .warning { text-align: center; font-size: 13px; color: #333; margin-top: 25px; font-weight: bold; }

            @media print {
              @page { margin: 15mm; }
              body { -webkit-print-color-adjust: exact; }
              .exec-table th { background: #f5f5f5 !important; }
            }
          </style>
        </head>
        <body>
          <div class="print-wrapper">
            <div class="header">
              <h1>医疗机构注射/输液执行单</h1>
              <h2>INJECTION & INFUSION EXECUTION RECORD</h2>
            </div>

            <div class="info-bar">
              <div class="info-item">姓名：<span class="val">${patientName}</span></div>
              <div class="info-item">性别：<span class="val">${gender}</span></div>
              <div class="info-item">年龄：<span class="val">${age}</span></div>
              <div class="info-item">科别：<span class="val">${dept}</span></div>
              <div class="info-item">日期：<span class="val">${visitDateStr}</span></div>
              <div class="info-item" style="margin-right: 0; flex: 1; justify-content: flex-end;">门诊号：<span class="val">${registerId}</span></div>
            </div>

            <table class="exec-table">
              <thead>
                <tr>
                  <th width="40">序号</th>
                  <th>药品名称及规格</th>
                  <th width="80">数量/单位</th>
                  <th width="140">用法/频次</th>
                  <th width="80">皮试/备注</th>
                  <th width="80">执行签名</th>
                  <th width="100">执行时间</th>
                </tr>
              </thead>
              <tbody>
                ${executionRows}
              </tbody>
            </table>

            <div class="warning">（注：执行护士操作前须严格按医嘱查验药物名称及计量）</div>

            <div class="footer">
              <div class="sign-box">开单时间：<span>${visitDateStr}</span></div>
              <div class="sign-box">打印时间：<span>${printTime}</span></div>
            </div>
          </div>
          <script>
            window.onload = function() {
              window.print();
              setTimeout(function() { window.close(); }, 500);
            };
          <${'/'}script>
        </body>
      </html>
    `

    const printWindow = window.open('', '_blank')
    if (printWindow) {
      printWindow.document.write(printHtml)
      printWindow.document.close()
    }
  }

  // 保存病历（保存到数据库并本地暂存）
  const handleSaveRecord = async () => {
    if (!validateQuickPatient()) return
    if (!props.patient) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.selectPatientFirst'))
      return
    }

    savingRecord.value = true
    try {
      const patientId = props.patient.patientId || props.patient.patient_id || props.patient.id
      const registerId = props.patient.registerId || props.patient.register_id
      const deptId = props.patient.deptId || props.patient.dept_id
      const doctorId = props.patient.doctorId || props.patient.doctor_id

      if (!patientId || !registerId) {
        ElMessage.warning('无法获取患者或挂号记录信息')
        return
      }

      // 构建就诊记录数据
      const visitData: any = {
        patient_id: patientId,
        register_id: registerId,
        dept_id: deptId,
        doctor_id: doctorId,
        visit_time: props.patient.visitDate || new Date().toISOString(),
        complaint: medicalRecord.value.chiefComplaint || '',
        present_illness: medicalRecord.value.presentIllness || '',
        past_history: medicalRecord.value.pastHistory || '',
        allergy_history: medicalRecord.value.allergyHistory || '',
        family_history: medicalRecord.value.familyHistory || '',
        personal_history: medicalRecord.value.personalHistory || '',
        look_diagnosis: medicalRecord.value.lookDiagnosis || '',
        listen_diagnosis: medicalRecord.value.listenDiagnosis || '',
        ask_diagnosis: medicalRecord.value.askDiagnosis || '',
        pulse_diagnosis: medicalRecord.value.pulseDiagnosis || '',
        syndrome: medicalRecord.value.syndrome || '',
        treatment: medicalRecord.value.treatment || '',
        differential_diagnosis: medicalRecord.value.differentialDiagnosis || '',
        diagnosis: medicalRecord.value.diagnosis || '',
        // 体格检查
        pe_temperature: physicalExam.value.temperature,
        pe_systolic_bp: physicalExam.value.systolicPressure,
        pe_diastolic_bp: physicalExam.value.diastolicPressure,
        pe_heart_rate: physicalExam.value.heartRate,
        pe_respiratory_rate: physicalExam.value.respiratoryRate,
        pe_height: physicalExam.value.height,
        pe_weight: physicalExam.value.weight,
        // 医嘱建议
        advice_medication: '',
        advice_lifestyle: '',
        advice_follow_up_date: null,
        advice_precautions: getAdviceText() || '',
        // 模板类型
        template_type: currentTemplate.value,
        revisit: savedRevisit(),
        record_format: getRecordFormat(),
        prescription_editor: getPrescriptionEditorState()
      }

      let res: any
      if (currentVisitId.value) {
        // 更新已有就诊记录
        res = await fetchUpdateVisitRecord(currentVisitId.value, visitData)
      } else {
        // 创建新就诊记录
        res = await fetchAddVisitRecord(visitData)
        if (res?.id) {
          currentVisitId.value = res.id
        }
      }

      if (res?.patient) patientInfoData.value = res.patient

      // 同时保存到本地存储作为备份
      const storageKey = `medical_record_draft_${registerId}`
      const draftData = {
        medicalRecord: { ...medicalRecord.value },
        template_type: currentTemplate.value,
        revisit: savedRevisit(),
        record_format: getRecordFormat(),
        prescriptionList: [...prescriptionList.value],
        prescriptionServices: [...prescriptionServices.value],
        herbalRegimen: { ...herbalRegimen.value },
        adviceRecord: { ...adviceRecord.value },
        tcmPrescriptionData: tcmPrescriptionData.value ? { ...tcmPrescriptionData.value } : null,
        savedAt: new Date().toISOString()
      }
      localStorage.setItem(storageKey, JSON.stringify(draftData))

      ElMessage.success('病历保存成功')
    } catch (error: any) {
      console.error('保存病历失败:', error)
      ElMessage.error(error?.message || '保存失败')
    } finally {
      savingRecord.value = false
    }
  }

  // 暂存就诊（保存病历但不完成就诊）
  const handleSaveVisit = async () => {
    await handleSaveRecord()
  }

  // 恢复本地暂存的病历
  const restoreDraftRecord = () => {
    if (!props.patient) return false
    // 使用挂号记录ID作为key
    const registerId = props.patient.registerId || props.patient.register_id
    if (!registerId) return false
    const storageKey = `medical_record_draft_${registerId}`
    const draft = localStorage.getItem(storageKey)

    if (draft) {
      try {
        const draftData = JSON.parse(draft)
        if (draftData.medicalRecord) {
          Object.assign(medicalRecord.value, draftData.medicalRecord)
        }
        if ("revisit" in draftData && !currentVisitId.value) {
          registeredKind.value = draftData.revisit ? '复诊' : '初诊'
          revisit.value = { ...emptyRevisit(), ...draftData.revisit }
        }
        if (draftData.record_format) restoreRecordFormat(draftData)
        if (!medicalRecord.value.onsetDate) medicalRecord.value.onsetDate = getTodayOnsetDate()
        if (draftData.prescriptionList) {
          prescriptionList.value = draftData.prescriptionList
        }
        prescriptionServices.value = draftData.prescriptionServices || []
        herbalRegimen.value = { ...defaultHerbalRegimen(), ...draftData.herbalRegimen }
        if (draftData.adviceRecord) {
          setAdviceRecord(draftData.adviceRecord)
        }
        if (draftData.tcmPrescriptionData) {
          tcmPrescriptionData.value = draftData.tcmPrescriptionData
        }
        return true
      } catch (e) {
        console.error('恢复暂存病历失败:', e)
      }
    }
    return false
  }

  // 提交表单（完成就诊）
  const handleSubmit = async () => {
    const submittedRevisit = savedRevisit()
    if (submittedRevisit) {
      if (submittedRevisit.source === 'clinic' && !submittedRevisit.previous_visit_id) return ElMessage.warning('请选择关联病历，或选择外院并填写摘要')
      if (submittedRevisit.source === 'external' && !submittedRevisit.external_summary?.trim()) return ElMessage.warning('请填写外院就诊摘要')
      if (!submittedRevisit.changes?.trim()) return ElMessage.warning('请记录本次病情变化')
    }
    const submittedDraftKey = isQuickMode.value ? quickDraftStorageKey.value : null
    if (importingAiHerbs.value || importingPrescriptionFields.value) {
      ElMessage.warning('正在核对中药库存，请稍候')
      return
    }
    if (
      prescriptionList.value.some((item) => prescriptionKind(item) === 'herbal') &&
      (herbalRegimen.value.dailyDoses == null || herbalRegimen.value.volume == null)
    ) {
      ElMessage.warning('请补全中药每日剂数和每次服量后，再完成就诊')
      return
    }
    const invalidAiStock = prescriptionList.value.filter((item) => item.stockIssue)
    if (invalidAiStock.length) {
      ElMessage.warning(`请先处理库存异常：${invalidAiStock.map((item) => item.name).join('、')}`)
      return
    }
    const unavailableHerbs = prescriptionList.value.filter(
      (item) => prescriptionKind(item) === 'herbal' && herbalStockIssue(item)
    )
    if (unavailableHerbs.length) {
      ElMessage.warning(
        `请先处理中药库存异常：${unavailableHerbs.map((item) => item.name).join('、')}`
      )
      return
    }
    if (!validateQuickPatient()) return
    // 验证必填字段（包括诊断结果）
    const requiredFields = enabledFields.value.filter((f) => f.required)
    const missingFields = requiredFields.filter((f) => !medicalRecord.value[f.key])

    if (
      isDiagnosisEnabled.value &&
      diagnosisField.value?.required &&
      !medicalRecord.value.diagnosis
    ) {
      missingFields.push(diagnosisField.value)
    }

    if (missingFields.length > 0) {
      ElMessage.warning(`请填写必填字段：${missingFields.map((f) => f.label).join('、')}`)
      return
    }

    submittingVisit.value = true
    try {
      const activePatient = await ensureVisitPatient()
      if (!activePatient) return

      // 隐藏格式项目只改变显示，保留已填写的病历内容。
      const submitData = { ...medicalRecord.value }

      // 获取或创建就诊记录
      let visitId =
        currentVisitId.value || activePatient.visitRecordId || activePatient.visit_record_id

      if (!visitId) {
        const patientId = getPatientId(activePatient)
        const registerId = getRegisterId(activePatient)
        const deptId = getDeptId(activePatient)
        const doctorId = getDoctorId(activePatient)

        if (!patientId) {
          ElMessage.warning('无法获取患者信息')
          return
        }

        if (!deptId || !doctorId) {
          ElMessage.warning(t('menus.outpatient.medicalRecord.missingDeptDoctor'))
          return
        }

        const visitData: Record<string, any> = {
          patient_id: patientId,
          register_id: registerId || null,
          dept_id: deptId,
          doctor_id: doctorId,
          complaint: submitData.chiefComplaint || medicalRecord.value.chiefComplaint || '待完善',
          present_illness: submitData.presentIllness || '',
          past_history: submitData.pastHistory || null,
          allergy_history: submitData.allergyHistory || null,
          family_history: submitData.familyHistory || null,
          personal_history: submitData.personalHistory || null,
          look_diagnosis: submitData.lookDiagnosis || null,
          listen_diagnosis: submitData.listenDiagnosis || null,
          ask_diagnosis: submitData.askDiagnosis || null,
          pulse_diagnosis: submitData.pulseDiagnosis || null,
          syndrome: submitData.syndrome || null,
          treatment: submitData.treatment || null,
          pe_temperature: physicalExam.value.temperature,
          pe_systolic_bp: physicalExam.value.systolicPressure,
          pe_diastolic_bp: physicalExam.value.diastolicPressure,
          pe_heart_rate: physicalExam.value.heartRate,
          pe_respiratory_rate: physicalExam.value.respiratoryRate,
          pe_height: physicalExam.value.height,
          pe_weight: physicalExam.value.weight,
          diagnosis: submitData.diagnosis || null,
          differential_diagnosis: submitData.differentialDiagnosis || null,
          advice_medication: null,
          advice_lifestyle: null,
          advice_follow_up_date: null,
          advice_precautions: getAdviceText() || null,
          template_type: currentTemplate.value,
          revisit: submittedRevisit,
          record_format: getRecordFormat(),
          prescription_editor: getPrescriptionEditorState()
        }

        const visitResponse = (await fetchAddVisitRecord(visitData)) as any
        visitId = visitResponse?.id || visitResponse?.data?.id
        currentVisitId.value = visitId

        if (!visitId) {
          throw new Error('创建就诊记录失败')
        }
      }

      // 构建治疗方案
      const planParts = []
      if (submitData.treatment) planParts.push(`治法：${submitData.treatment}`)
      if (submitData.differentialDiagnosis)
        planParts.push(`鉴别诊断：${submitData.differentialDiagnosis}`)

      // 处方药品
      if (prescriptionList.value.length > 0) {
        const drugLines = prescriptionList.value.map(
          (d) => `${d.name} ${d.spec || ''} ×${d.quantity || 1}${d.unit || ''}`
        )
        planParts.push(`处方：${drugLines.join('；')}`)
      }

      if (prescriptionServices.value.length) {
        planParts.push(
          `诊疗项目：${prescriptionServices.value.map((item) => `${item.name} ×${item.quantity}次`).join('；')}`
        )
      }
      if (prescriptionList.value.some((item) => prescriptionKind(item) === 'herbal')) {
        const regimen = herbalRegimen.value
        const processMethod =
          regimen.form === '饮片'
            ? `${regimen.processingMethod || (regimen.processing ? '代煎' : '自煎')}，`
            : ''
        const volumeText =
          regimen.usage === '外用' || !regimen.volume ? '' : `，每次${regimen.volume}ml`
        planParts.push(
          `中药用法：${regimen.form}，${processMethod}共${regimen.doses}剂，${regimen.usage}，1日${regimen.dailyDoses || 1}剂，${regimen.frequency}${volumeText}`
        )
      }

      // 中药处方结构化信息
      if (tcmPrescriptionData.value) {
        const tcm = tcmPrescriptionData.value
        if (tcm.formulaName) planParts.push(`方名：${tcm.formulaName}`)
        if (tcm.decoction) planParts.push(`煎服法：${tcm.decoction}`)
        if (tcm.course) planParts.push(`疗程：${tcm.course}`)
      }

      // 医嘱建议
      const adviceText = getAdviceText()
      const adviceParts = adviceText ? [adviceText] : []
      if (adviceParts.length > 0) {
        planParts.push(adviceParts.join('；'))
      }

      // 创建诊断单
      const requestData = {
        visit_id: visitId,
        patient_id: getPatientId(activePatient),
        diagnosis_type: currentTemplate.value === 'chinese' ? 2 : 1, // 1: 西医, 2: 中医
        chief_complaint: submitData.chiefComplaint || '待完善',
        diagnosis_name: submitData.diagnosis || '待完善',
        diagnosis_desc: submitData.diagnosis || '',
        treatment_plan: planParts.join('\n') || '待制定治疗方案',
        medical_advice: adviceParts.join('；') || '',
        tcm_syndrome: submitData.syndrome || '',
        tcm_tongue: submitData.lookDiagnosis || '', // 望诊作为舌象
        tcm_pulse: submitData.pulseDiagnosis || '',
        tcm_treatment_method: submitData.treatment || '',
        follow_up_date: ''
      }

      await fetchAddDiagnosis(requestData)

      // 更新就诊记录中的所有病历字段
      try {
        const supplementData: Record<string, any> = {
          complaint: submitData.chiefComplaint || null,
          present_illness: submitData.presentIllness || null,
          past_history: submitData.pastHistory || null,
          allergy_history: submitData.allergyHistory || null,
          family_history: submitData.familyHistory || null,
          personal_history: submitData.personalHistory || null,
          look_diagnosis: submitData.lookDiagnosis || null,
          listen_diagnosis: submitData.listenDiagnosis || null,
          ask_diagnosis: submitData.askDiagnosis || null,
          pulse_diagnosis: submitData.pulseDiagnosis || null,
          syndrome: submitData.syndrome || null,
          treatment: submitData.treatment || null,
          pe_temperature: physicalExam.value.temperature,
          pe_systolic_bp: physicalExam.value.systolicPressure,
          pe_diastolic_bp: physicalExam.value.diastolicPressure,
          pe_heart_rate: physicalExam.value.heartRate,
          pe_respiratory_rate: physicalExam.value.respiratoryRate,
          pe_height: physicalExam.value.height,
          pe_weight: physicalExam.value.weight,
          diagnosis: submitData.diagnosis || null,
          differential_diagnosis: submitData.differentialDiagnosis || null,
          advice_medication: null,
          advice_lifestyle: null,
          advice_follow_up_date: null,
          advice_precautions: getAdviceText() || null,
          template_type: currentTemplate.value,
          revisit: submittedRevisit,
          record_format: getRecordFormat(),
          prescription_editor: getPrescriptionEditorState()
        }
        await fetchUpdateVisitRecord(visitId, supplementData)
      } catch (error) {
        console.error('保存本次病历失败', error)
        throw error
      }

      // 提交处方到后端
      if (prescriptionList.value.length > 0) {
        const drugItems = numberInfusionGroups(
          prescriptionList.value.filter((item) => item.drugId)
        ).map((item) => ({
          drug_id: item.drugId,
          spec: item.spec || '',
          dosage: parseFloat(item.dosage || '0') || 0,
          dosage_unit: item.dosageUnit || undefined,
          usage: item.usage || undefined,
          group_no: item.groupNo || 0,
          drop_rate: item.dropRate || undefined,
          skin_test: item.skinTest || undefined,
          remark: item.remark || undefined,
          unit: item.isSplitSale ? item.minPackUnit : item.unit || '盒',
          frequency:
            prescriptionKind(item) === 'herbal'
              ? herbalRegimen.value.frequency
              : item.frequency || '每日一次',
          course: prescriptionKind(item) === 'herbal' ? herbalRegimen.value.doses : item.days || 3,
          quantity: item.quantity || 1,
          is_split_sale: item.isSplitSale || false
        }))

        if (drugItems.length > 0) {
          try {
            await fetchAddPrescription({
              visit_id: visitId,
              drug_items: drugItems,
              ...(doctorPriceEdit.value && prescriptionAmountOverride.value !== undefined
                ? { amount: prescriptionAmountOverride.value }
                : {})
            })
          } catch (error: any) {
            console.error('提交处方失败:', error)
            ElMessage.error(
              t('menus.outpatient.medicalRecord.prescriptionFailed') +
                (error.message || t('menus.outpatient.medicalRecord.prescriptionFailedDefault'))
            )
            return
          }
        }
      }

      // 已成功录入的诊疗费用保留 ID，重试完成就诊时不重复录入。
      for (const item of prescriptionServices.value) {
        if (item.feeId) continue
        const fee = (await fetchAddFee({
          patient_id: getPatientId(activePatient),
          visit_id: visitId,
          service_item_id: item.id,
          type: item.type,
          amount: Number(item.price) * item.quantity
        })) as { id: number }
        item.feeId = fee.id
        const registerId = activePatient.registerId || activePatient.register_id
        if (registerId) {
          const key = `medical_record_draft_${registerId}`
          const draft = JSON.parse(localStorage.getItem(key) || '{}')
          localStorage.setItem(
            key,
            JSON.stringify({ ...draft, prescriptionServices: prescriptionServices.value })
          )
        }
      }

      await fetchUpdateVisitRecord(visitId, { prescription_editor: getPrescriptionEditorState() })

      // 调用完成就诊接口
      await fetchCompleteVisit(visitId)
      if (submittedDraftKey) clearQuickDraft(submittedDraftKey)
      const completedRegisterId = getRegisterId(activePatient)
      if (completedRegisterId) localStorage.removeItem(`medical_record_draft_${completedRegisterId}`)

      ElMessage.success(t('menus.outpatient.medicalRecord.visitCompleted'))

      // 通知父组件刷新历史记录和左侧列表
      emit('record-saved')
      emit('visit-completed')
    } catch (error: any) {
      console.error('完成就诊失败:', error)
      ElMessage.error(error.message || '完成就诊失败，请重试')
    } finally {
      submittingVisit.value = false
    }
  }

  // 获取当前病历数据（供 AI 辅助诊疗使用）
  const getMedicalRecordData = () => {
    const profile =
      isQuickMode.value && !selectedExistingPatient.value
        ? {
            name: quickForm.value.name,
            birth_date: quickForm.value.birthDate,
            gender: quickForm.value.gender
          }
        : patientProfile.value
    // 合并四诊信息
    const tcmParts = []
    if (medicalRecord.value.lookDiagnosis)
      tcmParts.push(`望诊：${medicalRecord.value.lookDiagnosis}`)
    if (medicalRecord.value.listenDiagnosis)
      tcmParts.push(`闻诊：${medicalRecord.value.listenDiagnosis}`)
    if (medicalRecord.value.askDiagnosis) tcmParts.push(`问诊：${medicalRecord.value.askDiagnosis}`)
    if (medicalRecord.value.pulseDiagnosis)
      tcmParts.push(`切诊：${medicalRecord.value.pulseDiagnosis}`)

    // 格式化体格检查数据
    const peText = formatPhysicalExamText()

    return {
      patient_name: profile.name?.trim() || undefined,
      patient_age: getPatientAgeParts(profile)?.years,
      patient_gender: [1, 2].includes(Number(profile.gender)) ? Number(profile.gender) : undefined,
      chief_complaint: medicalRecord.value.chiefComplaint || '',
      present_illness: medicalRecord.value.presentIllness || '',
      past_history: medicalRecord.value.pastHistory || '',
      allergy_history: medicalRecord.value.allergyHistory || '',
      physical_exam: peText || medicalRecord.value.physicalExamination || '',
      tcm_diagnosis: tcmParts.join('\n') || '',
      onset_date: medicalRecord.value.onsetDate || '',
      personal_history: medicalRecord.value.personalHistory || '',
      family_history: medicalRecord.value.familyHistory || '',
      menstrual_history: medicalRecord.value.menstrualHistory || '',
      epidemiological_history: medicalRecord.value.epidemiologicalHistory || '',
      auxiliary_exam: medicalRecord.value.auxiliaryExamination || '',
      diagnosis: medicalRecord.value.diagnosis || '',
      differential_diagnosis: medicalRecord.value.differentialDiagnosis || '',
      syndrome: medicalRecord.value.syndrome || '',
      treatment: medicalRecord.value.treatment || '',
      formula: medicalRecord.value.formula || '',
      disposition: medicalRecord.value.disposition || '',
      advice: adviceRecord.value.advice || '',
      // 体格检查详细数据
      temperature: physicalExam.value.temperature,
      blood_pressure:
        physicalExam.value.systolicPressure && physicalExam.value.diastolicPressure
          ? `${physicalExam.value.systolicPressure}/${physicalExam.value.diastolicPressure}`
          : '',
      heart_rate: physicalExam.value.heartRate,
      respiratory_rate: physicalExam.value.respiratoryRate,
      height: physicalExam.value.height,
      weight: physicalExam.value.weight
    }
  }

  // 填充诊断结果（从 AI 建议）
  const fillDiagnosis = (diagnosis: string) => {
    medicalRecord.value.diagnosis = diagnosis
  }

  // 填充辨证（从中医 AI 建议）
  const fillSyndrome = (syndrome: string) => {
    medicalRecord.value.syndrome = syndrome
  }

  // 填充治法（从中医 AI 建议）
  const fillTreatment = (treatment: string) => {
    medicalRecord.value.treatment = treatment
  }

  // 添加处方药品（从 AI 建议）
  const addPrescriptionItems = async (items: any[]) => {
    let addedCount = 0
    for (const item of items) {
      // 兼容两种数据格式: { name, usage } 或 { drug_name, spec, usage }
      const drugName = item.name || item.drug_name || ''
      if (!drugName) continue

      const exists = prescriptionList.value.some((p) => p.name === drugName)
      if (exists) continue

      let matchedDrug = null

      // 如果没找到，尝试从服务器搜索
      if (!matchedDrug) {
        try {
          const res = (await fetchGetDrugList({ name: drugName, size: 10 })) as any
          const list = res?.list || []
          // 优先精确匹配，否则取第一个
          matchedDrug = list.find((d: any) => d.name === drugName) || list[0]
        } catch (e) {
          console.error('搜索药品失败:', drugName, e)
        }
      }

      if (matchedDrug) {
        const isTcmHerb = ['中草药', '中药饮片', '中药颗粒'].includes(
          matchedDrug.category?.name || ''
        )
        const defaultUnit = matchedDrug.unit || (isTcmHerb ? 'g' : '盒')

        prescriptionList.value.push({
          drugId: matchedDrug.id,
          name: matchedDrug.name,
          spec: matchedDrug.spec || matchedDrug.specification || item.spec || '',
          quantity: isTcmHerb ? 10 : 1,
          unit: defaultUnit,
          originalUnit: defaultUnit,
          usage: item.usage || matchedDrug.usage || '',
          dosage: matchedDrug.dosage || '',
          dosageUnit: matchedDrug.dosage_unit || defaultUnit,
          frequency: item.frequency || matchedDrug.frequency || '',
          days: item.days || 3,
          price: parseFloat(matchedDrug.sell_price) || 0,
          categoryName: matchedDrug.category?.name || item.categoryName || '',
          allowSplitSale: matchedDrug.allow_split_sale === 1,
          splitPrice: parseFloat(matchedDrug.split_price) || 0,
          minPackQty: matchedDrug.min_pack_qty || 1,
          minPackUnit: matchedDrug.min_pack_unit || (isTcmHerb ? defaultUnit : '片'),
          isSplitSale: false,
          stock: matchedDrug.stock || 0
        })
      } else {
        // 没找到匹配药品，使用原始信息（价格为0）
        prescriptionList.value.push({
          name: drugName,
          spec: item.spec || '',
          quantity: 1,
          unit: item.unit || '盒',
          usage: item.usage || '',
          frequency: item.frequency || '',
          days: item.days || 3,
          price: 0,
          categoryName: item.categoryName || item.category_name || '',
          stock: 0
        })
      }
      addedCount++
    }

    if (addedCount > 0) {
      ElMessage.success(t('menus.outpatient.medicalRecord.drugAddedCount', { count: addedCount }))
    }
  }

  // 中药处方结构化数据
  const tcmPrescriptionData = ref<{
    formulaName: string
    herbs: { name: string; dosage: string; effect: string; role: string }[]
    decoction: string
    course: string
  } | null>(null)

  // 君臣佐使颜色映射
  const herbRoleColorMap: Record<string, '' | 'success' | 'warning' | 'danger' | 'info'> = {
    君: 'danger',
    臣: 'warning',
    佐: '',
    使: 'info'
  }

  const importingPrescriptionFields = ref(false)
  const fillStructuredPrescription = async (data: AiPrescriptionDraft) => {
    if (
      importingPrescriptionFields.value ||
      importingAiHerbs.value ||
      isReadOnly.value ||
      submittingVisit.value
    )
      return
    const scope = medicalRecord.value
    const name = quickForm.value.name
    const before = JSON.stringify([prescriptionList.value, prescriptionServices.value])
    importingPrescriptionFields.value = true
    try {
      const resolved = await resolveAiPrescriptionFields(data)
      if (
        scope !== medicalRecord.value ||
        name !== quickForm.value.name ||
        isReadOnly.value ||
        submittingVisit.value ||
        before !== JSON.stringify([prescriptionList.value, prescriptionServices.value])
      ) {
        ElMessage.warning('患者或处方已变化，本次填入已取消')
        return
      }
      if (
        resolved.items.some((row) =>
          prescriptionList.value.some((item) => item.drugId === row.drug_id)
        ) ||
        resolved.services.some((row) =>
          prescriptionServices.value.some((item) => item.id === row.id)
        )
      ) {
        ElMessage.warning('处方中已有同一药品或项目，请先核对，避免重复填入')
        return
      }
      const herbs = resolved.items.filter((row) => row.prescription_kind === 'herbal')
      if (
        herbs.length &&
        prescriptionList.value.some((item) => prescriptionKind(item) === 'herbal')
      ) {
        ElMessage.warning('已有中药处方，请先核对或清空，避免混方')
        return
      }
      const lines: PrescriptionLine[] = resolved.items.map((row) => ({
        drugId: row.drug_id,
        name: row.drug_name,
        spec: row.spec,
        quantity: Number(row.quantity),
        usage: row.usage!,
        dosage: String(row.dosage),
        dosageUnit: row.dosage_unit!,
        unit: row.unit!,
        originalUnit: row.unit!,
        frequency: row.frequency!,
        days: Number(row.course),
        groupNo: row.group_no ?? 0,
        dropRate: row.drop_rate ?? '',
        skinTest: row.skin_test ?? '',
        remark: row.remark ?? '',
        prescriptionKind: row.prescription_kind,
        price: row.price,
        stock: row.stock,
        stockIssue: row.stock_issue || undefined,
        categoryName: row.category_name,
        isSplitSale: false
      }))
      if (herbs.length && resolved.herbal_regimen)
        herbalRegimen.value = {
          ...resolved.herbal_regimen,
          dailyDoses: resolved.herbal_regimen.dailyDoses,
          volume: resolved.herbal_regimen.volume
        }
      prescriptionList.value.push(...lines)
      prescriptionServices.value.push(...resolved.services)
      if (lines.some((item) => item.stockIssue))
        ElMessage.warning('已填入处方字段，库存异常项已标红，请核对')
      else ElMessage.success('已按数据库字段填入药品和项目，请核对后保存')
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '处方字段核对失败，请补全后重试')
    } finally {
      importingPrescriptionFields.value = false
    }
  }
  const importingAiHerbs = ref(false)
  // Resolve every herb against the current clinic inventory; never substitute a fuzzy match.
  const addTcmPrescriptionItems = async (data: AiHerbalPrescription) => {
    if (importingAiHerbs.value || isReadOnly.value || submittingVisit.value) return
    if (
      data?.form !== '饮片' ||
      !Number.isInteger(data.doses) ||
      data.doses < 1 ||
      data.doses > 30 ||
      !data.herbs?.length ||
      data.herbs.some((h) => !h.name || !Number.isFinite(Number(h.dosage)) || Number(h.dosage) <= 0)
    ) {
      ElMessage.warning('中药明细或总剂数不完整，请核对后再填入')
      return
    }
    if (prescriptionList.value.some((item) => prescriptionKind(item) === 'herbal')) {
      ElMessage.warning('已有中药处方，请先核对或清空，避免重复混方')
      return
    }
    const scope = medicalRecord.value
    const patientName = quickForm.value.name
    const previousLines = JSON.stringify(prescriptionList.value)
    importingAiHerbs.value = true
    try {
      const lines = await Promise.all(
        data.herbs.map(async (herb) => {
          const quantity = Number((Number(herb.dosage) * data.doses).toFixed(3))
          const line: PrescriptionLine = {
            name: herb.name,
            spec: '',
            quantity,
            unit: 'g',
            originalUnit: 'g',
            dosage: String(herb.dosage),
            dosageUnit: 'g',
            days: data.doses,
            usage: '煎服',
            price: 0,
            categoryName: '中草药',
            prescriptionKind: 'herbal',
            remark: `每剂${herb.dosage}g，共${data.doses}剂；${herb.instruction}`
          }
          try {
            const response = await fetchGetDrugList({
              keyword: herb.name,
              size: 100,
              page: 1,
              status: 1,
              prescription_kind: 'herbal'
            })
            const exact = response.list.filter(
              (drug) =>
                drug.name.trim() === herb.name.trim() &&
                ['中草药', '中药饮片'].includes(drug.category?.name || '')
            )
            if ((response.total || 0) > 100) {
              line.stockIssue = '库存匹配结果过多，请手动选择'
              return line
            }
            if (exact.length !== 1) {
              line.stockIssue = exact.length ? '同名库存多条，请手动选择' : '无库存（未匹配中药）'
              return line
            }
            const drug = exact[0] as any
            const invUnit = drug.unit || 'g'
            line.drugId = drug.id
            line.spec = drug.spec || ''
            line.unit = invUnit
            line.originalUnit = invUnit
            line.dosageUnit = drug.dosage_unit || invUnit
            line.allowSplitSale = drug.allow_split_sale === 1
            line.splitPrice = Number(drug.split_price || 0)
            line.minPackQty = drug.min_pack_qty || 1
            line.minPackUnit = drug.min_pack_unit || invUnit
            line.isSplitSale = false
            line.stock = drug.stock == null ? undefined : Number(drug.stock)
            line.price = Number(drug.sell_price) || 0
            if (!['g', '克'].includes(invUnit)) {
              line.stockIssue = `库存单位为「${invUnit}」，请核对用量`
            }
          } catch {
            line.stockIssue = '库存查询失败，请重试'
          }
          return line
        })
      )
      if (
        medicalRecord.value !== scope ||
        isReadOnly.value ||
        submittingVisit.value ||
        quickForm.value.name !== patientName ||
        JSON.stringify(prescriptionList.value) !== previousLines
      ) {
        ElMessage.warning('患者或处方已变化，本次填入已取消')
        return
      }
      tcmPrescriptionData.value = {
        formulaName: data.formulaName,
        herbs: data.herbs.map((h) => ({
          name: h.name,
          dosage: `${h.dosage}g`,
          effect: h.instruction,
          role: ''
        })),
        decoction: data.decoction,
        course: String(data.doses)
      }
      herbalRegimen.value = { ...herbalRegimen.value, doses: data.doses, form: '饮片' }
      prescriptionList.value.push(...lines)
      const unavailable = lines.filter(herbalStockIssue).length
      if (unavailable)
        ElMessage.warning(`已填入${lines.length}味中药，${unavailable}味库存异常，已标红，请核对`)
      else ElMessage.success(`已按库存匹配${lines.length}味中药，请核对剂量和煎服法`)
    } finally {
      importingAiHerbs.value = false
    }
  }

  // 清除中药处方
  const clearTcmPrescription = () => {
    tcmPrescriptionData.value = null
    // 同时清除 prescriptionList 中的中草药项
    prescriptionList.value = prescriptionList.value.filter(
      (p) =>
        p.categoryName !== '中草药' && !(!p.categoryName && (p.unit === '剂' || p.unit === 'g'))
    )
  }

  // Only append reviewed AI text to supported record fields; never create prescription items.
  const fillAiField = (field: string, value: string) => {
    const labels: Record<string, string> = {
      diagnosis: '诊断',
      syndrome: '辨证',
      treatment: '治法',
      formula: '方药',
      disposition: '处置',
      advice: '医嘱'
    }
    const label = labels[field]
    const text = value.trim()
    if (!label || !text) return
    const key = field as 'diagnosis' | 'syndrome' | 'treatment' | 'formula' | 'disposition'
    const previous = field === 'advice' ? adviceRecord.value.advice : medicalRecord.value[key]
    if ((previous || '').includes(text)) {
      ElMessage.info(`该内容已在${label}中`)
      return
    }
    const next = [previous?.trim(), text].filter(Boolean).join('\n\n')
    if (field === 'advice') adviceRecord.value.advice = next
    else medicalRecord.value[key] = next
    if (field !== 'advice') fieldEnabledState.value[key] = true
    ElMessage.success(`已填入${label}，请核对后保存`)
  }

  // 填充医嘱（从 AI 建议）
  const fillAdvice = (advice: any) => {
    setAdviceRecord(advice)
  }

  // 快速接诊草稿按账号与工作空间保存，避免刷新后丢失或串入其他患者。
  let quickDraftStorageWarned = false
  function clearQuickDraft(key = quickDraftStorageKey.value) {
    if (!key) return
    try {
      localStorage.removeItem(key)
    } catch {
      ElMessage.warning('本机草稿清理失败，请检查浏览器存储空间')
    }
  }

  function persistQuickDraft() {
    const key = quickDraftStorageKey.value
    if (!key || !isQuickMode.value || !quickDraftReady.value) return
    const hasContent =
      quickForm.value.name.trim() ||
      quickForm.value.phone ||
      quickForm.value.birthDate ||
      quickForm.value.idCard ||
      selectedExistingPatient.value ||
      quickForm.value.gender !== 1 ||
      quickForm.value.fee !== 20 ||
      quickForm.value.visitType !== '初诊' ||
      quickForm.value.paymentMethod !== '自费' ||
      Object.entries(medicalRecord.value).some(
        ([field, value]) => field !== 'onsetDate' && Boolean(value)
      ) ||
      Object.values(physicalExam.value).some((value) => value !== null) ||
      prescriptionList.value.length ||
      prescriptionServices.value.length ||
      getAdviceText() ||
      tcmPrescriptionData.value
    try {
      if (hasContent) {
        localStorage.setItem(
          key,
          JSON.stringify({
            version: 1,
            form: quickForm.value,
            selectedPatient: selectedExistingPatient.value ? patientProfile.value : null,
            medicalRecord: medicalRecord.value,
            physicalExam: physicalExam.value,
            template_type: currentTemplate.value,
            revisit: savedRevisit(),
            record_format: getRecordFormat(),
            prescription_editor: getPrescriptionEditorState(),
            adviceRecord: adviceRecord.value,
            tcmPrescriptionData: tcmPrescriptionData.value,
            amountOverride: prescriptionAmountOverride.value
          })
        )
      } else localStorage.removeItem(key)
      quickDraftStorageWarned = false
    } catch {
      if (!quickDraftStorageWarned) ElMessage.warning('草稿自动保存失败，请检查浏览器存储空间')
      quickDraftStorageWarned = true
    }
    emit('draft-patient-selected', {
      name: quickForm.value.name || '匿名患者',
      gender: quickForm.value.gender,
      age: getPatientAgeParts(patientProfile.value)?.years ?? quickAgeParts.value?.years ?? '--',
      phone: quickForm.value.phone
    })
  }

  function restoreQuickDraft() {
    const key = quickDraftStorageKey.value
    if (!key) return
    try {
      const saved = JSON.parse(localStorage.getItem(key) || 'null')
      if (saved?.version !== 1 || typeof saved.form?.name !== 'string') return
      Object.assign(
        quickForm.value,
        Object.fromEntries(
          Object.keys(quickForm.value)
            .filter((key) => key in saved.form)
            .map((key) => [key, saved.form[key]])
        )
      )
      selectedExistingPatient.value =
        getPatientId(saved.selectedPatient) && saved.selectedPatient.name === quickForm.value.name
          ? saved.selectedPatient
          : null
      if (saved.medicalRecord && typeof saved.medicalRecord === 'object')
        Object.assign(medicalRecord.value, saved.medicalRecord)
      if (saved.physicalExam && typeof saved.physicalExam === 'object')
        Object.assign(physicalExam.value, saved.physicalExam)
      revisit.value = { ...emptyRevisit(), ...saved.revisit }
      if (saved.record_format) restoreRecordFormat(saved)
      restorePrescriptionEditor(saved)
      setAdviceRecord(saved.adviceRecord)
      tcmPrescriptionData.value = saved.tcmPrescriptionData || null
      prescriptionAmountOverride.value = saved.amountOverride
      emit('draft-patient-selected', {
        name: quickForm.value.name || '匿名患者',
        gender: quickForm.value.gender,
        age:
          getPatientAgeParts(selectedExistingPatient.value)?.years ??
          quickAgeParts.value?.years ??
          '--',
        phone: quickForm.value.phone
      })
    } catch {
      // 无效缓存不影响打开空白接诊表单。
    }
  }

  watch(
    [
      quickForm,
      selectedExistingPatient,
      revisit,
      patientInfoData,
      medicalRecord,
      physicalExam,
      currentTemplate,
      fieldEnabledState,
      prescriptionList,
      prescriptionServices,
      herbalRegimen,
      adviceRecord,
      tcmPrescriptionData,
      prescriptionAmountOverride
    ],
    persistQuickDraft,
    { deep: true, flush: 'sync' }
  )
  watch(
    quickDraftStorageKey,
    () => {
      quickDraftReady.value = false
      if (quickDraftStorageKey.value && isQuickMode.value) void enterQuickMode()
    },
    { flush: 'sync' }
  )

  // 暴露方法给父组件
  defineExpose({
    fillStructuredPrescription,
    fillAiField,
    getMedicalRecordData,
    fillDiagnosis,
    fillSyndrome,
    fillTreatment,
    addPrescriptionItems,
    addTcmPrescriptionItems,
    clearTcmPrescription,
    fillAdvice,
    currentVisitId,
    enterQuickMode,
    currentTemplate,
    tcmPrescriptionData,
    isReadOnly
  })
</script>

<style scoped lang="scss">
  .visit-action-bar {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
    min-height: 54px;
    box-sizing: border-box;
    margin: auto 0 8px;
    padding: 4px 6px;
    background: var(--el-bg-color);
    gap: 12px;
    container-type: inline-size;
    container-name: visit-action-footer;
  }
  .visit-action-fields,
  .visit-action-buttons {
    display: flex;
    align-items: center;
    min-width: 0;
  }
  .visit-action-fields {
    flex: 1;
    flex-wrap: nowrap;
    > * {
      min-width: 0;
      flex-shrink: 1;
    }
    .footer-doctor {
      flex: 1 1 150px;
      width: 150px;
    }
    .footer-visit {
      flex: 0 1 76px;
      width: 76px;
    }
    .footer-payment {
      flex: 0 1 80px;
      width: 80px;
    }
    :deep(.el-select__wrapper) {
      height: 40px;
      border-radius: var(--el-border-radius-base);
      box-shadow: none;
      background: transparent;
      padding: 0 12px;
    }
    :deep(.el-select__wrapper:not(.is-disabled):hover),
    :deep(.el-select__wrapper.is-focused) {
      box-shadow: inset 0 0 0 1px var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }
    :deep(.el-select__selected-item),
    :deep(.el-input__inner) {
      color: var(--el-text-color-regular);
    }
  }
  .footer-readonly {
    overflow: hidden;
    padding: 0 12px;
    font-size: 14px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .footer-fee {
    display: flex;
    flex: 0 1 112px;
    align-items: center;
    gap: 4px;
    padding: 0 12px;
    color: var(--el-text-color-placeholder);
    .el-input-number {
      min-width: 0;
      width: 96px;
      flex-shrink: 1;
    }
    :deep(.el-input__wrapper) {
      padding: 0;
      box-shadow: none;
      background: transparent;
    }
    :deep(.el-input__inner) {
      text-align: left;
      text-overflow: ellipsis;
    }
  }
  .visit-action-buttons {
    align-self: stretch;
    max-width: 55%;
    gap: 12px;
    margin-left: auto;
    > .el-button {
      min-width: 0;
    }
    > .el-button :deep(> span) {
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .el-button + .el-button {
      margin-left: 0;
    }
    .footer-more {
      flex-shrink: 0;
      padding: 8px;
      color: var(--el-text-color-secondary);
    }
    .footer-save {
      flex-shrink: 0;
      width: 100px;
      height: 40px;
      min-height: 40px;
      align-self: center;
      border-radius: var(--el-border-radius-base);
      font-weight: 600;
    }
  }
  @container visit-action-footer (max-width: 640px) {
    .visit-action-buttons {
      gap: 8px;
      .footer-save {
        width: 72px;
      }
    }
    .visit-action-fields :deep(.el-select__wrapper),
    .footer-fee,
    .footer-readonly {
      padding-right: 6px;
      padding-left: 6px;
    }
  }

  .quick-patient-required {
    flex-shrink: 0;
    margin: -8px 0;
    color: var(--el-text-color-secondary);
    font-size: 12px;
    line-height: 18px;
    &.has-errors {
      color: var(--el-color-danger);
    }
  }
  .medical-record-container {
    --medical-content-inset: 16px;
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
    overflow: hidden;
    padding: 0 var(--medical-content-inset);

    .medical-cards-wrapper {
      margin-right: calc(-1 * var(--medical-content-inset));
      :deep(.medical-cards-view) {
        box-sizing: border-box;
        padding-right: max(12px, var(--medical-content-inset));
        padding-bottom: clamp(220px, 32vh, 360px);
      }
      flex: 1;
      min-height: 0;
      display: flex;
      flex-direction: column;
      gap: 16px;
      overflow: hidden;
      .medical-record-card,
      .prescription-card,
      .advice-card {
        --editable-table-inner-radius: max(0px, calc(var(--custom-radius) - 5px));
        flex-shrink: 0;
        overflow: hidden;

        .card-header {
          box-sizing: border-box;
          min-height: 44px;
          padding: 6px 12px;
          background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
          border-top-left-radius: inherit;
          border-top-right-radius: inherit;
          border-bottom: 1px solid var(--el-border-color-lighter);
          display: flex;
          justify-content: space-between;
          align-items: center;

          .card-title {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            font-size: 14px;
            font-weight: 600;
            color: var(--el-text-color-primary);

            .card-title-icon {
              font-size: 15px;
              color: var(--el-color-primary);
            }
          }

          .header-actions {
            display: flex;
            gap: 8px;
          }
        }

        .card-content {
          padding: 0;
        }
      }

      .medical-record-card {
        .editable-table {
          .table-row {
            display: flex;
            border-bottom: 1px solid var(--el-border-color-lighter);
            min-height: 48px;

            &:last-child {
              border-bottom: none;

              .row-label {
                border-bottom-left-radius: var(--editable-table-inner-radius);
              }

              .row-content {
                border-bottom-right-radius: var(--editable-table-inner-radius);
              }
            }
            &.allergy-highlight {
              background-color: var(--el-color-warning-light-9);

              .row-label {
                background-color: var(--el-color-warning-light-8);
                color: var(--el-color-warning-dark-2);

                .allergy-icon {
                  color: var(--el-color-warning);
                  margin-right: 4px;
                }
              }
            }

            .row-label {
              width: 120px;
              padding: 12px 20px;
              background-color: transparent;
              border-right: 1px solid var(--el-border-color-lighter);
              display: flex;
              align-items: center;
              font-size: 14px;
              font-weight: 500;

              .allergy-icon {
                flex-shrink: 0;
                margin-right: 4px;
              }

              .required-mark {
                color: var(--el-color-danger);
                margin-left: 2px;
              }
            }

            .row-content {
              flex: 1;
              padding: 8px 20px;
              display: flex;
              align-items: center;
              justify-content: flex-start;
              border-radius: 0;
              transition:
                background-color 0.18s ease,
                box-shadow 0.18s ease;

              &:hover {
                background-color: var(--el-color-primary-light-9);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              &:focus-within {
                background-color: var(--el-bg-color);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              .borderless-input {
                width: 100%;

                :deep(.el-input__wrapper) {
                  box-shadow: none;
                  padding: 0;
                  background-color: transparent;
                }

                :deep(.el-textarea__inner) {
                  box-shadow: none;
                  padding: 0;
                  background-color: transparent;
                  border: none;
                  resize: none;
                }
              }

              &.chief-complaint-content {
                min-width: 0;
                gap: 12px;

                .chief-complaint-input {
                  flex: 1;
                  min-width: 0;
                }

                .chief-complaint-onset {
                  display: flex;
                  flex: 0 0 auto;
                  align-items: center;
                  color: var(--el-text-color-regular);
                  font-size: 13px;
                  white-space: nowrap;
                }

                :deep(.onset-date-picker) {
                  width: 100px;
                }

                :deep(.onset-date-picker .el-input__wrapper) {
                  padding: 0;
                  background-color: transparent;
                  box-shadow: none;
                }

                :deep(.onset-date-picker .el-input__prefix) {
                  order: 2;
                  margin-left: 3px;
                }

                :deep(.onset-date-picker .el-input__prefix-inner > :last-child) {
                  margin-right: 0;
                }

                :deep(.onset-date-picker .el-input__inner) {
                  font-size: 13px;
                }

                :deep(.onset-date-picker:not(.is-disabled) .el-input__wrapper),
                :deep(.onset-date-picker:not(.is-disabled) .el-input__inner),
                :deep(.onset-date-picker:not(.is-disabled) .el-input__icon) {
                  cursor: pointer;
                }
              }

              &.tcm-single-content {
                position: relative;
                display: flex;
                align-items: center;
                gap: 12px;
                min-height: 48px;
                padding: 8px 0 8px 20px;
                background-color: transparent;
              }
            }

            .tcm-inspection-row {
              background-color: transparent;
            }

            .tcm-inline-actions {
              display: flex;
              flex: 0 0 auto;
              align-items: center;
              justify-content: center;
              gap: 8px;
              align-self: stretch;
              padding: 0 12px;

              :deep(.el-button) {
                color: var(--el-text-color-secondary);
              }
            }

            @media (max-width: 1280px) {
              .tcm-single-content {
                align-items: stretch;
                flex-direction: column;
                padding-right: 12px;
              }

              .tcm-inline-actions {
                justify-content: flex-end;
                padding: 0;
              }
            }

            // 体格检查行样式
            &.pe-row-container {
              min-height: 48px;
              background-color: transparent;

              .row-content {
                min-height: 48px;
                justify-content: flex-start;
                background-color: transparent;
              }
            }
          }
        }
      }

      .prescription-card {
        .card-content {
          padding: 20px;

          .tcm-prescription-section {
            margin-bottom: 16px;
            padding: 16px;
            background: var(--el-color-warning-light-9);
            border-radius: 8px;
            border: 1px solid var(--el-color-warning-light-7);

            .tcm-formula-header {
              display: flex;
              align-items: center;
              justify-content: space-between;
              margin-bottom: 12px;
              padding-bottom: 10px;
              border-bottom: 1px dashed var(--el-color-warning-light-5);

              .formula-name {
                font-size: 16px;
                font-weight: 600;
                color: var(--el-color-warning-dark-2);
              }

              .herb-count {
                font-size: 13px;
                color: var(--el-color-warning);
              }
            }

            .tcm-herb-list {
              display: flex;
              flex-wrap: wrap;
              gap: 8px;
              margin-bottom: 12px;

              .tcm-herb-item {
                display: flex;
                flex-direction: column;
                gap: 2px;
                padding: 6px 10px;
                background: var(--el-bg-color);
                border-radius: 6px;
                min-width: 80px;

                .herb-main {
                  display: flex;
                  align-items: center;
                  gap: 4px;

                  .herb-role-tag {
                    flex-shrink: 0;
                  }

                  .herb-name {
                    font-size: 14px;
                    font-weight: 500;
                    color: var(--el-text-color-primary);
                  }

                  .herb-dosage {
                    font-size: 12px;
                    color: var(--el-color-warning-dark-2);
                    white-space: nowrap;
                  }
                }

                .herb-effect {
                  font-size: 11px;
                  color: var(--el-text-color-placeholder);
                  padding-left: 2px;
                }
              }
            }

            .tcm-meta {
              display: flex;
              flex-direction: column;
              gap: 6px;
              padding-top: 10px;
              border-top: 1px dashed var(--el-color-warning-light-5);

              .meta-row {
                display: flex;
                gap: 8px;
                font-size: 13px;

                .meta-label {
                  color: var(--el-color-warning-dark-2);
                  font-weight: 500;
                  white-space: nowrap;
                  &::after {
                    content: '：';
                  }
                }

                .meta-value {
                  color: var(--el-text-color-regular);
                  flex: 1;
                }
              }
            }
          }

          .prescription-type-section {
            margin-bottom: 12px;

            .type-section-header {
              display: flex;
              align-items: center;
              justify-content: space-between;
              padding: 6px 0;
              margin-bottom: 8px;
              border-bottom: 1px solid var(--el-border-color-lighter);

              .type-label {
                font-size: 13px;
                font-weight: 500;
                color: var(--el-text-color-primary);
              }

              .type-count {
                font-size: 12px;
                color: var(--el-text-color-secondary);
              }
            }

            .tcm-drug-grid {
              display: grid;
              grid-template-columns: repeat(3, 1fr);
              gap: 8px;

              .tcm-drug-card {
                border: 1px solid var(--el-border-color-lighter);
                border-radius: 6px;
                padding: 8px 10px;
                background: var(--el-color-warning-light-9);
                position: relative;
                transition: box-shadow 0.2s;

                &:hover {
                  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
                }

                .tcm-card-top {
                  display: flex;
                  align-items: center;
                  justify-content: space-between;

                  .tcm-card-name {
                    font-weight: 500;
                    font-size: 13px;
                    color: var(--el-text-color-primary);
                  }

                  .tcm-card-delete {
                    padding: 0;
                    color: var(--el-color-danger);
                  }
                }

                .tcm-card-bottom {
                  display: flex;
                  align-items: center;
                  justify-content: space-between;
                  margin-top: 4px;

                  .tcm-card-dosage {
                    display: flex;
                    align-items: center;
                    gap: 4px;

                    .tcm-unit {
                      font-size: 12px;
                      color: var(--el-color-warning-dark-2);
                      font-weight: 500;
                    }
                  }

                  .tcm-card-price {
                    font-size: 11px;
                    color: var(--el-color-danger);
                  }
                }
              }
            }
          }

          .prescription-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;

            .prescription-item {
              display: flex;
              align-items: center;
              justify-content: space-between;
              gap: 12px;
              padding: 12px 16px;
              background-color: var(--el-fill-color-light);
              border-radius: 6px;

              .drug-info {
                display: flex;
                flex-direction: column;
                gap: 4px;
                flex: 1;
                min-width: 0;
                max-width: 45%;

                .drug-name {
                  font-weight: 500;
                  font-size: 14px;
                  white-space: nowrap;
                  overflow: hidden;
                  text-overflow: ellipsis;
                }

                .drug-spec {
                  color: var(--el-text-color-secondary);
                  font-size: 12px;
                  white-space: nowrap;
                  overflow: hidden;
                  text-overflow: ellipsis;
                }
              }

              .drug-usage {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-shrink: 0;

                .unit {
                  font-size: 13px;
                  color: var(--el-text-color-secondary);
                  min-width: 20px;
                }

                .price {
                  font-size: 14px;
                  color: var(--el-color-danger);
                  font-weight: 500;
                  min-width: 55px;
                  text-align: right;
                }
              }

              .delete-btn {
                color: var(--el-color-danger);
              }
            }

            // 体格检查卡片
            .physical-exam-card {
              background: var(--el-bg-color);
              border-radius: 8px;
              flex-shrink: 0;

              .card-header {
                padding: 16px 20px;
                border-bottom: 1px solid var(--el-border-color);

                .card-title {
                  font-size: 16px;
                  font-weight: 600;
                }
              }

              .card-content {
                padding: 20px;

                .pe-grid {
                  display: grid;
                  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                  gap: 16px;

                  .pe-row {
                    display: flex;
                    flex-direction: column;
                    gap: 8px;

                    .pe-label {
                      font-size: 13px;
                      color: var(--el-text-color-regular);
                      font-weight: 500;
                    }

                    .pe-select {
                      width: 100%;

                      :deep(.el-select-v2__wrapper) {
                        text-align: center;

                        .el-select-v2__placeholder {
                          text-align: center;
                        }

                        .el-select-v2__input {
                          text-align: center;
                        }
                      }

                      :deep(.el-select-v2__suffix) {
                        display: none;
                      }
                    }
                  }
                }
              }
            }
          }

          .prescription-footer {
            display: flex;
            justify-content: flex-end;
            padding-top: 16px;
            border-top: 1px solid var(--el-border-color);
            margin-top: 16px;

            .total-price {
              font-size: 18px;
              font-weight: 600;
              color: var(--el-color-danger);
            }
          }
        }
      }

      // 医嘱建议卡片 - 完全照抄写病历的样式
      .advice-card {
        .editable-table {
          .table-row {
            display: flex;
            border-bottom: 1px solid var(--el-border-color-lighter);
            min-height: 48px;

            &:first-child {
              .row-label {
                border-top-left-radius: var(--editable-table-inner-radius);
              }

              .row-content {
                border-top-right-radius: var(--editable-table-inner-radius);
              }
            }

            &:last-child {
              border-bottom: none;

              .row-label {
                border-bottom-left-radius: var(--editable-table-inner-radius);
              }

              .row-content {
                border-bottom-right-radius: var(--editable-table-inner-radius);
              }
            }

            .row-label {
              width: 120px;
              padding: 12px 20px;
              background-color: transparent;
              border-right: 1px solid var(--el-border-color-lighter);
              display: flex;
              align-items: center;
              font-size: 14px;
              font-weight: 500;
            }

            .row-content {
              flex: 1;
              padding: 8px 20px;
              display: flex;
              align-items: center;
              min-width: 0;
              border-radius: 0;
              transition:
                background-color 0.18s ease,
                box-shadow 0.18s ease;

              &:hover {
                background-color: var(--el-color-primary-light-9);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              &:focus-within {
                background-color: var(--el-bg-color);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              .borderless-input {
                width: 100%;

                :deep(.el-input__wrapper) {
                  box-shadow: none;
                  padding: 0;
                  background-color: transparent;
                }

                :deep(.el-textarea__inner) {
                  box-shadow: none;
                  padding: 0;
                  background-color: transparent;
                  border: none;
                  resize: none;
                }
              }

              :deep(.el-date-editor) {
                width: 200px;

                .el-input__wrapper {
                  box-shadow: 0 0 0 1px var(--el-input-border-color, var(--el-border-color)) inset;
                  padding: 1px 11px;
                }
              }

              .compact-date-picker {
                width: 200px;
              }
            }
          }
        }
      }
    }
  }

  // 平板/手机垂直流式布局：消除与外层页面的嵌套双滚动条并保持左右齐平
  @media (max-width: 1023px) {
    .medical-record-container {
      --medical-content-inset: 0px;
      height: auto;
      gap: 12px;
      padding: 0;
      margin: 0;
      overflow: visible;

      .medical-cards-wrapper {
        flex: none;
        height: auto;
        margin-right: 0;
        overflow: visible;

        :deep(> .el-scrollbar__wrap) {
          height: auto;
          overflow: visible;
        }

        :deep(> .el-scrollbar__bar) {
          display: none;
        }

        :deep(.medical-cards-view) {
          padding-right: 0;
          padding-bottom: 12px;
        }
      }
    }
  }

  // 手机端响应式样式 - 减少边距
  @media (max-width: 768px) {
    .medical-record-container {
      --medical-content-inset: 0px;
      gap: 12px;
      padding: 0;
      margin: 0;
    }

    .medical-cards-wrapper {
      gap: 12px;

      .medical-record-card,
      .prescription-card,
      .advice-card {
        .card-header {
          padding: 6px 12px;
        }

        .card-content {
          padding: 0;
        }
      }

      .medical-record-card {
        .editable-table {
          .table-row {
            .row-label {
              width: 82px;
              padding: 10px 10px;
              font-size: 13px;
            }

            .row-content {
              padding: 8px 10px;

              &.chief-complaint-content {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;

                .chief-complaint-onset {
                  justify-content: flex-start;
                  padding-top: 6px;
                  border-top: 1px dashed var(--el-border-color-lighter);
                }
              }
            }

            // 体格检查行
            &.pe-row-container .row-content {
              padding: 8px 10px;
            }
          }
        }
      }

      .prescription-card {
        .card-content {
          padding: 12px;

          .prescription-type-section .prescription-list {
            grid-template-columns: 1fr;

            .prescription-item {
              padding: 8px 10px;
              gap: 8px;

              .drug-info {
                max-width: 40%;
              }

              .drug-usage {
                .el-input-number {
                  width: 70px !important;
                }
              }
            }
          }
        }
      }

      .advice-card {
        .editable-table {
          .table-row {
            .row-label {
              width: 90px;
              padding: 10px 12px;
              font-size: 13px;
            }

            .row-content {
              padding: 8px 12px;
            }
          }
        }
      }
    }
  }

  // 响应式：小尺寸时日期选择器宽度自适应
  @media (max-width: 500px) {
    .medical-record-container {
      .advice-card {
        .row-content {
          .compact-date-picker {
            width: 100% !important;
            max-width: 180px;
          }

          :deep(.el-date-editor) {
            width: 100% !important;
            max-width: 180px;
          }
        }
      }
    }
  }

  :global(.onset-date-popper .el-picker-panel.has-sidebar) {
    width: 322px;
    padding-bottom: 40px;
  }

  :global(.onset-date-popper .el-picker-panel__body-wrapper .el-picker-panel__body) {
    margin-left: 0;
  }

  :global(.onset-date-popper .el-picker-panel__sidebar) {
    top: auto;
    bottom: 0;
    width: 100%;
    height: 40px;
    padding-top: 0;
    border-top: 1px solid var(--el-border-color-light);
    border-right: none;
  }

  :global(.onset-date-popper .el-picker-panel__shortcut) {
    height: 100%;
    text-align: center;
    color: var(--el-color-primary);
  }

  // 药品选择对话框样式
  .drug-dialog-content {
    .search-bar {
      display: flex;
      gap: 12px;
      margin-bottom: 16px;
    }

    .drug-list {
      min-height: 200px;
      max-height: 400px;
      overflow: hidden;
      border: 1px solid var(--el-border-color);
      border-radius: 4px;

      .drug-item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-bottom: 1px solid var(--el-border-color-lighter);
        cursor: pointer;
        transition: background-color 0.2s;

        &:last-child {
          border-bottom: none;
        }

        &:hover:not(.disabled) {
          background-color: var(--el-fill-color-light);
        }

        &.selected {
          background-color: var(--el-color-primary-light-9);
        }

        &.disabled {
          opacity: 0.5;
          cursor: not-allowed;
        }

        .item-left {
          display: flex;
          align-items: center;
          gap: 12px;
          flex: 1;

          .drug-detail {
            display: flex;
            flex-direction: column;
            gap: 4px;

            .drug-name {
              font-size: 14px;
              font-weight: 500;
            }

            .drug-spec {
              font-size: 12px;
              color: var(--el-text-color-secondary);
            }
          }
        }

        .item-right {
          display: flex;
          align-items: center;
          gap: 16px;

          .drug-stock {
            font-size: 12px;
            color: var(--el-text-color-secondary);

            &.warning {
              color: var(--el-color-warning);
            }
          }

          .drug-price {
            font-size: 14px;
            color: var(--el-color-danger);
            font-weight: 500;
            min-width: 60px;
            text-align: right;
          }
        }
      }
    }
  }

  .physical-exam-terms-panel {
    position: fixed;
    z-index: 9999;
    overflow: hidden;
    max-width: calc(100vw - 32px);
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color);
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);

    .pe-term-tabs {
      display: flex;
      align-items: center;
      gap: 14px;
      height: 34px;
      padding: 0 14px;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }

    .pe-term-tab {
      height: 34px;
      padding: 0;
      border: none;
      border-bottom: 2px solid transparent;
      background: transparent;
      color: var(--el-text-color-primary);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;

      &.active {
        border-bottom-color: var(--el-color-primary);
        color: var(--el-color-primary);
      }
    }

    .pe-term-content {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(56px, max-content));
      justify-content: start;
      gap: 6px 18px;
      min-height: 56px;
      max-height: 118px;
      padding: 0;
      overflow: hidden;
    }

    .pe-term-item {
      min-width: 0;
      height: 20px;
      padding: 0;
      border: none;
      border-radius: 4px;
      background: transparent;
      color: var(--el-text-color-regular);
      font-size: 13px;
      text-align: left;
      cursor: pointer;
      transition:
        background-color 0.18s ease,
        color 0.18s ease;

      &:hover {
        background-color: var(--el-color-primary-light-9);
        color: var(--el-color-primary);
      }
    }

    .pe-term-footer {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      height: 32px;
      padding: 0 14px;
      border-top: 1px solid var(--el-border-color-lighter);
      background: var(--el-fill-color);
    }

    .pe-smart-tip {
      color: var(--el-text-color-placeholder);
      font-size: 12px;
    }

    @media (max-width: 900px) {
      .pe-term-tabs {
        gap: 12px;
        overflow: hidden;
      }

      .pe-term-content {
        grid-template-columns: repeat(auto-fill, minmax(56px, max-content));
      }
    }
  }

  .patient-archive-popover {
    position: absolute;
    top: 0;
    left: 24px;
    z-index: 4000;
    width: 460px; /* 加宽弹窗，4 列布局更舒展 */
    padding: 18px 16px 16px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color);
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);

    .patient-archive-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
      color: var(--el-text-color-primary);
      font-size: 15px;
      font-weight: 600;
    }

    .patient-archive-actions {
      display: flex;
      gap: 6px;

      .el-button {
        height: 24px;
        padding: 0 10px;
      }
    }

    .patient-archive-form {
      width: 100%;

      .el-input,
      .el-select,
      .el-date-editor,
      .el-cascader {
        width: 100%;
      }

      .el-input__wrapper,
      .el-select__wrapper {
        padding: 0 8px;
        min-height: 28px;
        border-radius: 5px;
      }

      .el-input__inner {
        height: 28px;
        line-height: 28px;
      }
    }

    .form-grid {
      display: grid;
      grid-template-columns: 56px minmax(0, 1fr) 56px minmax(0, 1fr);
      gap: 10px 8px;
      align-items: center;

      label {
        color: var(--el-text-color-regular);
        font-size: 13px;
        line-height: 1.2;
        white-space: nowrap;
      }

      .required {
        color: var(--el-color-danger);
        margin-left: 2px;
      }

      .estimated-birth-label {
        margin-left: 4px;
        font-size: 11px;
        color: var(--el-text-color-secondary);
      }

      // 让所有控件铺满网格单元
      :deep(.el-input),
      :deep(.el-select),
      :deep(.el-date-editor.el-input),
      :deep(.el-cascader),
      :deep(.el-input-number) {
        width: 100%;
      }

      :deep(.el-input__wrapper),
      :deep(.el-select__wrapper),
      :deep(.el-date-editor .el-input__wrapper) {
        min-height: 32px;
      }

      .inline-field {
        display: flex;
        align-items: center;
        min-width: 0;
        gap: 4px;

        > * + * {
          margin-left: 0;
        }

        // inline-field 内：第一个控件圆角左、最后一个圆角右
        > :first-child :deep(.el-select__wrapper),
        > :first-child :deep(.el-input__wrapper) {
          border-radius: 6px 0 0 6px;
        }

        > :last-child :deep(.el-input__wrapper),
        > :last-child :deep(.el-select__wrapper) {
          border-radius: 0 6px 6px 0;
        }
      }

      // 年龄两段输入框
      .age-num {
        width: 30px;
        flex: 0 0 50px;

        :deep(.el-input__wrapper) {
          padding: 0 6px;
          border-radius: 6px;
        }

        :deep(.el-input__inner) {
          text-align: center;
        }
      }

      .unit-suffix {
        font-size: 13px;
        color: var(--el-text-color-secondary);
        flex-shrink: 0;
      }

      // 手机号区号下拉嵌入 ElInput prepend
      :deep(.el-input-group__prepend) {
        padding: 0;
        background: var(--el-fill-color-light);
        border-radius: 6px 0 0 6px;
        overflow: hidden;
      }

      :deep(.phone-prefix-inline) {
        width: 70px;
      }

      :deep(.phone-prefix-inline .el-select__wrapper) {
        background: transparent;
        box-shadow: none;
        padding: 0 8px;
        min-height: 32px;
        border-radius: 0;
      }

      .cert-type-select {
        width: 90px;
        flex: 0 0 90px;
      }

      .span-3 {
        grid-column: span 3;
      }
    }

    .remark-field,
    .address-field {
      display: grid;
      grid-template-columns: 56px minmax(0, 1fr);
      gap: 10px 8px;
      align-items: center;
      margin-top: 10px;

      label {
        color: var(--el-text-color-regular);
        font-size: 13px;
        white-space: nowrap;
      }

      :deep(.el-input),
      :deep(.el-cascader) {
        width: 100%;
      }
    }

    .address-field {
      label {
        grid-row: span 2;
      }
    }
  }

  :global(.patient-archive-popper) {
    z-index: 5001 !important;
  }

  :global(.quick-mobile-popover) {
    padding: 12px !important;
    border-radius: 8px !important;
  }

  :global(.quick-mobile-popover .quick-mobile-panel) {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  :global(.quick-mobile-popover .panel-section) {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-title) {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    font-weight: 600;
    line-height: 1;
  }

  :global(.quick-mobile-popover .panel-grid) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-full) {
    grid-column: 1 / -1;
  }

  :global(.quick-mobile-popover .panel-fee-field) {
    display: flex;
    align-items: center;
    height: 32px;
    padding: 0 10px;
    border: 1px solid var(--el-border-color);
    border-radius: 4px;
    background: var(--el-bg-color);
    box-sizing: border-box;
  }

  :global(.quick-mobile-popover .panel-fee-field > span) {
    margin-right: 8px;
    color: var(--el-text-color-regular);
    font-size: 13px;
  }

  :global(.quick-mobile-popover .panel-fee-field .el-input-number) {
    flex: 1;
    min-width: 0;
  }

  :global(.quick-mobile-popover .panel-fee-field .el-input__wrapper) {
    padding: 0;
    box-shadow: none;
  }

  // ===== 患者信息悬浮面板 =====
  :global(.patient-info-popover.el-popover) {
    padding: 0 !important;
    max-height: 70vh;
    overflow: hidden;
  }

  :global(.patient-info-popover .pi-container) {
    min-height: 60px;
  }

  :global(.patient-info-popover .pi-header) {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px 10px;
  }

  :global(.patient-info-popover .pi-identity) {
    min-width: 0;
    flex: 1;
  }

  :global(.patient-info-popover .pi-name-line) {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
  }

  :global(.patient-info-popover .pi-name) {
    font-size: 15px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  :global(.patient-info-popover .pi-member-badge) {
    flex-shrink: 0;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    line-height: 16px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color);
  }

  :global(.patient-info-popover .pi-member-badge.is-vip) {
    color: var(--el-color-warning);
    background: var(--el-color-warning-light-9);
  }

  :global(.patient-info-popover .pi-meta) {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  :global(.patient-info-popover .pi-unpaid-tip) {
    margin-top: 4px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-warning);
  }

  :global(.patient-info-popover .pi-metrics) {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    padding: 0 16px 12px;
  }

  :global(.patient-info-popover .pi-metric-item) {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 6px;
    border-radius: 8px;
    background: var(--el-fill-color-light);
    text-align: center;
    min-width: 0;
  }

  :global(.patient-info-popover .pi-metric-label) {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  :global(.patient-info-popover .pi-metric-value) {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    font-variant-numeric: tabular-nums;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  :global(.patient-info-popover .pi-metric-value.is-accent) {
    color: var(--el-color-primary);
  }

  :global(.patient-info-popover .pi-tags) {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 0 16px 10px;
  }

  :global(.patient-info-popover .pi-tag) {
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-color-warning);
    background: var(--el-color-warning-light-9);
  }

  :global(.patient-info-popover .pi-tag.is-danger) {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }

  :global(.patient-info-popover .pi-divider) {
    height: 1px;
    background: var(--el-border-color-extra-light);
    margin: 0 16px;
  }

  :global(.patient-info-popover .pi-action-btn) {
    flex-shrink: 0;
    border: none;
    background: none;
    color: var(--el-color-primary);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    padding: 2px 0;
  }

  :global(.patient-info-popover .pi-action-btn:hover) {
    opacity: 0.8;
  }

  :global(.patient-info-popover .pi-grid) {
    display: grid;
    grid-template-columns: 1fr 1fr;
    padding: 10px 16px;
    gap: 6px 12px;
  }

  :global(.patient-info-popover .pi-row) {
    display: flex;
    gap: 8px;
    font-size: 13px;
    line-height: 1.5;
    align-items: baseline;
    min-width: 0;
  }

  :global(.patient-info-popover .pi-full) {
    grid-column: 1 / -1;
  }

  :global(.patient-info-popover .pi-label) {
    color: var(--el-text-color-secondary);
    min-width: 60px;
    flex-shrink: 0;
    font-size: 12px;
  }

  :global(.patient-info-popover .pi-val) {
    color: var(--el-text-color-primary);
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  :global(.patient-info-popover .pi-val.is-wrap) {
    white-space: normal;
    word-break: break-word;
  }

  :global(.patient-info-popover .pi-val.empty) {
    color: var(--el-text-color-placeholder);
  }

  :global(.patient-info-popover .pi-clinical) {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 10px 16px 12px;
  }

  :global(.patient-info-popover .pi-clinical-item) {
    display: flex;
    gap: 8px;
    align-items: baseline;
    font-size: 13px;
    line-height: 1.5;
  }

  :global(.patient-info-popover .pi-clinical-item.is-alert) {
    padding: 6px 10px;
    margin: 0 -2px 2px;
    border-radius: 6px;
    background: var(--el-color-danger-light-9);
  }

  :global(.patient-info-popover .pi-clinical-item.is-alert .pi-label),
  :global(.patient-info-popover .pi-clinical-item.is-alert .pi-val) {
    color: var(--el-color-danger);
    font-weight: 500;
  }

  :global(.patient-info-popover .pi-family) {
    display: flex;
    gap: 8px;
    align-items: baseline;
    padding: 10px 16px 14px;
  }

  :global(.patient-info-popover .pi-family-list) {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    flex: 1;
    min-width: 0;
  }

  :global(.patient-info-popover .pi-family-chip) {
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    background: var(--el-fill-color-light);
  }

  :global(.patient-info-popover .pi-family-chip em) {
    font-style: normal;
    color: var(--el-text-color-secondary);
  }
</style>
