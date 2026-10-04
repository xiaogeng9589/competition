<!-- 中间病历和处方组件 -->
<template>
  <div class="medical-record-container">
    <PatientHeaderBar
      v-if="isQuickMode || patient"
      v-model:age="quickAgeInput"
      v-model:form="quickForm"
      v-model:month="quickMonthInput"
      :editable="isQuickMode"
      :patient="patient"
      :doctor-options="quickDoctorOptions"
      :name-placeholder="quickNamePlaceholder"
      :fetch-suggestions="searchPatientsForAutocomplete"
      :format-gender="formatGender"
      :show-patient-actions="showPatientHeaderActions"
      @select-patient="handlePatientSelect"
      @scan="openScanDialog"
      @add-patient="openAddPatientDialog"
      @delete-draft="handleDeleteDraft"
      @show-patient-detail="loadPatientDetail"
    >
      <template #patient-popover>
        <div class="pi-container" v-loading="loadingPatientInfo">
          <div class="pi-stats">
            <span>
              门诊 {{ patientProfile.visit_count || 0 }} 次，消费 ¥{{
                Number(patientProfile.total_amount || 0).toFixed(2)
              }}
            </span>
            <span v-if="missingRequiredProfileFields.length" class="pi-required-summary">
              {{ missingRequiredProfileFields.length }} 项必填待完善
            </span>
          </div>
          <div class="pi-divider"></div>
          <div class="pi-section-header">
            <span>患者资料</span>
            <button class="pi-action-btn" @click="openPatientArchiveDialog">
              {{ missingRequiredProfileFields.length ? '完善资料' : '编辑' }}
            </button>
          </div>
          <div class="pi-grid">
            <div
              v-for="field in patientProfileFields"
              :key="field.key"
              class="pi-row"
              :class="{ 'pi-full': field.full, 'pi-missing': field.required && !field.value }"
            >
              <span class="pi-label">
                {{ field.label }}
                <span v-if="field.required" class="pi-required">*</span>
              </span>
              <span class="pi-val" :class="{ empty: !field.value }">
                {{ field.value || (field.required ? '待完善' : '—') }}
              </span>
            </div>
          </div>
          <div class="pi-divider"></div>
          <div class="pi-section-header">
            <span>医保信息</span>
            <button class="pi-action-btn" @click="openPatientArchiveDialog">更多</button>
          </div>
          <div class="pi-grid pi-grid-insurance">
            <div
              v-for="field in patientInsuranceFields"
              :key="field.key"
              class="pi-row"
              :class="{ 'pi-full': field.full }"
            >
              <span class="pi-label">{{ field.label }}</span>
              <span class="pi-val" :class="{ empty: !field.value }">{{ field.value || '—' }}</span>
            </div>
          </div>
        </div>
      </template>
    </PatientHeaderBar>

    <div v-if="addPatientDialogVisible" class="add-patient-popover">
      <div class="add-patient-header">
        <span>{{ editingPatientId ? '编辑患者档案' : '新增患者' }}</span>
        <div class="add-patient-actions">
          <ElButton type="primary" size="small" :loading="addPatientSaving" @click="saveNewPatient">
            保存
          </ElButton>
          <ElButton size="small" @click="closeAddPatientDialog">取消</ElButton>
        </div>
      </div>

      <div class="add-patient-form">
        <div class="form-grid">
          <label>姓名<span class="required">*</span></label>
          <ElInput v-model="addPatientForm.name" placeholder="请输入姓名" />

          <label>性别</label>
          <ElSelect
            v-model="addPatientForm.gender"
            popper-class="add-patient-popper"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption label="男" :value="1" />
            <ElOption label="女" :value="2" />
          </ElSelect>

          <label>年龄</label>
          <div class="inline-field">
            <ElInputNumber
              v-model="addPatientAgeInput"
              :min="0"
              :max="10"
              :controls="false"
              placeholder="岁"
              class="age-num"
            />
            <span class="unit-suffix">岁</span>
            <ElInputNumber
              v-model="addPatientMonthInput"
              :min="0"
              :max="10"
              :controls="false"
              placeholder="月"
              class="age-num"
            />
            <span class="unit-suffix">月</span>
          </div>

          <label>手机号<span class="required">*</span></label>
          <ElInput v-model="addPatientForm.phone"
            placeholder="请输入手机号"
            maxlength="11"
          />

          <label>身份证号</label>
          <div class="inline-field span-4">
              <ElOption
                v-for="item in certTypeOptions"
                :key="item.value"
                :label="item.label"
                :value="item.value"
              />
            <ElInput v-model="addPatientForm.idCard" placeholder="请输入证件号" />
          </div>

          <label>生日<span class="required">*</span></label>
          <ElDatePicker
            v-model="addPatientForm.birthDate"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="选择日期"
            popper-class="add-patient-popper"
          />

          <label>民族</label>
          <ElSelect
            v-model="addPatientForm.ethnicity"
            clearable
            filterable
            placeholder="请选择"
            popper-class="add-patient-popper"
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
            v-model="addPatientForm.maritalStatus"
            clearable
            placeholder="请选择"
            popper-class="add-patient-popper"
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
          <ElInput v-model="addPatientForm.height">
            <template #suffix>cm</template>
          </ElInput>

          <label>体重</label>
          <ElInput v-model="addPatientForm.weight">
            <template #suffix>kg</template>
          </ElInput>

          <label>职业</label>
          <ElInput v-model="addPatientForm.occupation" placeholder="请输入职业" />

          <label>邮箱</label>
          <ElInput v-model="addPatientForm.email" placeholder="选填" />

          <label>微信</label>
          <ElInput v-model="addPatientForm.wechat" placeholder="选填" />

          <label>紧急联系人</label>
          <ElInput v-model="addPatientForm.guardianName" placeholder="选填" />
        </div>

        <div class="remark-field">
          <label>备注</label>
          <ElInput v-model="addPatientForm.remark" />
        </div>

        <div class="address-field">
          <label>地址</label>
          <ElCascader
            v-model="addPatientForm.regionCode"
            :options="regionOptions"
            :props="{ expandTrigger: 'hover' }"
            placeholder="省 / 市 / 区"
            clearable
            filterable
            popper-class="add-patient-popper"
            :suffix-icon="OutpatientDropdownArrow"
          />
          <ElInput v-model="addPatientForm.addressDetail" />
        </div>
      </div>
    </div>

    <div v-if="showBlankWorkspace" class="medical-workspace-placeholder art-card-xs">
      <ElEmpty description="暂无接诊患者" :image-size="96" />
    </div>

    <!-- 病历和处方区域 -->
    <div
      v-else
      class="medical-cards-wrapper"
      v-loading="loadingVisitData"
      element-loading-text="加载就诊记录中..."
    >
      <!-- 写病历卡片 -->
      <div class="medical-record-card art-card-xs">
        <div class="card-header">
          <span class="card-title">{{ $t('menus.outpatient.medicalRecord.title') }}</span>
          <div class="header-actions">
            <ElPopover placement="bottom-end" :width="400" trigger="click">
              <template #reference>
                <ArtIconButton icon="ri:settings-line" class="medical-settings-btn" />
              </template>

              <div class="medical-record-settings-popover">
                <!-- 病历设置标题 -->
                <div class="popover-header">
                  <span class="header-title">{{ $t('menus.outpatient.medicalRecord.title') }}</span>
                </div>

                <!-- 选择格式 -->
                <div class="popover-section">
                  <div class="section-label">{{
                    $t('menus.outpatient.medicalRecord.selectFormat')
                  }}</div>
                  <div class="template-options">
                    <ElRadioGroup v-model="currentTemplate" @change="handleTemplateChange">
                      <ElRadio label="western">{{
                        $t('menus.outpatient.medicalRecord.westernFormat')
                      }}</ElRadio>
                      <ElRadio label="chinese">{{
                        $t('menus.outpatient.medicalRecord.chineseFormat')
                      }}</ElRadio>
                    </ElRadioGroup>
                  </div>
                </div>

                <ElDivider style="margin: 12px 0" />

                <!-- 选择字段 -->
                <div class="popover-section">
                  <div class="section-label">{{
                    $t('menus.outpatient.medicalRecord.selectFields')
                  }}</div>
                  <div class="field-checkboxes-all">
                    <ElCheckbox
                      v-for="field in availableFields"
                      :key="field.key"
                      v-model="field.enabled"
                      :label="field.label"
                      :disabled="field.required"
                    />
                  </div>
                </div>

                <ElDivider style="margin: 12px 0" />

                <!-- 底部按钮 -->
                <div class="popover-footer">
                  <ElButton size="small" @click="restoreDefault">
                    {{ $t('menus.outpatient.medicalRecord.restoreDefault') }}
                  </ElButton>
                </div>
              </div>
            </ElPopover>
          </div>
        </div>
        <div class="card-content">
          <div class="editable-table">
            <template v-if="currentTemplate === 'chinese'">
              <div
                v-for="field in chinesePrimaryRows"
                :key="field.key"
                class="table-row"
                :class="{
                  'allergy-highlight': field.key === 'allergyHistory' && medicalRecord[field.key]
                }"
              >
                <div class="row-label">
                  <ElIcon
                    v-if="field.key === 'allergyHistory' && medicalRecord[field.key]"
                    class="allergy-icon"
                    :size="16"
                  >
                    <Warning />
                  </ElIcon>
                  {{ field.label }}
                  <span v-if="field.required" class="required-mark">*</span>
                </div>
                <div class="row-content" @click="handleFieldClick(field.key, $event)">
                  <ElInput
                    v-model="medicalRecord[field.key]"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 6 }"
                    :placeholder="field.placeholder"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus(field.key, $event)"
                  />
                </div>
              </div>

              <div v-if="tcmInspectionFields.length > 0" class="table-row tcm-inspection-row">
                <div class="row-label">望闻问切</div>
                <div
                  class="row-content tcm-single-content"
                  @click="handleFieldClick(TCM_INSPECTION_FIELD_KEY, $event)"
                >
                  <ElInput
                    v-model="tcmInspectionValue"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 4 }"
                    placeholder="请输入或选择望闻问切内容"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus(TCM_INSPECTION_FIELD_KEY, $event)"
                  />
                  <div class="tcm-inline-actions">
                    <ElButton size="small" text @click.stop="openTcmTermPanel($event)">
                      <ArtSvgIcon icon="ri:camera-line" class="mr-1" />
                      舌面拍照
                    </ElButton>
                    <ElButton size="small" text @click.stop="openTcmTermPanel($event)">
                      <ArtSvgIcon icon="ri:pulse-line" class="mr-1" />
                      脉象选择
                    </ElButton>
                  </div>
                </div>
              </div>

              <div v-if="tcmTreatmentField?.enabled" class="table-row">
                <div class="row-label">辨证论治</div>
                <div class="row-content" @click="handleFieldClick('treatment', $event)">
                  <ElInput
                    v-model="medicalRecord.treatment"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 6 }"
                    placeholder="请输入治法、方义、治则等"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus('treatment', $event)"
                  />
                </div>
              </div>
            </template>

            <template v-else>
              <div
                v-for="field in enabledFields"
                :key="field.key"
                class="table-row"
                :class="{
                  'allergy-highlight': field.key === 'allergyHistory' && medicalRecord[field.key]
                }"
              >
                <div class="row-label">
                  <ElIcon
                    v-if="field.key === 'allergyHistory' && medicalRecord[field.key]"
                    class="allergy-icon"
                    :size="16"
                  >
                    <Warning />
                  </ElIcon>
                  {{ field.label }}
                  <span v-if="field.required" class="required-mark">*</span>
                </div>
                <div class="row-content" @click="handleFieldClick(field.key, $event)">
                  <ElInput
                    v-model="medicalRecord[field.key]"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 6 }"
                    :placeholder="field.placeholder"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus(field.key, $event)"
                  />
                </div>
              </div>
            </template>

            <div
              v-if="currentTemplate === 'chinese' && allergyHistoryField?.enabled"
              class="table-row"
              :class="{ 'allergy-highlight': medicalRecord.allergyHistory }"
            >
              <div class="row-label">
                <ElIcon v-if="medicalRecord.allergyHistory" class="allergy-icon" :size="16">
                  <Warning />
                </ElIcon>
                {{ allergyHistoryField.label }}
              </div>
              <div class="row-content" @click="handleFieldClick('allergyHistory', $event)">
                <ElInput
                  v-model="medicalRecord.allergyHistory"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  :placeholder="allergyHistoryField.placeholder"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus('allergyHistory', $event)"
                />
              </div>
            </div>

            <div
              v-if="currentTemplate !== 'chinese' && differentialDiagnosisField?.enabled"
              class="table-row"
            >
              <div class="row-label">{{ differentialDiagnosisField.label }}</div>
              <div class="row-content" @click="handleFieldClick('differentialDiagnosis', $event)">
                <ElInput
                  v-model="medicalRecord.differentialDiagnosis"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  :placeholder="differentialDiagnosisField.placeholder"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus('differentialDiagnosis', $event)"
                />
              </div>
            </div>

            <!-- 体格检查行 -->
            <div v-if="isPhysicalExamEnabled" class="table-row pe-row-container">
              <div class="row-label">{{ $t('menus.outpatient.medicalRecord.physicalExam') }}</div>
              <div class="row-content pe-single-content" @click="handlePhysicalExamClick($event)">
                <ElInput
                  v-model="physicalExamText"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 4 }"
                  placeholder="请输入或选择体格检查"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handlePhysicalExamClick($event)"
                />
              </div>
            </div>

            <!-- 诊断结果行（西医） -->
            <div
              v-if="currentTemplate !== 'chinese' && isDiagnosisEnabled && diagnosisField"
              class="table-row"
            >
              <div class="row-label">
                {{ diagnosisField!.label }}
                <span v-if="diagnosisField!.required" class="required-mark">*</span>
              </div>
              <div class="row-content" @click="handleFieldClick(diagnosisField!.key, $event)">
                <ElInput
                  v-model="medicalRecord[diagnosisField!.key]"
                  type="textarea"
                  :autosize="{ minRows: 1, maxRows: 6 }"
                  :placeholder="diagnosisField!.placeholder"
                  :disabled="isReadOnly"
                  class="borderless-input auto-height-input"
                  @focus="handleFieldFocus(diagnosisField!.key, $event)"
                />
              </div>
            </div>

            <!-- 诊断结果行（中医） -->
            <div
              v-if="
                currentTemplate === 'chinese' && (isDiagnosisEnabled || tcmSyndromeField?.enabled)
              "
              class="table-row tcm-diagnosis-row"
            >
              <div class="row-label">
                {{ diagnosisField?.label || '诊断' }}
                <span v-if="diagnosisField?.required" class="required-mark">*</span>
              </div>
              <div class="row-content tcm-diagnosis-content">
                <div
                  v-if="isDiagnosisEnabled"
                  class="tcm-inline-field"
                  @click="handleFieldClick('diagnosis', $event)"
                >
                  <ElInput
                    v-model="medicalRecord.diagnosis"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 4 }"
                    :placeholder="diagnosisField?.placeholder"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus('diagnosis', $event)"
                  />
                </div>
                <div v-if="tcmSyndromeField?.enabled" class="tcm-inline-label">辨证</div>
                <div
                  v-if="tcmSyndromeField?.enabled"
                  class="tcm-inline-field"
                  @click="handleFieldClick('syndrome', $event)"
                >
                  <ElInput
                    v-model="medicalRecord.syndrome"
                    type="textarea"
                    :autosize="{ minRows: 1, maxRows: 4 }"
                    :placeholder="tcmSyndromeField?.placeholder"
                    :disabled="isReadOnly"
                    class="borderless-input auto-height-input"
                    @focus="handleFieldFocus('syndrome', $event)"
                  />
                </div>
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
                }}{{ $t('menus.outpatient.prescription.herbUnit') }}</span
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
                <span class="meta-value">{{ tcmPrescriptionData.course }}</span>
              </div>
            </div>
          </div>

        </template>
      </PrescriptionEditor>

      <!-- 医嘱建议卡片 -->
      <div class="advice-card art-card-xs">
        <div class="card-header">
          <span class="card-title">{{ $t('menus.outpatient.advice.title') }}</span>
        </div>
        <div class="card-content">
          <div class="editable-table">
            <div class="table-row">
              <div class="row-label">医嘱事项</div>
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
    </div>

    <!-- 底部操作按钮 -->
    <div v-if="canShowMedicalWorkspace" class="bottom-actions">
      <div class="total-amount">
        <div class="amount-detail">
          <span class="label">{{ $t('menus.outpatient.fees.registerFee') }}:</span>
          <span class="value">¥{{ registerFee.toFixed(2) }}</span>
        </div>
        <div class="amount-detail">
          <span class="label">{{ $t('menus.outpatient.fees.prescriptionFee') }}:</span>
          <ElInputNumber v-if="doctorPriceEdit && !isReadOnly && prescriptionList.length" v-model="prescriptionAmountOverride" :min="0" :max="99999999" :precision="2" :controls="false" :placeholder="prescriptionFee.toFixed(2)" aria-label="处方金额" style="width: 110px" />
          <span v-else class="value">¥{{ prescriptionFee.toFixed(2) }}</span>
        </div>
        <div v-if="prescriptionServices.length" class="amount-detail">
          <span class="label">诊疗项目:</span>
          <span class="value">¥{{ serviceFee.toFixed(2) }}</span>
        </div>
        <div class="amount-total">
          <span class="label">{{ $t('menus.outpatient.fees.totalAmount') }}:</span>
          <span class="value">¥{{ totalAmount.toFixed(2) }}</span>
        </div>
      </div>
      <div class="action-buttons">
        <ElButton size="default" @click="handlePrint">{{
          $t('menus.outpatient.actions.print')
        }}</ElButton>
        <ElButton v-if="hasInjectionDrugs" size="default" @click="handlePrintExecution"
          >打执行单</ElButton
        >
        <ElButton
          v-if="!isReadOnly"
          size="default"
          :loading="savingRecord"
          @click="handleSaveVisit"
        >
          暂存就诊
        </ElButton>
        <ElButton
          v-if="!isReadOnly"
          type="primary"
          size="default"
          :loading="submittingVisit"
          @click="handleSubmit"
          >{{ $t('menus.outpatient.actions.complete') }}</ElButton
        >
      </div>
    </div>

    <!-- 快捷词条浮动面板 -->
    <Teleport to="body">
      <div
        v-show="activeQuickTermField"
        class="quick-terms-floating-panel"
        :class="{ 'tcm-terms-panel': activeQuickTermField === TCM_INSPECTION_FIELD_KEY }"
        :style="{
          top: quickTermPanelPosition.top + 'px',
          left: quickTermPanelPosition.left + 'px',
          width: quickTermPanelPosition.width + 'px',
          maxHeight: quickTermPanelPosition.maxHeight + 'px'
        }"
        @mousedown.prevent
      >
        <div v-if="getCurrentQuickTerms.length > 0" class="quick-terms-content">
          <div
            v-for="(group, groupIndex) in getCurrentQuickTerms"
            :key="groupIndex"
            class="term-group"
          >
            <div class="group-label">{{ group.label }}</div>
            <div class="term-items">
              <span
                v-for="(term, termIndex) in group.terms"
                :key="termIndex"
                class="term-item"
                @click="handleQuickTermClick(term)"
              >
                {{ term }}
              </span>
            </div>
          </div>
        </div>
        <div v-else class="quick-terms-empty">
          <span>{{ $t('menus.outpatient.medicalRecord.noQuickTerms') }}</span>
        </div>
      </div>
    </Teleport>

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
        <div class="pe-term-tabs">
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
        </div>
        <div class="pe-term-content">
          <button
            v-for="term in currentPhysicalExamTerms"
            :key="term.label"
            type="button"
            class="pe-term-item"
            @click="handlePhysicalExamTermClick(term)"
          >
            {{ term.label }}
          </button>
        </div>
        <div class="pe-term-footer">
          <span class="pe-smart-tip">智能体征提示</span>
          <ElButton size="small" text @click="closePhysicalExamPanel">关闭</ElButton>
        </div>
      </div>
    </Teleport>

    <!-- 电子就诊卡弹窗 -->
    <el-dialog
      v-model="scanDialogVisible"
      title="扫描电子健康卡"
      width="400px"
      @opened="focusScanInput"
      @closed="onScanDialogClosed"
    >
      <div style="text-align: center; padding: 20px 0">
        <el-icon style="font-size: 48px; color: var(--el-color-primary); margin-bottom: 20px"
          ><Postcard
        /></el-icon>
        <p style="font-size: 16px; margin-bottom: 20px">请对准患者手机上的健康卡/医保码扫码</p>
        <el-input
          ref="scanInputRef"
          v-model="scanToken"
          @keyup.enter="handleScanSubmit"
          placeholder="等待扫码枪输入..."
        >
        </el-input>
      </div>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { Warning, Postcard } from '@element-plus/icons-vue'
  import { fetchScanHealthCard } from '@/api/health-card'
  import {
    fetchAddDiagnosis,
    fetchAddPrescription
  } from '@/api/medical'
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
  import { useDebounceFn } from '@vueuse/core'
  import { regionData, codeToText } from 'element-china-area-data'
  import OutpatientDropdownArrow from './OutpatientDropdownArrow.vue'
  import PatientHeaderBar from './PatientHeaderBar.vue'
  import PrescriptionEditor from './PrescriptionEditor.vue'
  import type { PrescriptionLine, PrescriptionService, HerbalRegimen } from './prescriptionTypes'
  import { prescriptionKind } from './prescriptionTypes'
  import { fetchAddFee } from '@/api/finance'

  const { t } = useI18n()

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
  type AddPatientSelectOption = {
    label: string
    value: string
  }

  const toTextOptions = (items: string[]): AddPatientSelectOption[] =>
    items.map((item) => ({ label: item, value: item }))

  const phonePrefixOptions = toTextOptions(['+86', '+852', '+853', '+886'])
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
  const patientSourceOptions = toTextOptions([
    '门诊到店',
    '快速接诊',
    '预约到诊',
    '线上咨询',
    '老患者复诊',
    '患者转介绍',
    '医生转诊',
    '社区义诊',
    '企业体检',
    '广告投放',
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
  const nationalityOptions = toTextOptions([
    '中国',
    '美国',
    '加拿大',
    '英国',
    '法国',
    '德国',
    '日本',
    '韩国',
    '新加坡',
    '澳大利亚',
    '新西兰',
    '泰国',
    '马来西亚',
    '越南',
    '印度尼西亚',
    '菲律宾',
    '印度',
    '俄罗斯',
    '其他'
  ])
  const patientCategoryOptions = toTextOptions([
    '普通患者',
    '儿童',
    '老年人',
    '孕产妇',
    '慢病患者',
    '高血压患者',
    '糖尿病患者',
    '心脑血管病患者',
    '过敏体质',
    '术后随访',
    '体检客户',
    '会员患者',
    '重点随访',
    '医保患者',
    '自费患者',
    '其他'
  ])
  const occupationOptions = toTextOptions([
    '婴幼儿',
    '学龄前儿童',
    '学生',
    '职员',
    '工人',
    '农民',
    '个体经营者',
    '企业管理人员',
    '专业技术人员',
    '医务人员',
    '教师',
    '公务员',
    '服务业人员',
    '自由职业',
    '家政服务',
    '无业',
    '退休',
    '其他'
  ])
  const quickDoctorOptions = computed(() => {
    if (doctorList.value.length > 0) return doctorList.value
    const currentUser = userStore.info as any
    return currentUser?.id ? [currentUser] : []
  })

  const quickForm = ref({
    name: '',
    gender: 1,
    birthDate: null as string | null,
    phone: '',
    idCard: '',
    deptId: null as number | null,
    doctorId: null as number | null,
    fee: 20,
    visitType: '初诊',
    paymentMethod: '自费'
  })
  const quickMoreVisible = ref(false)
  const quickNamePlaceholder = computed(() => t('menus.outpatient.form.name'))
  const canShowMedicalWorkspace = computed(() => isQuickMode.value || Boolean(props.patient))
  const showBlankWorkspace = computed(() => !canShowMedicalWorkspace.value)

  const getAgeParts = (birthDate: string | null) => {
    if (!birthDate) return null
    const birth = new Date(birthDate)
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
      setQuickBirthDateFromAge(quickAgeParts.value?.years ?? 0, Number(months) || 0)
    }
  })

  // ========== 患者姓名搜索 ==========
  const patientSearchLoading = ref(false)
  const patientSearchResults = ref<any[]>([])
  const selectedExistingPatient = ref<any>(null)

  // ========== 患者信息悬浮面板 ==========
  const patientInfoData = ref<any>(null)
  const loadingPatientInfo = ref(false)
  const loadedPatientInfoId = ref<number | null>(null)

  type PatientProfileField = {
    key: string
    label: string
    value: string
    required?: boolean
    full?: boolean
  }

  const getPatientId = (patient: any) => patient?.patientId || patient?.patient_id || patient?.id
  const getRegisterId = (patient: any) => patient?.registerId || patient?.register_id

  const patientProfile = computed(() => ({
    ...(props.patient || {}),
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

  const patientProfileFields = computed<PatientProfileField[]>(() => [
    {
      key: 'name',
      label: '姓名',
      value: getProfileValue(['name', 'patient_name']),
      required: true
    },
    {
      key: 'gender',
      label: '性别',
      value: getProfileValue(['gender'], formatGender),
      required: true
    },
    {
      key: 'phone',
      label: '手机',
      value: getProfileValue(['phone', 'mobile']),
      required: true
    },
    {
      key: 'birth_date',
      label: '生日',
      value: getProfileValue(['birth_date', 'birthDate'], formatProfileDate),
      required: true
    },
    { key: 'id_card', label: '证件', value: getProfileValue(['id_card', 'idCard']), full: true },
    { key: 'archive_no', label: '档案号', value: getProfileValue(['archive_no', 'archiveNo']) },
    { key: 'source', label: '来源', value: getProfileValue(['source']) },
    { key: 'ethnicity', label: '民族', value: getProfileValue(['ethnicity']) },
    { key: 'marital_status', label: '婚姻', value: getProfileValue(['marital_status']) },
    { key: 'height', label: '身高', value: getProfileValue(['height'], formatProfileUnit('cm')) },
    { key: 'weight', label: '体重', value: getProfileValue(['weight'], formatProfileUnit('kg')) },
    { key: 'nationality', label: '国籍', value: getProfileValue(['nationality']) },
    { key: 'category', label: '人群分类', value: getProfileValue(['category']) },
    { key: 'occupation', label: '职业', value: getProfileValue(['occupation']) },
    { key: 'email', label: '邮箱', value: getProfileValue(['email']) },
    { key: 'work_unit', label: '单位', value: getProfileValue(['work_unit', 'workUnit']) },
    { key: 'wechat', label: '微信', value: getProfileValue(['wechat']) },
    { key: 'enterprise_wechat', label: '企微', value: getProfileValue(['enterprise_wechat']) },
    { key: 'guardian_name', label: '家长名', value: getProfileValue(['guardian_name']) },
    { key: 'arrival', label: '到店', value: getProfileValue(['arrival']) },
    { key: 'created_at', label: '建档', value: getProfileValue(['created_at'], formatProfileDate) },
    { key: 'insurance_no', label: '医保号', value: getProfileValue(['insurance_no']) },
    { key: 'remark', label: '备注', value: getProfileValue(['remark']), full: true },
    { key: 'address', label: '地址', value: getProfileValue(['address']), full: true }
  ])

  const patientInsuranceFields = computed<PatientProfileField[]>(() => [
    { key: 'insurance_type', label: '险种', value: getProfileValue(['insurance_type']) },
    { key: 'insurance_category', label: '类别', value: getProfileValue(['insurance_category']) },
    { key: 'insurance_unit', label: '单位', value: getProfileValue(['insurance_unit']) },
    { key: 'insurance_region', label: '区划', value: getProfileValue(['insurance_region']) },
    {
      key: 'chronic_disease',
      label: '慢特病',
      value: getProfileValue(['chronic_disease', 'special_disease']),
      full: true
    }
  ])

  const missingRequiredProfileFields = computed(() =>
    patientProfileFields.value.filter((field) => field.required && !field.value)
  )

  const loadPatientDetail = async () => {
    const pid = Number(getPatientId(props.patient))
    if (!pid) return
    if (loadedPatientInfoId.value === pid && patientInfoData.value) return
    loadingPatientInfo.value = true
    try {
      const res: any = await fetchGetPatientDetail(pid)
      patientInfoData.value = res?.data || res
      loadedPatientInfoId.value = pid
    } catch {
      // ignore
    } finally {
      loadingPatientInfo.value = false
    }
  }

  // ElAutocomplete 的 fetch-suggestions 回调
  const searchPatientsForAutocomplete = (query: string, cb: (results: any[]) => void) => {
    selectedExistingPatient.value = null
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
  const handlePatientSelect = (item: any) => {
    console.log('选择患者档案:', { id: item.id, name: item.name, phone: item.phone })
    selectedExistingPatient.value = item
    quickForm.value.name = item.name
    quickForm.value.gender = item.gender ?? 1
    quickForm.value.birthDate = item.birth_date || null
    quickForm.value.phone = item.phone || ''
    quickForm.value.idCard = item.id_card || ''
    emit('draft-patient-selected', item)
  }

  const getDeptId = (patient: any) => patient?.deptId || patient?.dept_id
  const getDoctorId = (patient: any) => patient?.doctorId || patient?.doctor_id
  const showPatientHeaderActions = computed(() => {
    if (isQuickMode.value) return true

    const patient = props.patient
    const hasPatientArchive = Boolean(getPatientId(patient))
    const hasRegisterOrAppointmentEntry = Boolean(getRegisterId(patient))
    return !(hasPatientArchive && hasRegisterOrAppointmentEntry)
  })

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
      age: quickAgeParts.value?.years ?? 0,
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
        fee: Number(quickForm.value.fee) || 0,
        visit_date: new Date().toISOString().slice(0, 10)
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

    selectedExistingPatient.value = visitPatient
    isQuickMode.value = false
    emit('quick-registered', visitPatient)

    return visitPatient
  }

  const defaultPatientRegionCode = ['430000', '430600', '430626']

  const createEmptyAddPatientForm = () => ({
    name: '',
    gender: 1,
    birthDate: null as string | null,
    phonePrefix: '+86',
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

  const addPatientDialogVisible = ref(false)
  const addPatientSaving = ref(false)
  const editingPatientId = ref<number | null>(null)
  const addPatientForm = reactive(createEmptyAddPatientForm())

  const addPatientAge = computed(() => {
    if (!addPatientForm.birthDate) return null
    const birth = new Date(addPatientForm.birthDate)
    const today = new Date()
    let age = today.getFullYear() - birth.getFullYear()
    const monthDiff = today.getMonth() - birth.getMonth()
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
      age--
    }
    return age >= 0 ? age : null
  })

  const addPatientAgeInput = computed<number | undefined>({
    get: () => addPatientAge.value ?? undefined,
    set: (age) => {
      if (age === undefined || age === null) {
        addPatientForm.birthDate = null
        return
      }

      const today = new Date()
      const year = today.getFullYear() - Number(age)
      addPatientForm.birthDate = `${year}-01-01`
    }
  })

  // 月份输入：仅在 0 岁时使用，写入时换算 birthDate
  const addPatientMonthInput = computed<number | undefined>({
    get: () => {
      if (!addPatientForm.birthDate) return undefined
      const age = addPatientAge.value ?? 0
      if (age > 0) return 0
      const birth = new Date(addPatientForm.birthDate)
      if (Number.isNaN(birth.getTime())) return undefined
      const today = new Date()
      const months =
        (today.getFullYear() - birth.getFullYear()) * 12 +
        (today.getMonth() - birth.getMonth())
      return months >= 0 && months < 12 ? months : 0
    },
    set: (month) => {
      if (month === undefined || month === null) return
      const age = addPatientAge.value ?? 0
      if (age > 0) return
      const today = new Date()
      const birth = new Date(today.getFullYear(), today.getMonth() - Number(month), 1)
      const y = birth.getFullYear()
      const m = String(birth.getMonth() + 1).padStart(2, '0')
      addPatientForm.birthDate = `${y}-${m}-01`
    }
  })

  const resetAddPatientForm = () => {
    Object.assign(addPatientForm, createEmptyAddPatientForm())
    editingPatientId.value = null
  }

  const closeAddPatientDialog = () => {
    addPatientDialogVisible.value = false
    editingPatientId.value = null
  }

  const fillAddPatientForm = (data: any) => {
    Object.assign(addPatientForm, createEmptyAddPatientForm(), {
      name: data?.name || data?.patient_name || '',
      gender: data?.gender ?? 1,
      birthDate: data?.birth_date || data?.birthDate || null,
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

  const openAddPatientDialog = () => {
    quickMoreVisible.value = false
    resetAddPatientForm()
    fillAddPatientForm({
      name: quickForm.value.name || '',
      gender: quickForm.value.gender || 1,
      birth_date: quickForm.value.birthDate,
      phone: quickForm.value.phone || '',
      id_card: quickForm.value.idCard || ''
    })
    nextTick(() => {
      addPatientDialogVisible.value = true
    })
  }

  const openPatientArchiveDialog = async () => {
    const pid = Number(getPatientId(props.patient))
    if (!pid) return
    await loadPatientDetail()
    quickMoreVisible.value = false
    editingPatientId.value = pid
    fillAddPatientForm(patientProfile.value)
    nextTick(() => {
      addPatientDialogVisible.value = true
    })
  }

  const getAddPatientAddress = () => {
    const region = addPatientForm.regionCode
      .map((code) => (codeToText as any)[code] || '')
      .filter(Boolean)
      .join('')
    return region + (addPatientForm.addressDetail || '')
  }

  const saveNewPatient = async () => {
    if (!addPatientForm.name.trim()) {
      ElMessage.warning('请输入患者姓名')
      return
    }
    if (!addPatientForm.birthDate) {
      ElMessage.warning('请选择出生日期')
      return
    }
    if (!addPatientForm.phone.trim()) {
      ElMessage.warning('请输入手机号')
      return
    }

    addPatientSaving.value = true
    const wasEditingPatient = Boolean(editingPatientId.value)
    try {
      const submitData: any = {
        name: addPatientForm.name.trim(),
        gender: addPatientForm.gender,
        age: addPatientAge.value ?? 0,
        birth_date: addPatientForm.birthDate,
        phone: addPatientForm.phone.trim(),
        phone_prefix: addPatientForm.phonePrefix || undefined,
        cert_type: addPatientForm.certType || undefined,
        id_card: addPatientForm.idCard || undefined,
        address: getAddPatientAddress() || undefined,
        archive_no: addPatientForm.archiveNo || undefined,
        source: addPatientForm.source || undefined,
        ethnicity: addPatientForm.ethnicity || undefined,
        marital_status: addPatientForm.maritalStatus || undefined,
        height: addPatientForm.height || undefined,
        weight: addPatientForm.weight || undefined,
        nationality: addPatientForm.nationality || undefined,
        category: addPatientForm.category || undefined,
        occupation: addPatientForm.occupation || undefined,
        email: addPatientForm.email || undefined,
        work_unit: addPatientForm.workUnit || undefined,
        wechat: addPatientForm.wechat || undefined,
        enterprise_wechat: addPatientForm.enterpriseWechat || undefined,
        guardian_name: addPatientForm.guardianName || undefined,
        arrival: addPatientForm.arrival || undefined,
        remark: addPatientForm.remark || undefined,
        clinic_id: workspaceStore.current?.clinic_id
      }

      const patientRes = editingPatientId.value
        ? ((await fetchUpdatePatient(editingPatientId.value, submitData)) as any)
        : ((await fetchAddPatient(submitData)) as any)
      const savedPatient = patientRes?.patient || patientRes?.data || patientRes

      selectedExistingPatient.value = {
        ...submitData,
        ...savedPatient,
        birth_date: submitData.birth_date,
        id_card: submitData.id_card
      }
      quickForm.value.name = submitData.name
      quickForm.value.gender = submitData.gender
      quickForm.value.birthDate = submitData.birth_date
      quickForm.value.phone = submitData.phone
      quickForm.value.idCard = submitData.id_card || ''
      patientInfoData.value = {
        ...(patientInfoData.value || {}),
        ...submitData,
        ...savedPatient
      }
      loadedPatientInfoId.value =
        Number(getPatientId(patientInfoData.value)) || editingPatientId.value

      addPatientDialogVisible.value = false
      editingPatientId.value = null
      ElMessage.success(wasEditingPatient ? '患者档案已更新' : '新增患者成功')
    } catch (error: any) {
      console.error(wasEditingPatient ? '更新患者失败:' : '新增患者失败:', error)
      ElMessage.error(
        error?.response?.data?.msg ||
          error?.message ||
          (wasEditingPatient ? '更新患者失败' : '新增患者失败')
      )
    } finally {
      addPatientSaving.value = false
    }
  }

  // 进入快速接诊模式
  const enterQuickMode = async () => {
    isQuickMode.value = true
    // 重置表单
    quickForm.value = {
      name: '',
      gender: 1,
      birthDate: null,
      phone: '',
      idCard: '',
      deptId: null,
      doctorId: null,
      fee: 20,
      visitType: '初诊',
      paymentMethod: '自费'
    }
    // 重置搜索状态
    patientSearchResults.value = []
    selectedExistingPatient.value = null
    // 加载科室列表
    await loadDepartments()

    // 自动填充当前登录用户的科室和医生信息
    const currentUser = userStore.info as any
    if (currentUser?.id) {
      // 设置当前用户为医生
      quickForm.value.doctorId = currentUser.id

      // 尝试从科室列表中匹配用户所属科室
      // 先加载所有医生来找到当前用户所属科室
      if (departmentList.value.length > 0) {
        for (const dept of departmentList.value) {
          try {
            const res = (await fetchGetDepartmentDoctors(dept.id)) as any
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

  // 格式化挂号时间
  // ========== 电子就诊卡扫码 ==========
  const scanDialogVisible = ref(false)
  const scanToken = ref('')
  const scanInputRef = ref<any>(null)

  const openScanDialog = () => {
    quickMoreVisible.value = false
    scanToken.value = ''
    scanDialogVisible.value = true
  }

  const focusScanInput = () => {
    if (scanInputRef.value) {
      scanInputRef.value.focus()
    }
  }

  const onScanDialogClosed = () => {
    scanToken.value = ''
  }

  const handleScanSubmit = async () => {
    if (!scanToken.value) return

    try {
      const loading = ElMessage({
        message: '正在识别医保卡/就诊卡信息...',
        type: 'info',
        duration: 0
      })
      const res: any = await fetchScanHealthCard({ token: scanToken.value })
      loading.close()

      const newPatient = res?.patient
      if (!newPatient) throw new Error('解析不到患者信息')

      ElMessage.success(res.message || '识别成功')
      scanDialogVisible.value = false

      // 组装格式发送给父组件或自己处理模式
      const patientDataToEmit = {
        id: newPatient.id,
        registerId: newPatient.register_id || undefined,
        name: newPatient.name,
        gender: newPatient.gender,
        age: newPatient.age ?? '--',
        phone: newPatient.phone,
        department: '', // 后续可以在前台分配科室
        doctor: '',
        registerTime: new Date().toISOString(),
        rawStatus: newPatient.register_id ? 2 : 1 // 1: 待接诊, 2: 就诊中
      }

      emit('quick-registered', patientDataToEmit)
    } catch (error: any) {
      console.error('扫码解析失败:', error)
      const errorMsg = error?.response?.data?.msg || error?.message || '读取失败，请检查网关配置'
      ElMessage.error(errorMsg)
      scanToken.value = ''
      focusScanInput() // 解析失败自动重新获得焦点
    }
  }

  // 当前模板
  const currentTemplate = ref<'western' | 'chinese'>('western')

  // 字段启用状态 - 独立的响应式状态，不受 computed 重新计算影响
  const fieldEnabledState = ref<Record<string, boolean>>({
    chiefComplaint: true,
    presentIllness: true,
    pastHistory: true,
    allergyHistory: true,
    familyHistory: false,
    personalHistory: false,
    lookDiagnosis: false,
    listenDiagnosis: false,
    askDiagnosis: false,
    pulseDiagnosis: false,
    syndrome: false,
    treatment: false,
    physicalExamination: true,
    diagnosis: true,
    differentialDiagnosis: false
  })

  // 所有可用字段定义 - 使用 computed 以支持国际化，enabled 从独立 ref 读取
  const availableFields = computed(() => [
    // 西医字段
    {
      key: 'chiefComplaint',
      label: t('menus.outpatient.medicalRecord.chiefComplaint'),
      get enabled() {
        return fieldEnabledState.value.chiefComplaint
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.chiefComplaint = v
      },
      required: true,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.chiefComplaint'),
      category: 'western',
      isTextarea: false
    },
    {
      key: 'presentIllness',
      label: t('menus.outpatient.medicalRecord.presentIllness'),
      get enabled() {
        return fieldEnabledState.value.presentIllness
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.presentIllness = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.presentIllness'),
      category: 'western',
      isTextarea: false
    },
    {
      key: 'pastHistory',
      label: t('menus.outpatient.medicalRecord.pastHistory'),
      get enabled() {
        return fieldEnabledState.value.pastHistory
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.pastHistory = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.pastHistory'),
      category: 'western',
      isTextarea: false
    },
    {
      key: 'allergyHistory',
      label: t('menus.outpatient.medicalRecord.allergyHistory'),
      get enabled() {
        return fieldEnabledState.value.allergyHistory
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.allergyHistory = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.allergyHistory'),
      category: 'western',
      isTextarea: false
    },
    {
      key: 'familyHistory',
      label: t('menus.outpatient.medicalRecord.familyHistory'),
      get enabled() {
        return fieldEnabledState.value.familyHistory
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.familyHistory = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.familyHistory'),
      category: 'western',
      isTextarea: false
    },
    {
      key: 'personalHistory',
      label: t('menus.outpatient.medicalRecord.personalHistory'),
      get enabled() {
        return fieldEnabledState.value.personalHistory
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.personalHistory = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.personalHistory'),
      category: 'western',
      isTextarea: false
    },

    // 中医字段 - 望闻问切分为四个独立字段
    {
      key: 'lookDiagnosis',
      label: t('menus.outpatient.medicalRecord.lookDiagnosis'),
      get enabled() {
        return fieldEnabledState.value.lookDiagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.lookDiagnosis = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.lookDiagnosis'),
      category: 'chinese',
      isTextarea: false
    },
    {
      key: 'listenDiagnosis',
      label: t('menus.outpatient.medicalRecord.listenDiagnosis'),
      get enabled() {
        return fieldEnabledState.value.listenDiagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.listenDiagnosis = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.listenDiagnosis'),
      category: 'chinese',
      isTextarea: false
    },
    {
      key: 'askDiagnosis',
      label: t('menus.outpatient.medicalRecord.askDiagnosis'),
      get enabled() {
        return fieldEnabledState.value.askDiagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.askDiagnosis = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.askDiagnosis'),
      category: 'chinese',
      isTextarea: false
    },
    {
      key: 'pulseDiagnosis',
      label: t('menus.outpatient.medicalRecord.pulseDiagnosis'),
      get enabled() {
        return fieldEnabledState.value.pulseDiagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.pulseDiagnosis = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.pulseDiagnosis'),
      category: 'chinese',
      isTextarea: false
    },
    {
      key: 'syndrome',
      label: t('menus.outpatient.medicalRecord.syndrome'),
      get enabled() {
        return fieldEnabledState.value.syndrome
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.syndrome = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.syndrome'),
      category: 'chinese',
      isTextarea: false
    },
    {
      key: 'treatment',
      label: t('menus.outpatient.medicalRecord.treatment'),
      get enabled() {
        return fieldEnabledState.value.treatment
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.treatment = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.treatment'),
      category: 'chinese',
      isTextarea: false
    },

    // 通用字段
    {
      key: 'physicalExamination',
      label: t('menus.outpatient.medicalRecord.physicalExam'),
      get enabled() {
        return fieldEnabledState.value.physicalExamination
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.physicalExamination = v
      },
      required: false,
      placeholder: '',
      category: 'common',
      isTextarea: false,
      isSpecial: true // 标记为特殊字段，不使用普通输入框
    },
    {
      key: 'diagnosis',
      label: t('menus.outpatient.medicalRecord.diagnosis'),
      get enabled() {
        return fieldEnabledState.value.diagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.diagnosis = v
      },
      required: true,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.diagnosis'),
      category: 'common',
      isTextarea: false
    },
    {
      key: 'differentialDiagnosis',
      label: t('menus.outpatient.medicalRecord.differentialDiagnosis'),
      get enabled() {
        return fieldEnabledState.value.differentialDiagnosis
      },
      set enabled(v: boolean) {
        fieldEnabledState.value.differentialDiagnosis = v
      },
      required: false,
      placeholder: t('menus.outpatient.medicalRecord.placeholders.differentialDiagnosis'),
      category: 'common',
      isTextarea: true
    }
  ])

  // 病历数据
  const medicalRecord = ref<Record<string, string>>({})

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
      width: Math.min(Math.max(rect.width * 0.72, 560), 760)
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

    physicalExamFieldElement.value = target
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

  const getTcmTermTargetKey = (term: string) => {
    const matchedGroup = tcmInspectionTermGroups.find((group) => group.terms.includes(term))
    return matchedGroup?.targetKey || 'lookDiagnosis'
  }

  const getQuickTermPanelPosition = (
    rect: DOMRect,
    contentHeight = QUICK_TERM_PANEL_MAX_HEIGHT,
    preferAbove = false
  ) => {
    const panelWidth = Math.min(rect.width, window.innerWidth - QUICK_TERM_PANEL_MARGIN * 2)
    const availableBelow = Math.max(0, window.innerHeight - rect.bottom - QUICK_TERM_PANEL_MARGIN)
    const availableAbove = Math.max(0, rect.top - QUICK_TERM_PANEL_MARGIN)
    const shouldOpenAbove = preferAbove
      ? availableAbove >= Math.min(contentHeight, QUICK_TERM_PANEL_MIN_HEIGHT)
      : availableBelow < QUICK_TERM_PANEL_MIN_HEIGHT && availableAbove > availableBelow
    const availableHeight = shouldOpenAbove ? availableAbove : availableBelow
    const maxHeight = Math.max(
      QUICK_TERM_PANEL_MIN_HEIGHT,
      Math.min(QUICK_TERM_PANEL_MAX_HEIGHT, availableHeight || QUICK_TERM_PANEL_MAX_HEIGHT)
    )
    const renderedHeight = Math.min(contentHeight, maxHeight)

    return {
      top: shouldOpenAbove
        ? Math.max(QUICK_TERM_PANEL_MARGIN, rect.top - renderedHeight - QUICK_TERM_PANEL_GAP)
        : Math.min(
            rect.bottom + QUICK_TERM_PANEL_GAP,
            window.innerHeight - renderedHeight - QUICK_TERM_PANEL_MARGIN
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
    document.querySelector<HTMLElement>('.quick-terms-floating-panel')?.scrollHeight || 80

  // 处理输入框点击(包括边框区域)
  const handleFieldClick = (fieldKey: string, event: Event) => {
    if (isReadOnly.value) return
    event.stopPropagation() // 阻止事件冒泡

    // 获取实际的textarea元素或其父容器
    let target = event.target as HTMLElement

    // 如果点击的是容器,找到textarea
    if (target.tagName !== 'TEXTAREA') {
      const textarea = target.querySelector('textarea')
      if (textarea) {
        target = textarea
      }
    }

    const rect = target.getBoundingClientRect()

    // 显示快捷词条面板 - 使用fixed定位，直接使用视口坐标
    activeQuickTermField.value = fieldKey
    activeFieldElement.value = target
    closePhysicalExamPanel()
    quickTermPanelPosition.value = getQuickTermPanelPosition(
      rect,
      fieldKey === 'advice' ? getAdvicePanelHeight() : QUICK_TERM_PANEL_MAX_HEIGHT,
      fieldKey === 'advice'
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
      isAdvice ? getAdvicePanelHeight() : QUICK_TERM_PANEL_MAX_HEIGHT,
      isAdvice
    )
  }

  // 处理输入框聚焦
  const handleFieldFocus = (fieldKey: string, event: Event) => {
    if (isReadOnly.value) return
    handleFieldClick(fieldKey, event)
  }

  // 点击快捷词条
  const handleQuickTermClick = (term: string) => {
    if (!activeQuickTermField.value) return

    if (activeQuickTermField.value === TCM_INSPECTION_FIELD_KEY) {
      const targetKey = getTcmTermTargetKey(term)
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

  // 判断体格检查是否启用
  const isPhysicalExamEnabled = computed(() => {
    const field = availableFields.value.find((f) => f.key === 'physicalExamination')
    return field?.enabled ?? true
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

  const allergyHistoryField = computed(() => getAvailableField('allergyHistory'))
  const tcmTreatmentField = computed(() => getAvailableField('treatment'))
  const tcmSyndromeField = computed(() => getAvailableField('syndrome'))
  const differentialDiagnosisField = computed(() => getAvailableField('differentialDiagnosis'))

  const chinesePrimaryRows = computed<any[]>(() => {
    return ['chiefComplaint', 'presentIllness', 'pastHistory']
      .map((key) => getAvailableField(key))
      .filter((field): field is any => Boolean(field?.enabled))
  })

  const tcmInspectionFields = computed<any[]>(() => {
    const labels: Record<string, string> = {
      lookDiagnosis: '望诊',
      listenDiagnosis: '闻诊',
      askDiagnosis: '问诊',
      pulseDiagnosis: '切诊'
    }

    return ['lookDiagnosis', 'listenDiagnosis', 'askDiagnosis', 'pulseDiagnosis']
      .map((key) => {
        const field = getAvailableField(key)
        return field ? { ...field, shortLabel: labels[key] || field.label } : null
      })
      .filter((field): field is any => Boolean(field?.enabled))
  })

  // 应用模板
  const applyTemplate = (template: 'western' | 'chinese') => {
    currentTemplate.value = template

    // 定义各模板启用的字段
    const westernFields = [
      'chiefComplaint',
      'presentIllness',
      'pastHistory',
      'allergyHistory',
      'physicalExamination',
      'diagnosis'
    ]
    const chineseFields = [
      'chiefComplaint',
      'presentIllness',
      'pastHistory',
      'allergyHistory',
      'lookDiagnosis',
      'listenDiagnosis',
      'askDiagnosis',
      'pulseDiagnosis',
      'physicalExamination',
      'syndrome',
      'treatment',
      'diagnosis'
    ]

    const targetFields = template === 'western' ? westernFields : chineseFields

    // 直接修改独立的启用状态
    for (const key of Object.keys(fieldEnabledState.value)) {
      fieldEnabledState.value[key] = targetFields.includes(key)
    }

    if (template === 'western') {
      ElMessage.success(t('menus.outpatient.medicalRecord.appliedWestern'))
    } else {
      ElMessage.success(t('menus.outpatient.medicalRecord.appliedChinese'))
    }

    // 保存设置到本地
    saveSettingsToLocal()
  }

  // 模板变化处理
  const handleTemplateChange = (value: string | number | boolean | undefined) => {
    if (value === 'western' || value === 'chinese') {
      applyTemplate(value)
    }
  }

  // 恢复默认
  const restoreDefault = () => {
    currentTemplate.value = 'western'
    const defaultWestern = [
      'chiefComplaint',
      'presentIllness',
      'pastHistory',
      'allergyHistory',
      'physicalExamination',
      'diagnosis'
    ]
    for (const key of Object.keys(fieldEnabledState.value)) {
      fieldEnabledState.value[key] = defaultWestern.includes(key)
    }
    saveSettingsToLocal()
    ElMessage.success(t('menus.outpatient.medicalRecord.restoredDefault'))
  }

  // 保存设置到本地存储
  const saveSettingsToLocal = () => {
    const settings = {
      currentTemplate: currentTemplate.value,
      enabledFields: availableFields.value.map((f) => ({ key: f.key, enabled: f.enabled }))
    }
    localStorage.setItem('medical_record_settings', JSON.stringify(settings))
  }

  // 从本地存储加载设置
  const loadSettingsFromLocal = () => {
    try {
      const saved = localStorage.getItem('medical_record_settings')
      if (saved) {
        const settings = JSON.parse(saved)
        currentTemplate.value = settings.currentTemplate || 'western'
        if (settings.enabledFields) {
          settings.enabledFields.forEach((saved: { key: string; enabled: boolean }) => {
            if (saved.key in fieldEnabledState.value) {
              fieldEnabledState.value[saved.key] = saved.enabled
            }
          })
        }
      }
    } catch (e) {
      console.error('加载病历设置失败:', e)
    }
  }

  // 监听字段启用状态变化，自动保存
  watch(
    fieldEnabledState,
    () => {
      saveSettingsToLocal()
    },
    { deep: true }
  )

  // 组件挂载时加载设置
  onMounted(() => {
    loadSettingsFromLocal()
  })

  // 当前就诊记录ID（保存病历后会更新）
  const currentVisitId = ref<number | null>(null)

  // 处方列表
  const prescriptionList = ref<PrescriptionLine[]>([])
  const prescriptionServices = ref<PrescriptionService[]>([])
  const defaultHerbalRegimen = (): HerbalRegimen => ({ doses: 1, form: '饮片', processing: false, usage: '煎服', frequency: '1日3次', volume: 150 })
  const herbalRegimen = ref<HerbalRegimen>(defaultHerbalRegimen())
  const serviceFee = computed(() => prescriptionServices.value.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0))

  // 编辑器快照用于恢复布局与草稿；正式处方和收费仍通过各自接口提交。
  const getPrescriptionEditorState = () => ({
    items: prescriptionList.value,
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

  const doctorPriceEdit = ref(false)
  const prescriptionAmountOverride = ref<number>()
  onMounted(async () => {
    try { doctorPriceEdit.value = (await fetchClinicSettings()).fee.doctor_price_edit }
    catch { doctorPriceEdit.value = false }
  })
  watch(() => props.patient, () => { prescriptionAmountOverride.value = undefined })
  // ========== 费用计算 ==========
  // 挂号费
  const registerFee = computed(() => {
    return parseFloat(
      props.patient?.fee || props.patient?.registerFee || props.patient?.register_fee || 0
    )
  })

  // 药品费
  const prescriptionFee = computed(() => {
    return prescriptionList.value.reduce((sum, item) => {
      const price = item.isSplitSale ? item.splitPrice || 0 : item.price || 0
      const quantity = item.quantity || 0
      return sum + price * quantity
    }, 0)
  })

  // 总金额
  const totalAmount = computed(() => {
    return registerFee.value + (prescriptionAmountOverride.value ?? prescriptionFee.value) + serviceFee.value
  })

  // 监听患者变化，重置就诊记录ID
  watch(
    () => props.patient,
    (newPatient) => {
      currentVisitId.value = null
      patientInfoData.value = null
      loadedPatientInfoId.value = null
      // 清空表单数据
      medicalRecord.value = {}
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

      const visitData = (await fetchGetPatientVisitRecords(patientId, { scope: 'current' })) as any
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
          quantity: item.quantity || 1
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

      const visitData = (await fetchGetPatientVisitRecords(patientId, { scope: 'current' })) as any
      const records = visitData?.list || visitData || []

      if (!Array.isArray(records) || records.length === 0) return

      // 通过 register_id 匹配当前挂号对应的就诊记录
      const matchedRecord =
        records.find((r: any) => r.register_id === patient.registerId) || records[0]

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

      // 回填模板类型
      if (matchedRecord.template_type) {
        currentTemplate.value = matchedRecord.template_type
      }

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
                usage: item.usage || '',
                dosage: item.dosage || '',
                frequency: item.frequency || '',
                days: item.course || item.days || 3,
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

  // 打印病历 / 处方
  const handlePrint = () => {
    if (!props.patient) {
      ElMessage.warning(t('menus.outpatient.medicalRecord.selectPatientFirst'))
      return
    }

    const patientName = props.patient.name || '--'
    const gender = formatGender(props.patient.gender) || '--'
    const age = props.patient.age || '--'
    const dept = props.patient.department || '--'
    const registerId = props.patient.registerId || props.patient.register_id || '--'
    const doctor = props.patient.doctor || '--'

    // 1. 组装病历信息
    let medicalRecordHtml = ''
    if (medicalRecord.value.chiefComplaint)
      medicalRecordHtml += `<div class="record-line"><strong>主诉：</strong>${medicalRecord.value.chiefComplaint}</div>`
    if (medicalRecord.value.presentIllness)
      medicalRecordHtml += `<div class="record-line"><strong>现病史：</strong>${medicalRecord.value.presentIllness}</div>`
    if (medicalRecord.value.pastHistory || medicalRecord.value.allergyHistory) {
      const historyParts = []
      if (medicalRecord.value.pastHistory) historyParts.push(medicalRecord.value.pastHistory)
      if (medicalRecord.value.allergyHistory)
        historyParts.push(`过敏史:${medicalRecord.value.allergyHistory}`)
      medicalRecordHtml += `<div class="record-line"><strong>既往/过敏史：</strong>${historyParts.join('；')}</div>`
    }

    let peList = []
    if (physicalExam.value.temperature) peList.push(`T:${physicalExam.value.temperature}℃`)
    if (physicalExam.value.heartRate) peList.push(`HR:${physicalExam.value.heartRate}次/分`)
    if (physicalExam.value.systolicPressure || physicalExam.value.diastolicPressure)
      peList.push(
        `BP:${physicalExam.value.systolicPressure || '-'}/${physicalExam.value.diastolicPressure || '-'}mmHg`
      )
    if (peList.length > 0)
      medicalRecordHtml += `<div class="record-line"><strong>查体：</strong>${peList.join('  ')}</div>`


    if (medicalRecord.value.diagnosis)
      medicalRecordHtml += `<div class="record-line"><strong>初步诊断：</strong>${medicalRecord.value.diagnosis}</div>`
    if (medicalRecord.value.syndrome)
      medicalRecordHtml += `<div class="record-line"><strong>中医辨证：</strong>${medicalRecord.value.syndrome}</div>`

    // 2. 组装处方信息 (西药) - excluding injections
    let wpHtml = ''
    const normalDrugs = prescriptionList.value.filter((d) => !isInjectionDrug(d))
    if (normalDrugs.length > 0) {
      wpHtml += `<div class="rp-list">`
      normalDrugs.forEach((drug, idx) => {
        wpHtml += `
          <div class="rp-item">
            <div class="rp-name"><span>${idx + 1}. ${drug.name} ${drug.spec ? `(${drug.spec})` : ''}</span> <span class="rp-qty">× ${drug.quantity} ${drug.isSplitSale ? drug.minPackUnit : drug.unit}</span></div>
            <div class="rp-usage">Sig. : ${drug.usage || '口服'}  每次${drug.dosage || ''}  ${drug.frequency || ''}</div>
          </div>
        `
      })
      wpHtml += `</div>`
    }

    // 3. 组装处方信息 (中药)
    let tcmHtml = ''
    if (
      tcmPrescriptionData.value &&
      tcmPrescriptionData.value.herbs &&
      tcmPrescriptionData.value.herbs.length > 0
    ) {
      if (tcmPrescriptionData.value.formulaName) {
        tcmHtml += `<div style="font-weight:bold; margin-bottom: 8px;">【中药方剂：${tcmPrescriptionData.value.formulaName}】</div>`
      }
      tcmHtml += `<div class="tcm-grid">`
      tcmPrescriptionData.value.herbs.forEach((h: any) => {
        tcmHtml += `<div class="tcm-herb">${h.name} <span class="tcm-dosage">${h.dosage}</span></div>`
      })
      tcmHtml += `</div>`
      tcmHtml += `<div class="tcm-usage">`
      tcmHtml += `<strong>用法：</strong>${tcmPrescriptionData.value.decoction || '水煎服'}，`
      tcmHtml += `共 ${tcmPrescriptionData.value.course || 1} 剂`
      tcmHtml += `</div>`
    }

    // 4. 医嘱
    let adviceHtml = ''
    const adviceText = getAdviceText()
    if (adviceText) {
      adviceHtml = `<div class="record-line" style="margin-top: 15px;"><strong>医嘱：</strong><br/>${adviceText.replace(/\n/g, '<br/>')}</div>`
    }

    // 生成当天的门诊日期时间
    const printTime = new Date().toLocaleString()
    const visitDateStr = props.patient.registerTime
      ? new Date(props.patient.registerTime).toLocaleDateString()
      : new Date().toLocaleDateString()

    const printHtml = `
      <html>
        <head>
          <title>门诊病历/处方</title>
          <style>
            body { margin: 0; padding: 0; font-family: "Microsoft YaHei", "SimSun", sans-serif; color: #000; font-size: 12px; line-height: 1.5; }
            .print-wrapper { max-width: 700px; margin: 0 auto; padding: 20px 30px; box-sizing: border-box; }
            .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 12px; margin-bottom: 15px; position: relative; }
            .header h1 { font-size: 22px; margin: 0 0 6px 0; font-weight: bold; letter-spacing: 2px; }
            .header h2 { font-size: 13px; margin: 0; font-weight: normal; letter-spacing: 4px; color: #333; }

            .info-bar { display: flex; flex-wrap: wrap; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px dashed #333; }
            .info-item { margin-right: 15px; line-height: 20px; font-size: 12px; display: flex;}
            .info-item .val { font-weight: bold; padding: 0 5px; min-width: 40px; border-bottom: 1px solid #999; text-align: center; }

            .section-title { font-size: 14px; font-weight: bold; border-left: 3px solid #000; padding-left: 6px; margin: 15px 0 8px 0; }

            .record-content { margin-bottom: 15px; font-size: 12px; }
            .record-line { margin-bottom: 6px; text-align: justify; }

            .prescription-content { min-height: 100px; padding: 8px 0; border-top: 1px solid #ebedf0; margin-top: 8px; }
            .rp-title { font-size: 22px; font-weight: bold; font-family: "Times New Roman", Times, serif; margin-bottom: 12px; border-bottom: 1px solid #000; padding-bottom: 4px; display: inline-block; width: 100%; }
            .rp-list { display: flex; flex-direction: column; gap: 14px; margin-bottom: 15px; }
            .rp-item { padding-left: 8px; }
            .rp-name { display: flex; justify-content: space-between; font-weight: bold; font-size: 13px; }
            .rp-qty { font-weight: bold; font-size: 13px; margin-right: 15px;}
            .rp-usage { padding-left: 12px; color: #333; font-size: 12px; margin-top: 4px; }

            .tcm-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px 15px; border: 1px dashed #999; padding: 12px; background: #fafafa; margin-bottom: 8px; }
            .tcm-herb { display: flex; justify-content: space-between; font-size: 13px; align-items: center; border-bottom: 1px dashed #ddd; padding-bottom: 4px; }
            .tcm-dosage { font-weight: bold; font-size: 14px; }
            .tcm-usage { text-align: right; font-size: 13px; margin-top: 12px; padding-right: 12px; font-weight: bold; }

            .footer { margin-top: 40px; display: flex; justify-content: space-between; border-top: 2px solid #000; padding-top: 12px; font-size: 12px; }
            .sign-box { display: flex; align-items: center; gap: 5px; }
            .sign-line { width: 70px; border-bottom: 1px solid #000; display: inline-block; }
            .warning { text-align: center; font-size: 11px; color: #666; margin-top: 20px; }

            @media print {
              @page { margin: 15mm; }
              body { -webkit-print-color-adjust: exact; }
              .tcm-grid { background: transparent !important; border: 1px solid #999; }
            }
          </style>
        </head>
        <body>
          <div class="print-wrapper">
            <div class="header">
              <h1>医疗机构门诊处方/病历笺</h1>
              <h2>OUTPATIENT PRESCRIPTION & RECORD</h2>
            </div>

            <div class="info-bar">
              <div class="info-item">姓名：<span class="val">${patientName}</span></div>
              <div class="info-item">性别：<span class="val">${gender}</span></div>
              <div class="info-item">年龄：<span class="val">${age}</span></div>
              <div class="info-item">科别：<span class="val">${dept}</span></div>
              <div class="info-item">日期：<span class="val">${visitDateStr}</span></div>
              <div class="info-item" style="margin-right: 0; flex: 1; justify-content: flex-end;">门诊号：<span class="val">${registerId}</span></div>
            </div>

            ${
              medicalRecordHtml
                ? `
              <div class="section-title">门诊病历</div>
              <div class="record-content">
                ${medicalRecordHtml}
              </div>
            `
                : ''
            }

            ${
              wpHtml || tcmHtml
                ? `
              <div class="prescription-content">
                <div class="rp-title">Rp.</div>
                ${wpHtml}
                ${tcmHtml}
              </div>
            `
                : ''
            }

            ${adviceHtml}

            <div class="footer">
              <div class="sign-box">医师签名：<span style="font-family: 'Kaiti', serif; font-size: 15px; font-weight: bold;">${doctor}</span></div>
              <div class="sign-box">审核/调配：<span class="sign-line"></span></div>
              <div class="sign-box">打印时间：<span>${printTime}</span></div>
            </div>
            <div class="warning">（注：请谨遵医嘱用药，处方当日有效，逾期需重新开具）</div>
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

      // 同时保存到本地存储作为备份
      const storageKey = `medical_record_draft_${registerId}`
      const draftData = {
        medicalRecord: { ...medicalRecord.value },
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

      // 收集提交数据
      const submitData = enabledFields.value.reduce(
        (acc, field) => {
          const value = medicalRecord.value[field.key]
          if (value) {
            acc[field.key] = value
          }
          return acc
        },
        {} as Record<string, string>
      )

      // 诊断结果字段单独处理（enabledFields 中排除了 diagnosis）
      if (isDiagnosisEnabled.value && medicalRecord.value.diagnosis) {
        submitData.diagnosis = medicalRecord.value.diagnosis
      }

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
        planParts.push(`诊疗项目：${prescriptionServices.value.map(item => `${item.name} ×${item.quantity}次`).join('；')}`)
      }
      if (prescriptionList.value.some(item => prescriptionKind(item) === 'herbal')) {
        const regimen = herbalRegimen.value
        planParts.push(`中药用法：${regimen.form}，${regimen.processing ? '加工，' : ''}共${regimen.doses}剂，${regimen.usage}，1日1剂，${regimen.frequency}，每次${regimen.volume}ml`)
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
        prescription_editor: getPrescriptionEditorState()
        }
        await fetchUpdateVisitRecord(visitId, supplementData)
      } catch (error) {
        console.warn('更新就诊记录病历字段失败:', error)
      }

      // 提交处方到后端
      if (prescriptionList.value.length > 0) {
        const drugItems = prescriptionList.value
          .filter((item) => item.drugId)
          .map((item) => ({
            drug_id: item.drugId,
            spec: item.spec || '',
            dosage: parseFloat(item.dosage || '0') || 0,
            unit: item.isSplitSale ? item.minPackUnit : item.unit || '盒',
            frequency: prescriptionKind(item) === 'herbal' ? herbalRegimen.value.frequency : item.frequency || '每日一次',
            course: prescriptionKind(item) === 'herbal' ? herbalRegimen.value.doses : item.days || 3,
            quantity: item.quantity || 1,
            is_split_sale: item.isSplitSale || false
          }))

        if (drugItems.length > 0) {
          try {
            await fetchAddPrescription({
              visit_id: visitId,
              drug_items: drugItems,
              ...(doctorPriceEdit.value && prescriptionAmountOverride.value !== undefined ? { amount: prescriptionAmountOverride.value } : {})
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
        const fee = await fetchAddFee({ patient_id: getPatientId(activePatient), visit_id: visitId, service_item_id: item.id, type: item.type, amount: Number(item.price) * item.quantity }) as { id: number }
        item.feeId = fee.id
        const registerId = activePatient.registerId || activePatient.register_id
        if (registerId) {
          const key = `medical_record_draft_${registerId}`
          const draft = JSON.parse(localStorage.getItem(key) || '{}')
          localStorage.setItem(key, JSON.stringify({ ...draft, prescriptionServices: prescriptionServices.value }))
        }
      }

      await fetchUpdateVisitRecord(visitId, { prescription_editor: getPrescriptionEditorState() })

      // 调用完成就诊接口
      await fetchCompleteVisit(visitId)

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
      chief_complaint: medicalRecord.value.chiefComplaint || '',
      present_illness: medicalRecord.value.presentIllness || '',
      past_history: medicalRecord.value.pastHistory || '',
      allergy_history: medicalRecord.value.allergyHistory || '',
      physical_exam: peText || medicalRecord.value.physicalExamination || '',
      tcm_diagnosis: tcmParts.join('\n') || '',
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
        const isTcmHerb = matchedDrug.category?.name === '中草药'
        const defaultUnit = isTcmHerb ? 'g' : matchedDrug.unit || '盒'

        prescriptionList.value.push({
          drugId: matchedDrug.id,
          name: matchedDrug.name,
          spec: matchedDrug.spec || matchedDrug.specification || item.spec || '',
          quantity: isTcmHerb ? 10 : 1,
          unit: defaultUnit,
          originalUnit: defaultUnit,
          usage: item.usage || matchedDrug.usage || '',
          dosage: matchedDrug.dosage || '',
          frequency: item.frequency || matchedDrug.frequency || '',
          days: item.days || 3,
          price: parseFloat(matchedDrug.sell_price) || 0,
          categoryName: matchedDrug.category?.name || item.categoryName || '',
          allowSplitSale: matchedDrug.allow_split_sale === 1,
          splitPrice: parseFloat(matchedDrug.split_price) || 0,
          minPackQty: matchedDrug.min_pack_qty || 1,
          minPackUnit: matchedDrug.min_pack_unit || '片',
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

  // 添加中药处方（从中医 AI 建议）
  const addTcmPrescriptionItems = (data: any) => {
    if (!data?.herbs) return
    // 存储结构化数据用于 TCM 专属 UI
    tcmPrescriptionData.value = {
      formulaName: data.formulaName || '',
      herbs: (data.herbs || []).map((h: any) => ({
        name: h.name || '',
        dosage: h.dosage || '',
        effect: h.effect || '',
        role: h.role || ''
      })),
      decoction: data.decoction || '',
      course: data.course || ''
    }
    // 同时写入 prescriptionList 以便提交时使用
    data.herbs.forEach((herb: any) => {
      const drugName = herb.name || ''
      if (!drugName) return
      const exists = prescriptionList.value.some((p) => p.name === drugName)
      if (!exists) {
        prescriptionList.value.push({
          name: drugName,
          spec: herb.dosage || '',
          quantity: parseInt(herb.dosage) || 10,
          unit: 'g',
          usage: `${herb.role || ''} ${herb.effect || ''}`.trim(),
          frequency: '',
          days: 3,
          price: 0,
          categoryName: '中草药'
        })
      }
    })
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

  // 填充医嘱（从 AI 建议）
  const fillAdvice = (advice: any) => {
    setAdviceRecord(advice)
  }

  // 暴露方法给父组件
  defineExpose({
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
  .medical-record-container {
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
    overflow: hidden;
    padding: 0 16px;

    .medical-cards-wrapper {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 16px;
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: rgba(100, 116, 139, 0.28) transparent;

      &::-webkit-scrollbar {
        width: 6px;
      }

      &::-webkit-scrollbar-track {
        background: transparent;
      }

      &::-webkit-scrollbar-thumb {
        background-color: rgba(100, 116, 139, 0.24);
        border-radius: 999px;

        &:hover {
          background-color: rgba(100, 116, 139, 0.38);
        }
      }

      .medical-record-card,
      .prescription-card,
      .advice-card {
        flex-shrink: 0;

        .card-header {
          padding: 16px 20px;
          border-bottom: 1px solid var(--el-border-color);
          display: flex;
          justify-content: space-between;
          align-items: center;

          .card-title {
            font-size: 16px;
            font-weight: 600;
          }

          .header-actions {
            display: flex;
            gap: 8px;

            .medical-settings-btn {
              .art-svg-icon {
                font-size: 18px;
              }
            }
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
            border-bottom: 1px solid var(--el-border-color);
            min-height: 48px;

            &:last-child {
              border-bottom: none;
            }

            // 过敏史高亮样式（仅当有数据时）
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
              background-color: var(--el-fill-color-light);
              border-right: 1px solid var(--el-border-color);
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
              border-radius: 4px;
              transition:
                background-color 0.18s ease,
                box-shadow 0.18s ease;

              &:hover {
                background-color: var(--el-color-primary-light-9);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              &:focus-within {
                background-color: var(--el-bg-color);
                box-shadow:
                  0 0 0 1px var(--el-color-primary) inset,
                  0 0 0 3px rgba(64, 158, 255, 0.16);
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

              &.tcm-single-content {
                position: relative;
                display: flex;
                align-items: center;
                gap: 12px;
                min-height: 48px;
                padding: 8px 0 8px 20px;
                background-color: transparent;
              }

              &.tcm-diagnosis-content {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 96px minmax(0, 1fr);
                align-items: stretch;
                gap: 0;
                padding: 0;

                &:hover,
                &:focus-within {
                  background-color: transparent;
                }
              }
            }

            .tcm-inspection-row,
            .tcm-diagnosis-row {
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

            .tcm-inline-field {
              min-width: 0;
              border-radius: 4px;
              background-color: var(--el-bg-color);
              box-shadow: 0 0 0 1px var(--el-border-color-lighter) inset;
              transition:
                background-color 0.18s ease,
                box-shadow 0.18s ease;

              &:hover {
                background-color: var(--el-color-primary-light-9);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              &:focus-within {
                background-color: var(--el-bg-color);
                box-shadow:
                  0 0 0 1px var(--el-color-primary) inset,
                  0 0 0 3px rgba(64, 158, 255, 0.16);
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

            .tcm-inline-field {
              display: flex;
              align-items: center;
              padding: 8px 20px;
            }

            .tcm-inline-label {
              display: flex;
              align-items: center;
              justify-content: center;
              min-height: 48px;
              padding: 8px 16px;
              border-right: 1px solid var(--el-border-color);
              border-left: 1px solid var(--el-border-color);
              background-color: var(--el-fill-color-light);
              color: var(--el-text-color-primary);
              font-size: 14px;
              font-weight: 500;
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
            border-bottom: 1px solid var(--el-border-color);
            min-height: 48px;

            &:last-child {
              border-bottom: none;
            }

            .row-label {
              width: 120px;
              padding: 12px 20px;
              background-color: var(--el-fill-color-light);
              border-right: 1px solid var(--el-border-color);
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
              border-radius: 4px;
              transition:
                background-color 0.18s ease,
                box-shadow 0.18s ease;

              &:hover {
                background-color: var(--el-color-primary-light-9);
                box-shadow: 0 0 0 1px var(--el-color-primary) inset;
              }

              &:focus-within {
                background-color: var(--el-bg-color);
                box-shadow:
                  0 0 0 1px var(--el-color-primary) inset,
                  0 0 0 3px rgba(64, 158, 255, 0.16);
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

    .bottom-actions {
      background: var(--el-bg-color);
      border-radius: 8px;
      padding: 16px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
      flex-shrink: 0;

      .action-buttons {
        display: flex;
        gap: 12px;
      }

      .total-amount {
        display: flex;
        align-items: center;
        gap: 20px;

        .amount-detail {
          display: flex;
          align-items: center;
          gap: 4px;
          font-size: 14px;

          .label {
            color: var(--el-text-color-secondary);
          }

          .value {
            color: var(--el-text-color-primary);
            font-weight: 500;
          }
        }

        .amount-total {
          display: flex;
          align-items: center;
          gap: 4px;
          padding-left: 20px;
          border-left: 1px solid var(--el-border-color);

          .label {
            font-size: 15px;
            color: var(--el-text-color-primary);
            font-weight: 500;
          }

          .value {
            font-size: 18px;
            color: var(--el-color-primary);
            font-weight: 600;
          }
        }
      }
    }
  }

  // 手机端响应式样式 - 减少边距
  @media (max-width: 768px) {
    .medical-record-container {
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
          padding: 12px;
        }

        .card-content {
          padding: 0;
        }
      }

      .medical-record-card {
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

            // 体格检查行
            &.pe-row-container .row-content {
              padding: 8px 12px;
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

    .bottom-actions {
      padding: 12px;
      flex-direction: column;
      gap: 12px;

      .total-amount {
        width: 100%;
        flex-wrap: wrap;
        gap: 12px;

        .amount-total {
          width: 100%;
          padding-left: 0;
          border-left: none;
          border-top: 1px solid var(--el-border-color);
          padding-top: 12px;
          justify-content: space-between;
        }
      }

      .action-buttons {
        width: 100%;
        justify-content: center;
      }
    }
  }

  // 病历设置 Popover 样式
  .medical-record-settings-popover {
    .popover-header {
      padding-bottom: 12px;
      border-bottom: 1px solid var(--el-border-color-lighter);
      margin-bottom: 12px;

      .header-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--el-text-color-primary);
      }
    }

    .popover-section {
      .section-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--el-text-color-secondary);
        margin-bottom: 8px;
      }

      .template-options {
        :deep(.el-radio-group) {
          display: flex;
          gap: 12px;

          .el-radio {
            margin-right: 0;

            .el-radio__label {
              font-size: 13px;
            }
          }
        }
      }

      .field-checkboxes-all {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px 12px;

        :deep(.el-checkbox) {
          margin-right: 0;

          .el-checkbox__label {
            font-size: 12px;
          }
        }
      }
    }

    .popover-footer {
      display: flex;
      justify-content: center;
      padding-top: 8px;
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
      overflow-y: auto;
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

  // 快捷词条浮动面板
  .quick-terms-floating-panel {
    position: fixed; // 改为fixed定位，不受滚动影响
    z-index: 9999;
    overflow: hidden auto;
    width: min(100%, calc(100vw - 32px));
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color);
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    overflow-y: auto;

    &.tcm-terms-panel {
      width: min(100%, calc(100vw - 32px));

      .quick-terms-content {
        padding: 10px 14px;
      }
    }

    .quick-terms-content {
      padding: 10px 14px;

      .term-group {
        display: grid;
        grid-template-columns: 64px minmax(0, 1fr);
        align-items: start;
        gap: 10px;
        margin-bottom: 6px;
        padding-bottom: 6px;
        border-bottom: 1px dashed var(--el-border-color-lighter);

        &:last-child {
          margin-bottom: 0;
          border-bottom: none;
        }

        .group-label {
          margin-bottom: 0;
          padding-bottom: 0;
          border-bottom: none;
          color: var(--el-text-color-primary);
          font-size: 13px;
          font-weight: 600;
          line-height: 22px;
        }

        .term-items {
          display: flex;
          flex-wrap: wrap;
          gap: 3px 14px;

          .term-item {
            display: inline-block;
            padding: 0;
            background-color: transparent;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            line-height: 22px;
            color: var(--el-text-color-regular);
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;

            &:hover {
              background-color: transparent;
              color: var(--el-color-primary);
            }

            &:active {
              transform: none;
            }
          }
        }
      }
    }

    .quick-terms-empty {
      padding: 16px;
      text-align: center;
      color: var(--el-text-color-secondary);
      font-size: 13px;
    }

    // 滚动条样式
    &::-webkit-scrollbar {
      width: 6px;
    }

    &::-webkit-scrollbar-track {
      background: transparent;
    }

    &::-webkit-scrollbar-thumb {
      background-color: rgba(100, 116, 139, 0.24);
      border-radius: 999px;

      &:hover {
        background-color: rgba(100, 116, 139, 0.38);
      }
    }
  }

  .physical-exam-terms-panel {
    position: fixed;
    z-index: 9999;
    overflow: hidden;
    min-width: 560px;
    max-width: min(760px, calc(100vw - 32px));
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
      color: var(--el-text-color-regular);
      font-size: 13px;
      cursor: pointer;

      &.active {
        border-bottom-color: var(--el-color-primary);
        color: var(--el-color-primary);
        font-weight: 600;
      }
    }

    .pe-term-content {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(56px, max-content));
      justify-content: start;
      gap: 6px 18px;
      min-height: 56px;
      max-height: 118px;
      padding: 12px 18px;
      overflow-y: auto;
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
      justify-content: center;
      position: relative;
      height: 32px;
      border-top: 1px solid var(--el-border-color-lighter);
      background: var(--el-fill-color);
    }

    .pe-smart-tip {
      position: absolute;
      left: 14px;
      color: var(--el-text-color-placeholder);
      font-size: 12px;
    }

    @media (max-width: 900px) {
      min-width: calc(100vw - 32px);

      .pe-term-tabs {
        gap: 12px;
        overflow-x: auto;
      }

      .pe-term-content {
        grid-template-columns: repeat(auto-fill, minmax(56px, max-content));
      }
    }
  }

  .add-patient-popover {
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

    .add-patient-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
      color: var(--el-text-color-primary);
      font-size: 15px;
      font-weight: 600;
    }

    .add-patient-actions {
      display: flex;
      gap: 6px;

      .el-button {
        height: 24px;
        padding: 0 10px;
      }
    }

    .add-patient-form {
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

  :global(.add-patient-popper) {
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

  :global(.quick-mobile-popover .panel-action-row) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-action-btn) {
    width: 100%;
    margin: 0;
  }

  :global(.quick-mobile-popover .panel-action-btn > span) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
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
    overflow-y: auto;
  }

  :global(.patient-info-popover .pi-container) {
    min-height: 60px;
  }

  :global(.patient-info-popover .pi-stats) {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 16px;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  :global(.patient-info-popover .pi-required-summary) {
    flex-shrink: 0;
    color: var(--el-color-danger);
    font-size: 12px;
    font-weight: 500;
  }

  :global(.patient-info-popover .pi-divider) {
    height: 1px;
    background: var(--el-border-color-lighter);
    margin: 0;
  }

  :global(.patient-info-popover .pi-section-header) {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px 6px;
    font-weight: 600;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  :global(.patient-info-popover .pi-action-btn) {
    border: none;
    background: none;
    color: var(--el-color-primary);
    font-size: 13px;
    cursor: pointer;
    padding: 0;
  }

  :global(.patient-info-popover .pi-grid) {
    display: grid;
    grid-template-columns: 1fr 1fr;
    padding: 0 16px 12px;
    gap: 0;
  }

  :global(.patient-info-popover .pi-row) {
    display: flex;
    gap: 4px;
    padding: 3px 0;
    font-size: 13px;
    align-items: baseline;
  }

  :global(.patient-info-popover .pi-missing) {
    color: var(--el-color-danger);
  }

  :global(.patient-info-popover .pi-full) {
    grid-column: 1 / -1;
  }

  :global(.patient-info-popover .pi-label) {
    color: var(--el-text-color-secondary);
    min-width: 48px;
    flex-shrink: 0;
  }

  :global(.patient-info-popover .pi-required) {
    color: var(--el-color-danger);
    margin-left: 1px;
  }

  :global(.patient-info-popover .pi-val) {
    color: var(--el-text-color-primary);
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  :global(.patient-info-popover .pi-val.empty) {
    color: var(--el-text-color-placeholder);
  }

  :global(.patient-info-popover .pi-missing .pi-val.empty) {
    color: var(--el-color-danger);
  }
</style>
