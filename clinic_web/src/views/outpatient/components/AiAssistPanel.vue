<template>
  <div class="ai-assist-panel">
    <div class="panel-header">
      <div class="header-left">
        <img class="ai-logo" :src="baichuanLogo" alt="百川智能 BAICHUAN AI" />
        <ElTag
          size="small"
          :type="errorMsg ? 'danger' : loading ? 'primary' : completed ? 'success' : 'info'"
          >{{ statusLabel }}</ElTag
        >
      </div>
      <div class="header-info">
        <span class="title">{{ $t('menus.outpatient.aiAssist.title') }}</span>
        <span class="model-selector">Baichuan-M3-Plus</span>
      </div>
    </div>
    <ElScrollbar
      ref="contentRef"
      class="content-container app-scrollbar"
      view-style="display: block"
    >
      <div class="context-section">
        <div class="context-heading"
          ><span>本次分析资料</span
          ><span
            >{{ contextChecks.filter((item) => item.passed).length }}/{{
              contextChecks.length
            }}</span
          ></div
        >
        <div class="context-checks">
          <div
            v-for="item in contextChecks"
            :key="item.label"
            class="context-check"
            :class="{ passed: item.passed }"
          >
            <ArtSvgIcon
              :icon="item.passed ? 'ri:checkbox-circle-fill' : 'ri:checkbox-blank-circle-line'"
            />
            <span>{{ item.label }}</span>
          </div>
        </div>
        <p v-if="!canGenerate">{{
          patientId ? '填写主诉或现病史后即可分析' : '请先选择就诊患者'
        }}</p>
        <p v-else-if="contextChecks.some((item) => !item.passed)"
          >补充病史和检查，有助于提高建议质量</p
        >
      </div>
      <!-- 中医模式配置区域 -->
      <div v-if="isTcmMode" class="tcm-config-section">
        <!-- 数据完整度检查 -->
        <div class="completeness-checks">
          <div
            v-for="(check, idx) in completenessChecks"
            :key="idx"
            class="check-item"
            :class="{ passed: check.passed }"
          >
            <span class="check-label">{{ check.label }}</span>
            <ArtSvgIcon
              :icon="check.passed ? 'ri:checkbox-circle-fill' : 'ri:checkbox-blank-circle-line'"
              class="check-icon"
            />
          </div>
        </div>

        <!-- 中医流派选择 -->
        <div class="tcm-config-row">
          <span class="config-label">{{ $t('menus.outpatient.aiAssist.tcm.modelLabel') }}</span>
          <ElSelect
            v-model="tcmSchool"
            size="small"
            style="flex: 1"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption
              v-for="opt in tcmSchoolOptions"
              :key="opt.value"
              :label="`${$t('menus.outpatient.aiAssist.tcm.modelPrefix')}${opt.label}`"
              :value="opt.value"
            />
          </ElSelect>
        </div>

        <!-- 治疗方式多选 -->
        <div class="tcm-config-row">
          <span class="config-label">{{ $t('menus.outpatient.aiAssist.tcm.treatmentLabel') }}</span>
          <div class="treatment-tags">
            <ElCheckboxGroup v-model="treatmentMethods" size="small">
              <ElCheckbox
                v-for="opt in treatmentMethodOptions"
                :key="opt.value"
                :value="opt.value"
                :label="opt.label"
              />
            </ElCheckboxGroup>
          </div>
        </div>

        <!-- 药味数量选择（仅当选择了中药时显示） -->
        <div v-if="hasHerbsTreatment" class="tcm-config-row">
          <span class="config-label">{{ $t('menus.outpatient.aiAssist.tcm.herbCountLabel') }}</span>
          <ElSelect
            v-model="herbCountRange"
            size="small"
            style="flex: 1"
            :suffix-icon="OutpatientDropdownArrow"
          >
            <ElOption
              v-for="opt in herbCountOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            />
          </ElSelect>
        </div>
      </div>

      <div v-if="!hasContent && !loading && !errorMsg" class="welcome-section">
        <div class="welcome-icon">
          <ArtSvgIcon icon="ri:brain-line" />
        </div>
        <h3>{{ $t('menus.outpatient.aiAssist.welcomeTitle') }}</h3>
        <p>结合本次病历，提供问诊、诊断、检查与用药建议</p>
        <div class="welcome-features"
          ><span>专业分析</span><span>实时生成</span><span>医生确认后采纳</span></div
        >
      </div>
      <!-- 思考过程 -->
      <div v-if="thinkingContent" class="thinking-section">
        <div class="thinking-header" @click="!isStreaming && (showThinking = !showThinking)">
          <ArtSvgIcon icon="ri:lightbulb-line" :class="{ pulse: isStreaming }" />
          <span>{{
            isStreaming
              ? $t('menus.outpatient.aiAssist.thinkingInProgress')
              : $t('menus.outpatient.aiAssist.thinkingProcess')
          }}</span>
          <ArtSvgIcon
            v-if="!isStreaming"
            :icon="showThinking ? 'ri:arrow-up-s-line' : 'ri:arrow-down-s-line'"
            class="toggle-icon"
          />
        </div>
        <ElScrollbar
          ref="thinkingRef"
          class="thinking-content app-scrollbar"
          :class="{ collapsed: !showThinking && !isStreaming }"
          view-style="display: block"
          :max-height="showThinking || isStreaming ? '400px' : '60px'"
        >
          <pre>{{ thinkingContent }}</pre>
        </ElScrollbar>
      </div>
      <!-- 问诊补充建议 -->
      <div
        v-if="resultData && resultData.inquirySuggestions.length"
        class="result-section inquiry-section"
      >
        <div class="section-header">
          <div class="section-title">
            <ArtSvgIcon icon="ri:questionnaire-line" />
            <span>{{ $t('menus.outpatient.aiAssist.inquirySuggestion') }}</span>
          </div>
        </div>
        <div class="section-content">
          <div v-for="(item, idx) in resultData.inquirySuggestions" :key="idx" class="inquiry-item">
            <span class="inquiry-index">{{ idx + 1 }}.</span>
            <span>{{ item }}</span>
          </div>
        </div>
      </div>
      <!-- 诊断建议 -->
      <div v-if="resultData && resultData.diagnosis.length" class="result-section diagnosis">
        <div class="section-header">
          <div class="section-title">
            <ArtSvgIcon icon="ri:stethoscope-line" />
            <span>{{ $t('menus.outpatient.aiAssist.diagnosisSuggestion') }}</span>
          </div>
          <ElButton
            type="primary"
            size="small"
            plain
            :disabled="!canAdopt"
            @click="handleAdopt('diagnosis')"
            >{{ $t('menus.outpatient.aiAssist.adoptAll') }}</ElButton
          >
        </div>
        <div class="section-content">
          <div v-for="(item, idx) in resultData.diagnosis" :key="idx" class="diagnosis-item">
            <div class="diagnosis-detail">
              <span class="item-name">{{ item.name || '-' }}</span>
              <p v-if="item.basis" class="clinical-reason">{{ item.basis }}</p>
            </div>
            <div class="item-right">
              <ElTag :type="getProbabilityType(item.probability)" size="small">{{
                item.probability
              }}</ElTag>
              <ElButton
                type="primary"
                size="small"
                text
                :disabled="!canAdopt"
                @click="handleAdoptSingleDiagnosis(idx)"
                >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
              >
            </div>
          </div>
        </div>
      </div>
      <div v-if="resultData?.examination.length" class="result-section">
        <div class="section-header">
          <div class="section-title"
            ><ArtSvgIcon icon="ri:test-tube-line" /><span>检查建议</span></div
          >
        </div>
        <div class="section-content">
          <div v-for="(item, idx) in resultData.examination" :key="idx" class="examination-item">
            <div class="examination-heading"
              ><span>{{ item.name }}</span
              ><ElTag :type="item.priority === '必要' ? 'warning' : 'info'" size="small">{{
                item.priority
              }}</ElTag></div
            >
            <p v-if="item.reason" class="clinical-reason">{{ item.reason }}</p>
          </div>
        </div>
      </div>
      <!-- 用药建议 - 包含依据、风险、抗生素评估 -->
      <template v-if="resultData && resultData.prescriptions.length">
        <div
          v-for="(group, gIdx) in resultData.prescriptions"
          :key="gIdx"
          class="result-section prescription-group"
        >
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:medicine-bottle-line" />
              <span>{{ $t('menus.outpatient.aiAssist.prescriptionSuggestion') }}</span>
              <ElTag type="primary" size="small" class="group-tag">{{ group.title }}</ElTag>
            </div>
            <ElButton
              type="primary"
              size="small"
              plain
              :disabled="!canAdopt"
              @click="handleAdopt('prescription', gIdx)"
              >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
            >
          </div>
          <div class="section-content">
            <div v-for="(item, idx) in group.drugs" :key="idx" class="drug-item">
              <div class="drug-header">
                <span class="drug-name">{{ item.name || '-' }}</span>
                <ElTag v-if="item.target" size="small" type="success"
                  >{{ $t('menus.outpatient.aiAssist.targetFor') }}{{ item.target }}</ElTag
                >
              </div>
              <span class="drug-usage">{{ item.usage || '-' }}</span>
              <div v-if="item.sideEffects" class="drug-side-effects-wrapper">
                <div class="side-effects-toggle" @click="toggleExpand(`se-${gIdx}-${idx}`)">
                  <ArtSvgIcon icon="ri:error-warning-line" class="side-effects-icon" />
                  <span class="toggle-text">{{ $t('menus.outpatient.aiAssist.sideEffects') }}</span>
                  <ArtSvgIcon
                    :icon="
                      isExpanded(`se-${gIdx}-${idx}`)
                        ? 'ri:arrow-up-s-line'
                        : 'ri:arrow-down-s-line'
                    "
                    class="toggle-arrow"
                  />
                </div>
                <div v-show="isExpanded(`se-${gIdx}-${idx}`)" class="side-effects-content">
                  {{ item.sideEffects }}
                </div>
              </div>
            </div>
            <!-- 用药依据与说明 -->
            <div v-if="group.rationale?.length" class="drug-sub-section drug-rationale">
              <div class="sub-section-header" @click="toggleExpand(`rationale-${gIdx}`)">
                <ArtSvgIcon icon="ri:book-open-line" />
                <span>{{ $t('menus.outpatient.aiAssist.rationale') }}</span>
                <ArtSvgIcon
                  :icon="
                    isExpanded(`rationale-${gIdx}`) ? 'ri:arrow-up-s-line' : 'ri:arrow-down-s-line'
                  "
                  class="toggle-arrow"
                />
              </div>
              <div v-show="isExpanded(`rationale-${gIdx}`)" class="sub-section-content">
                <div v-for="(r, rIdx) in group.rationale" :key="rIdx" class="sub-item">{{ r }}</div>
              </div>
            </div>
            <!-- 风险提示与注意事项 -->
            <div v-if="group.risks?.length" class="drug-sub-section drug-risks">
              <div class="sub-section-header" @click="toggleExpand(`risks-${gIdx}`)">
                <ArtSvgIcon icon="ri:error-warning-line" />
                <span>{{ $t('menus.outpatient.aiAssist.risks') }}</span>
                <ArtSvgIcon
                  :icon="
                    isExpanded(`risks-${gIdx}`) ? 'ri:arrow-up-s-line' : 'ri:arrow-down-s-line'
                  "
                  class="toggle-arrow"
                />
              </div>
              <div v-show="isExpanded(`risks-${gIdx}`)" class="sub-section-content">
                <div v-for="(risk, rIdx) in group.risks" :key="rIdx" class="risk-item">
                  <ArtSvgIcon icon="ri:alert-line" />{{ risk }}
                </div>
              </div>
            </div>
            <!-- 抗生素使用评估 -->
            <div v-if="group.antibioticAssessment?.length" class="drug-sub-section drug-antibiotic">
              <div class="sub-section-header" @click="toggleExpand(`antibiotic-${gIdx}`)">
                <ArtSvgIcon icon="ri:capsule-line" />
                <span>{{ $t('menus.outpatient.aiAssist.antibioticAssessment') }}</span>
                <ArtSvgIcon
                  :icon="
                    isExpanded(`antibiotic-${gIdx}`) ? 'ri:arrow-up-s-line' : 'ri:arrow-down-s-line'
                  "
                  class="toggle-arrow"
                />
              </div>
              <div v-show="isExpanded(`antibiotic-${gIdx}`)" class="sub-section-content">
                <div
                  v-for="(ab, aIdx) in group.antibioticAssessment"
                  :key="aIdx"
                  class="antibiotic-item"
                >
                  <ArtSvgIcon icon="ri:information-line" />{{ ab }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
      <!-- 医嘱建议 -->
      <div
        v-if="resultData && Object.values(resultData.advice).some(Boolean)"
        class="result-section"
      >
        <div class="section-header">
          <div class="section-title">
            <ArtSvgIcon icon="ri:file-list-3-line" />
            <span>{{ $t('menus.outpatient.aiAssist.adviceSuggestion') }}</span>
          </div>
          <ElButton
            type="primary"
            size="small"
            plain
            :disabled="!canAdopt"
            @click="handleAdopt('advice')"
            >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
          >
        </div>
        <div class="section-content advice-content">
          <div v-if="resultData.advice.medication" class="advice-item">
            <span class="advice-label">{{ $t('menus.outpatient.aiAssist.medicationGuide') }}</span
            >{{ resultData.advice.medication }}
          </div>
          <div v-if="resultData.advice.lifestyle" class="advice-item">
            <span class="advice-label">{{ $t('menus.outpatient.aiAssist.lifestyleAdvice') }}</span
            >{{ resultData.advice.lifestyle }}
          </div>
          <div v-if="resultData.advice.diet" class="advice-item">
            <span class="advice-label">{{ $t('menus.outpatient.aiAssist.dietAdvice') }}</span
            >{{ resultData.advice.diet }}
          </div>
          <div v-if="resultData.advice.followUp" class="advice-item">
            <span class="advice-label">{{ $t('menus.outpatient.aiAssist.followUpAdvice') }}</span
            >{{ resultData.advice.followUp }}
          </div>
          <div v-if="resultData.advice.healthManagement" class="advice-item">
            <span class="advice-label">{{ $t('menus.outpatient.aiAssist.healthManagement') }}</span
            >{{ resultData.advice.healthManagement }}
          </div>
        </div>
      </div>
      <!-- 中医模式结果展示 -->
      <template v-if="isTcmMode && tcmResultData">
        <!-- 诊断结果 -->
        <div
          v-if="tcmResultData.diagnosis.tcmName || tcmResultData.diagnosis.westernName"
          class="result-section tcm-section"
        >
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:stethoscope-line" />
              <span>诊断结果</span>
            </div>
            <ElButton
              type="primary"
              size="small"
              plain
              :disabled="!canAdopt"
              @click="handleAdoptTcmDiagnosis"
              >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
            >
          </div>
          <div class="section-content tcm-syndrome-content">
            <div v-if="tcmResultData.diagnosis.tcmName" class="tcm-field">
              <span class="tcm-field-label">中医病名：</span>
              <span>{{ tcmResultData.diagnosis.tcmName }}</span>
            </div>
            <div v-if="tcmResultData.diagnosis.westernName" class="tcm-field">
              <span class="tcm-field-label">西医诊断：</span>
              <span>{{ tcmResultData.diagnosis.westernName }}</span>
            </div>
            <div v-if="tcmResultData.diagnosis.icdCode" class="tcm-field">
              <span class="tcm-field-label">ICD-10编码</span>
              <ElTag size="small" type="info">{{ tcmResultData.diagnosis.icdCode }}</ElTag>
            </div>
            <div
              v-for="(item, idx) in tcmResultData.diagnosis.items"
              :key="idx"
              class="tcm-field item-row"
            >
              <span class="tcm-field-item">{{ item }}</span>
            </div>
          </div>
        </div>

        <!-- 辨证分析 -->
        <div class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:mental-health-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.syndromeAnalysis') }}</span>
            </div>
            <ElButton
              type="primary"
              size="small"
              plain
              :disabled="!canAdopt"
              @click="handleAdoptTcmSyndrome"
              >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
            >
          </div>
          <div class="section-content tcm-syndrome-content">
            <div v-if="tcmResultData.syndromeAnalysis.pathogenesis" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.pathogenesis')
              }}</span>
              <span>{{ tcmResultData.syndromeAnalysis.pathogenesis }}</span>
            </div>
            <div v-if="tcmResultData.syndromeAnalysis.syndromeType" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.syndromeType')
              }}</span>
              <span>{{ tcmResultData.syndromeAnalysis.syndromeType }}</span>
            </div>
            <div v-if="tcmResultData.syndromeAnalysis.treatmentPrinciple" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.treatmentPrinciple')
              }}</span>
              <span>{{ tcmResultData.syndromeAnalysis.treatmentPrinciple }}</span>
            </div>
            <div v-if="tcmResultData.syndromeAnalysis.westernDiagnosis" class="tcm-field">
              <span class="tcm-field-label">西医诊断</span>
              <ElTag size="small" type="success">{{
                tcmResultData.syndromeAnalysis.westernDiagnosis
              }}</ElTag>
            </div>
            <div
              v-for="(item, idx) in tcmResultData.syndromeAnalysis.items"
              :key="idx"
              class="tcm-field item-row"
            >
              <span class="tcm-field-item">{{ item }}</span>
            </div>
          </div>
        </div>

        <!-- 中药处方 -->
        <div v-if="tcmResultData.herbPrescription" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <div class="title-content">
                <ArtSvgIcon icon="ri:medicine-bottle-line" />
                <span>{{ $t('menus.outpatient.aiAssist.tcm.result.herbPrescription') }}</span>
              </div>
              <ElTag
                v-if="tcmResultData.herbPrescription.formulaName"
                type="primary"
                size="small"
                class="group-tag formula-name-tag"
              >
                {{ tcmResultData.herbPrescription.formulaName }}
              </ElTag>
            </div>
            <ElButton
              type="primary"
              size="small"
              plain
              :disabled="!canAdopt"
              @click="handleAdoptTcmPrescription"
              >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
            >
          </div>
          <div class="section-content">
            <div class="tcm-herb-grid">
              <div
                v-for="(herb, idx) in tcmResultData.herbPrescription.herbs"
                :key="idx"
                class="tcm-herb-card"
              >
                <div class="herb-card-top">
                  <ElTag
                    :type="(herbRoleColorMap[herb.role] || 'info') as any"
                    size="small"
                    class="herb-role-tag"
                    >{{ herb.role }}</ElTag
                  >
                  <span class="herb-name">{{ herb.name }}</span>
                  <span v-if="herb.dosage" class="herb-dosage">{{ herb.dosage }}</span>
                </div>
                <div v-if="herb.effect" class="herb-card-effect">{{ herb.effect }}</div>
              </div>
            </div>
            <div
              v-if="tcmResultData.herbPrescription.decoction"
              class="tcm-field"
              style="margin-top: 8px"
            >
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.decoction')
              }}</span>
              <span>{{ tcmResultData.herbPrescription.decoction }}</span>
            </div>
            <div v-if="tcmResultData.herbPrescription.course" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.course')
              }}</span>
              <span>{{ tcmResultData.herbPrescription.course }}</span>
            </div>
          </div>
        </div>

        <!-- 配伍禁忌 -->
        <div v-if="tcmResultData.contraindications" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:error-warning-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.contraindications') }}</span>
            </div>
          </div>
          <div class="section-content">
            <ElAlert
              v-if="!tcmResultData.contraindications.hasContraindication"
              :title="$t('menus.outpatient.aiAssist.tcm.result.noContraindication')"
              type="success"
              :closable="false"
              show-icon
            />
            <template v-else>
              <ElAlert
                :title="$t('menus.outpatient.aiAssist.tcm.result.hasContraindiction')"
                type="warning"
                :closable="false"
                show-icon
              />
              <div
                v-for="(item, idx) in tcmResultData.contraindications.items"
                :key="idx"
                class="contraindication-item"
              >
                <ArtSvgIcon icon="ri:alert-line" class="contra-icon" />
                <span>{{ item.pair }}</span>
                <span v-if="item.reason" class="contra-reason">{{ item.reason }}</span>
              </div>
            </template>
          </div>
        </div>

        <!-- 针灸方案 -->
        <div v-if="tcmResultData.acupuncturePlan" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:focus-3-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.acupuncturePlan') }}</span>
            </div>
          </div>
          <div class="section-content">
            <div
              v-for="(pt, idx) in tcmResultData.acupuncturePlan.points"
              :key="idx"
              class="acupoint-item"
            >
              <span class="acupoint-index">{{ idx + 1 }}.</span>
              <span class="acupoint-name">{{ pt.name }}</span>
              <span v-if="pt.location" class="acupoint-detail">{{ pt.location }}</span>
              <span v-if="pt.method" class="acupoint-detail">{{ pt.method }}</span>
              <ElTag v-if="pt.reinforceReduce" size="small">{{ pt.reinforceReduce }}</ElTag>
              <span v-if="pt.retentionTime" class="acupoint-detail">{{ pt.retentionTime }}</span>
            </div>
            <div
              v-if="tcmResultData.acupuncturePlan.frequency"
              class="tcm-field"
              style="margin-top: 8px"
            >
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.frequency')
              }}</span>
              <span>{{ tcmResultData.acupuncturePlan.frequency }}</span>
            </div>
          </div>
        </div>

        <!-- 艾灸方案 -->
        <div v-if="tcmResultData.moxibustionPlan" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:fire-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.moxibustionPlan') }}</span>
            </div>
          </div>
          <div class="section-content tcm-plan-content">
            <div v-if="tcmResultData.moxibustionPlan.points" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.points')
              }}</span>
              <span>{{ tcmResultData.moxibustionPlan.points }}</span>
            </div>
            <div v-if="tcmResultData.moxibustionPlan.method" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.moxMethod')
              }}</span>
              <span>{{ tcmResultData.moxibustionPlan.method }}</span>
            </div>
            <div v-if="tcmResultData.moxibustionPlan.duration" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.duration')
              }}</span>
              <span>{{ tcmResultData.moxibustionPlan.duration }}</span>
            </div>
            <div v-if="tcmResultData.moxibustionPlan.course" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.course')
              }}</span>
              <span>{{ tcmResultData.moxibustionPlan.course }}</span>
            </div>
          </div>
        </div>

        <!-- 拔罐方案 -->
        <div v-if="tcmResultData.cuppingPlan" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:drop-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.cuppingPlan') }}</span>
            </div>
          </div>
          <div class="section-content tcm-plan-content">
            <div v-if="tcmResultData.cuppingPlan.area" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.area')
              }}</span>
              <span>{{ tcmResultData.cuppingPlan.area }}</span>
            </div>
            <div v-if="tcmResultData.cuppingPlan.method" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.cupMethod')
              }}</span>
              <span>{{ tcmResultData.cuppingPlan.method }}</span>
            </div>
            <div v-if="tcmResultData.cuppingPlan.retentionTime" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.retentionTime')
              }}</span>
              <span>{{ tcmResultData.cuppingPlan.retentionTime }}</span>
            </div>
            <div v-if="tcmResultData.cuppingPlan.precautions" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.precautions')
              }}</span>
              <span>{{ tcmResultData.cuppingPlan.precautions }}</span>
            </div>
          </div>
        </div>

        <!-- 刮痧方案 -->
        <div v-if="tcmResultData.scrapingPlan" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:hand-heart-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.scrapingPlan') }}</span>
            </div>
          </div>
          <div class="section-content tcm-plan-content">
            <div v-if="tcmResultData.scrapingPlan.area" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.area')
              }}</span>
              <span>{{ tcmResultData.scrapingPlan.area }}</span>
            </div>
            <div v-if="tcmResultData.scrapingPlan.method" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.scrapeMethod')
              }}</span>
              <span>{{ tcmResultData.scrapingPlan.method }}</span>
            </div>
            <div v-if="tcmResultData.scrapingPlan.direction" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.direction')
              }}</span>
              <span>{{ tcmResultData.scrapingPlan.direction }}</span>
            </div>
            <div v-if="tcmResultData.scrapingPlan.precautions" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.precautions')
              }}</span>
              <span>{{ tcmResultData.scrapingPlan.precautions }}</span>
            </div>
          </div>
        </div>

        <!-- 贴敷方案 -->
        <div v-if="tcmResultData.plasterPlan" class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:first-aid-kit-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.plasterPlan') }}</span>
            </div>
          </div>
          <div class="section-content tcm-plan-content">
            <div v-if="tcmResultData.plasterPlan.points" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.points')
              }}</span>
              <span>{{ tcmResultData.plasterPlan.points }}</span>
            </div>
            <div v-if="tcmResultData.plasterPlan.composition" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.composition')
              }}</span>
              <span>{{ tcmResultData.plasterPlan.composition }}</span>
            </div>
            <div v-if="tcmResultData.plasterPlan.duration" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.plasterDuration')
              }}</span>
              <span>{{ tcmResultData.plasterPlan.duration }}</span>
            </div>
            <div v-if="tcmResultData.plasterPlan.course" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.course')
              }}</span>
              <span>{{ tcmResultData.plasterPlan.course }}</span>
            </div>
          </div>
        </div>

        <!-- 医嘱 -->
        <div class="result-section tcm-section">
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:file-list-3-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.advice') }}</span>
            </div>
            <ElButton
              type="primary"
              size="small"
              plain
              :disabled="!canAdopt"
              @click="handleAdoptTcmAdvice"
              >{{ $t('menus.outpatient.aiAssist.adopt') }}</ElButton
            >
          </div>
          <div class="section-content tcm-plan-content">
            <div v-if="tcmResultData.advice.diet" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.dietCare')
              }}</span>
              <span>{{ tcmResultData.advice.diet }}</span>
            </div>
            <div v-if="tcmResultData.advice.lifestyle" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.lifestyleCare')
              }}</span>
              <span>{{ tcmResultData.advice.lifestyle }}</span>
            </div>
            <div v-if="tcmResultData.advice.emotional" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.emotionalCare')
              }}</span>
              <span>{{ tcmResultData.advice.emotional }}</span>
            </div>
            <div v-if="tcmResultData.advice.followUp" class="tcm-field">
              <span class="tcm-field-label">{{
                $t('menus.outpatient.aiAssist.tcm.result.followUpAdvice')
              }}</span>
              <span>{{ tcmResultData.advice.followUp }}</span>
            </div>
          </div>
        </div>

        <!-- 解析失败降级显示 -->
        <div
          v-if="
            resultContent &&
            !tcmResultData.syndromeAnalysis.pathogenesis &&
            !tcmResultData.syndromeAnalysis.syndromeType &&
            !tcmResultData.herbPrescription
          "
          class="result-section tcm-section"
        >
          <div class="section-header">
            <div class="section-title">
              <ArtSvgIcon icon="ri:file-text-line" />
              <span>{{ $t('menus.outpatient.aiAssist.tcm.result.rawContent') }}</span>
            </div>
          </div>
          <div class="section-content">
            <pre class="tcm-raw-content">{{ resultContent }}</pre>
          </div>
        </div>
      </template>

      <details v-if="resultContent" class="raw-result" :open="!resultData && !tcmResultData">
        <summary>{{
          resultData || tcmResultData ? '查看完整回复' : '诊疗建议 · 实时输出'
        }}</summary>
        <pre>{{ resultContent }}</pre>
      </details>
      <details v-if="evidence.length" class="raw-result evidence-result">
        <summary>循证资料 · {{ evidence.length }} 条</summary>
        <div v-for="item in evidence" :key="`${item.ref_num}-${item.id}`" class="evidence-item">
          <a
            v-if="safeEvidenceUrl(item.url)"
            :href="safeEvidenceUrl(item.url)"
            target="_blank"
            rel="noopener noreferrer"
            >[{{ item.ref_num }}] {{ item.title_zh || item.title || '参考资料' }}</a
          >
          <span v-else>[{{ item.ref_num }}] {{ item.title_zh || item.title || '参考资料' }}</span>
          <small v-if="item.journal_name || item.publish_date">{{
            [item.journal_name, item.publish_date].filter(Boolean).join(' · ')
          }}</small>
        </div>
      </details>
      <!-- 加载和错误状态 -->
      <div v-if="loading && !thinkingContent && !resultContent" class="loading-section">
        <ElIcon class="loading-icon"><Loading /></ElIcon>
        <span>{{ analysisStage || $t('menus.outpatient.aiAssist.connecting') }}</span>
      </div>
      <div v-if="errorMsg" class="error-section">
        <ArtSvgIcon icon="ri:error-warning-line" />
        <span>{{ errorMsg }}</span>
      </div>
    </ElScrollbar>
    <div class="panel-footer">
      <p class="review-note">{{
        staleResult ? '病历已修改，请重新分析后采纳' : '建议供医生参考，采纳前请核对病情与用药'
      }}</p>
      <ElButton v-if="loading" plain @click="handleCancel">停止生成</ElButton>
      <ElButton v-if="!providerReady && !checkingProvider" type="primary" @click="checkProvider"
        >重试连接</ElButton
      >
      <ElButton
        v-else
        type="primary"
        :loading="loading"
        :disabled="!canGenerate || !providerReady"
        @click="handleGenerate"
      >
        <ArtSvgIcon v-if="!loading" icon="ri:sparkling-line" />
        {{
          loading
            ? $t('menus.outpatient.aiAssist.analyzing')
            : isTcmMode
              ? $t('menus.outpatient.aiAssist.tcmAnalyze')
              : errorMsg || cancelled
                ? '重新分析'
                : completed
                  ? '再次分析'
                  : $t('menus.outpatient.aiAssist.analyze')
        }}
      </ElButton>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick, watch, onMounted, onBeforeUnmount } from 'vue'
  import { useI18n } from 'vue-i18n'
  import { Loading } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import {
    streamAiDiagnosis,
    type AiDiagnosisRequest,
    fetchAiProviders,
    type AiEvidence,
    type TcmResultData
  } from '@/api/ai'
  import { useUserStore } from '@/store/modules/user'
  import baichuanLogo from '@/assets/images/baichuan-logo.png'
  import OutpatientDropdownArrow from './OutpatientDropdownArrow.vue'

  interface PrescriptionItem {
    name: string
    usage: string
    target?: string
    sideEffects?: string
    category?: string
  }

  interface PrescriptionGroup {
    title: string
    drugs: PrescriptionItem[]
    rationale?: string[]
    risks?: string[]
    antibioticAssessment?: string[]
  }

  interface ResultData {
    inquirySuggestions: string[]
    diagnosis: Array<{ name: string; probability: string; basis?: string }>
    examination: Array<{ name: string; priority: string; reason?: string }>
    prescriptions: PrescriptionGroup[]
    advice: {
      medication?: string
      lifestyle?: string
      diet?: string
      followUp?: string
      healthManagement?: string
    }
  }

  const props = defineProps<{
    patientId?: number
    patientAge?: number
    visitRecordId?: number
    medicalTemplate?: 'western' | 'chinese'
    medicalRecord?: {
      chief_complaint?: string
      present_illness?: string
      past_history?: string
      allergy_history?: string
      physical_exam?: string
      tcm_diagnosis?: string
      syndrome?: string
      treatment?: string
      family_history?: string
      personal_history?: string
      surgical_history?: string
      menstrual_history?: string
      pregnancy_info?: string
      gestational_week?: string
      marital_history?: string
      vaccination_history?: string
      auxiliary_exam?: string
      treatment_plan?: string
      differential_diagnosis?: string
    }
    historyRecords?: Array<{ diagnosis?: string; visitDate?: string; complaint?: string }>
  }>()

  const emit = defineEmits<{ (e: 'adopt', field: string, value: string): void }>()

  const userStore = useUserStore()
  const contentRef = ref<import('element-plus').ScrollbarInstance>()
  const thinkingRef = ref<import('element-plus').ScrollbarInstance>()
  const loading = ref(false)
  const isStreaming = ref(false)
  const showThinking = ref(true)
  const thinkingContent = ref('')
  const resultContent = ref('')
  const resultData = ref<ResultData | null>(null)
  const tcmResultData = ref<TcmResultData | null>(null)
  const errorMsg = ref('')
  const evidence = ref<AiEvidence[]>([])
  const analysisStage = ref('')
  const safeEvidenceUrl = (url?: string) => {
    if (!url) return undefined
    try {
      const parsed = new URL(url)
      return ['https:', 'http:'].includes(parsed.protocol) ? parsed.href : undefined
    } catch {
      return undefined
    }
  }
  const expandedPanels = ref<Set<string>>(new Set())

  const providerReady = ref(false)
  const checkingProvider = ref(false)
  const completed = ref(false)
  const cancelled = ref(false)
  const analysisSnapshot = ref('')
  let activeController: AbortController | null = null
  const inputSnapshot = computed(() =>
    JSON.stringify({
      patientId: props.patientId,
      visitRecordId: props.visitRecordId,
      patientAge: props.patientAge,
      medicalTemplate: props.medicalTemplate,
      medicalRecord: props.medicalRecord,
      historyRecords: props.historyRecords
    })
  )
  const staleResult = computed(
    () => !!analysisSnapshot.value && analysisSnapshot.value !== inputSnapshot.value
  )
  const statusLabel = computed(() =>
    errorMsg.value
      ? '分析失败'
      : loading.value
        ? resultContent.value
          ? '生成中'
          : '分析中'
        : cancelled.value
          ? '已停止'
          : completed.value
            ? '已完成'
            : providerReady.value
              ? '就绪'
              : '连接中'
  )
  const hasContent = computed(
    () => thinkingContent.value || resultContent.value || resultData.value || tcmResultData.value
  )
  const canGenerate = computed(
    () =>
      !!props.patientId &&
      !!(
        props.medicalRecord?.chief_complaint?.trim() || props.medicalRecord?.present_illness?.trim()
      )
  )
  const contextChecks = computed(() => {
    const record = props.medicalRecord || {}
    return [
      {
        label: '主诉 / 现病史',
        passed: !!(record.chief_complaint?.trim() || record.present_illness?.trim())
      },
      { label: '既往史', passed: !!record.past_history?.trim() },
      { label: '过敏史', passed: !!record.allergy_history?.trim() },
      {
        label: '体格 / 辅助检查',
        passed: !!(
          record.physical_exam?.trim() ||
          record.auxiliary_exam?.trim() ||
          record.tcm_diagnosis?.trim()
        )
      }
    ]
  })
  const checkProvider = async () => {
    checkingProvider.value = true
    errorMsg.value = ''
    try {
      const providers = await fetchAiProviders()
      providerReady.value = providers.some(
        (item) => item.key === 'baichuan_m3_plus' && item.configured
      )
      if (!providerReady.value) errorMsg.value = '尚未配置百川医疗服务，请联系管理员'
    } catch {
      errorMsg.value = '无法连接医疗服务，请重试连接'
    } finally {
      checkingProvider.value = false
    }
  }
  onMounted(checkProvider)
  const handleCancel = () => {
    activeController?.abort()
    cancelled.value = true
    completed.value = false
  }
  watch(
    () => [props.patientId, props.visitRecordId, props.medicalTemplate],
    () => {
      activeController?.abort()
      activeController = null
      loading.value = false
      isStreaming.value = false
      thinkingContent.value = ''
      resultContent.value = ''
      evidence.value = []
      analysisStage.value = ''
      resultData.value = null
      tcmResultData.value = null
      completed.value = false
      cancelled.value = false
      analysisSnapshot.value = ''
      if (providerReady.value) errorMsg.value = ''
    }
  )
  onBeforeUnmount(() => activeController?.abort())

  // 中医模式判断
  const isTcmMode = computed(() => props.medicalTemplate === 'chinese')

  // 中医模式配置
  const tcmSchool = ref('shanghan')
  const treatmentMethods = ref<string[]>(['herbs'])
  const herbCountRange = ref('10-15')
  // selectedPharmacy 将在药房API就绪后使用
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  const selectedPharmacy = ref<number | null>(null)

  const tcmSchoolOptions = computed(() => [
    { value: 'shanghan', label: t('menus.outpatient.aiAssist.tcm.schools.shanghan') },
    { value: 'wenbing', label: t('menus.outpatient.aiAssist.tcm.schools.wenbing') },
    { value: 'jingfang', label: t('menus.outpatient.aiAssist.tcm.schools.jingfang') },
    { value: 'shifang', label: t('menus.outpatient.aiAssist.tcm.schools.shifang') },
    { value: 'huozhenpai', label: t('menus.outpatient.aiAssist.tcm.schools.huozhenpai') },
    { value: 'butuopai', label: t('menus.outpatient.aiAssist.tcm.schools.butuopai') }
  ])

  const treatmentMethodOptions = computed(() => [
    { value: 'herbs', label: t('menus.outpatient.aiAssist.tcm.treatments.herbs') },
    { value: 'acupuncture', label: t('menus.outpatient.aiAssist.tcm.treatments.acupuncture') },
    { value: 'moxibustion', label: t('menus.outpatient.aiAssist.tcm.treatments.moxibustion') },
    { value: 'cupping', label: t('menus.outpatient.aiAssist.tcm.treatments.cupping') },
    { value: 'scraping', label: t('menus.outpatient.aiAssist.tcm.treatments.scraping') },
    { value: 'plaster', label: t('menus.outpatient.aiAssist.tcm.treatments.plaster') }
  ])

  const herbCountOptions = computed(() => [
    { value: '5-8', label: t('menus.outpatient.aiAssist.tcm.herbCounts.simple') },
    { value: '10-15', label: t('menus.outpatient.aiAssist.tcm.herbCounts.normal') },
    { value: '15-20', label: t('menus.outpatient.aiAssist.tcm.herbCounts.complex') }
  ])

  // 是否选择了中药治疗
  const hasHerbsTreatment = computed(() => treatmentMethods.value.includes('herbs'))

  // 数据完整度检查
  const completenessChecks = computed(() => {
    const record = props.medicalRecord || {}
    return [
      {
        label: t('menus.outpatient.aiAssist.tcm.completeness.demographics'),
        passed: !!(props.patientId && props.patientAge)
      },
      {
        label: t('menus.outpatient.aiAssist.tcm.completeness.history'),
        passed: !!(record.chief_complaint && record.present_illness)
      },
      {
        label: t('menus.outpatient.aiAssist.tcm.completeness.examination'),
        passed: !!(record.tcm_diagnosis || record.physical_exam)
      }
    ]
  })

  const toggleExpand = (key: string) => {
    if (expandedPanels.value.has(key)) {
      expandedPanels.value.delete(key)
    } else {
      expandedPanels.value.add(key)
    }
  }
  const isExpanded = (key: string) => expandedPanels.value.has(key)

  const { t } = useI18n()

  const getProbabilityType = (p: string) =>
    p === '高' ? 'danger' : p === '中' ? 'warning' : 'info'

  // 去除问诊建议两端的 | 符号（保留备用）
  // const stripPipes = (text: string) => text.replace(/^\|+\s*/, '').replace(/\s*\|+$/, '')

  const parseAiContent = (content: string): ResultData => {
    const result: ResultData = {
      inquirySuggestions: [],
      diagnosis: [],
      examination: [],
      prescriptions: [],
      advice: {}
    }

    // 问诊补充建议
    const inquiryMatch = content.match(/【问诊补充建议】([\s\S]*?)(?=【|$)/)
    if (inquiryMatch) {
      const lines = inquiryMatch[1].match(/[^\n]+/g)
      lines?.forEach((l) => {
        const text = l.trim()
        if (text && !text.startsWith('（') && !text.startsWith('(')) {
          // 按 | ｜ 拆分，再按中文问号 ？ 拆分独立问题
          const rawParts = text.split(/[|｜]/)
          rawParts.forEach((seg) => {
            // 按 ？ 拆分（保留问号在前一段末尾）
            const questions = seg
              .split(/(?<=？)/)
              .map((s) =>
                s
                  .replace(/^\d+[.、)）\s]*/g, '')
                  .replace(/^[-–—·•\s]+/g, '')
                  .trim()
              )
              .filter((s) => s.length > 1)
            result.inquirySuggestions.push(...questions)
          })
        }
      })
    }

    // 诊断建议
    const diagMatch = content.match(/【诊断建议】([\s\S]*?)(?=【|$)/)
    if (diagMatch) {
      const pipeLines = diagMatch[1].match(/([^|\n]+)\|(高|中|低)\|([^\n]*)/g)
      pipeLines?.forEach((l) => {
        const parts = l.split('|')
        if (parts[0]?.trim() && parts[1]?.trim()) {
          result.diagnosis.push({
            name: parts[0].trim(),
            probability: parts[1].trim(),
            basis: parts.slice(2).join('|').trim()
          })
        }
      })
      if (!result.diagnosis.length) {
        const lines1 = diagMatch[1].match(/\d+\.\s*([^（(]+)[（(]可能性[：:]\s*(高|中|低)/g)
        lines1?.forEach((l) => {
          const m = l.match(/\d+\.\s*([^（(]+)[（(]可能性[：:]\s*(高|中|低)/)
          if (m && m[1].trim()) result.diagnosis.push({ name: m[1].trim(), probability: m[2] })
        })
      }
      if (!result.diagnosis.length) {
        const lines2 = diagMatch[1].match(/([^\n\d]+?)\s*[-–—]\s*可能性\s*(高|中|低)/g)
        lines2?.forEach((l) => {
          const m = l.match(/([^\n\d]+?)\s*[-–—]\s*可能性\s*(高|中|低)/)
          if (m && m[1].trim()) result.diagnosis.push({ name: m[1].trim(), probability: m[2] })
        })
      }
      if (!result.diagnosis.length) {
        const lines3 = diagMatch[1].match(/\d+\.\s*([^\n（(]+)/g)
        lines3?.forEach((l) => {
          const m = l.match(/\d+\.\s*([^\n（(]+)/)
          if (m && m[1].trim()) result.diagnosis.push({ name: m[1].trim(), probability: '中' })
        })
      }
    }

    // 检查建议
    const examMatch = content.match(/【检查建议】([\s\S]*?)(?=【|$)/)
    if (examMatch) {
      const pipeLines = examMatch[1].match(/([^|\n]+)\|(必要|建议|可选)\|([^|\n]*)/g)
      pipeLines?.forEach((l) => {
        const parts = l.split('|')
        if (parts[0]?.trim() && parts[1]?.trim()) {
          result.examination.push({
            name: parts[0].trim(),
            priority: parts[1].trim(),
            reason: parts[2]?.trim() || ''
          })
        }
      })
      if (!result.examination.length) {
        const lines = examMatch[1].match(/\d+\.\s*([^（(]+)[（(](必要|建议|可选)/g)
        lines?.forEach((l) => {
          const m = l.match(/\d+\.\s*([^（(]+)[（(](必要|建议|可选)/)
          if (m && m[1].trim()) result.examination.push({ name: m[1].trim(), priority: m[2] })
        })
      }
      if (!result.examination.length) {
        const lines2 = examMatch[1].match(/\d+\.\s*([^\n]+)/g)
        lines2?.forEach((l) => {
          const m = l.match(/\d+\.\s*([^\n]+)/)
          if (m && m[1].trim()) result.examination.push({ name: m[1].trim(), priority: '建议' })
        })
      }
    }

    // 用药依据
    const rationaleMatch = content.match(/【用药依据与说明】([\s\S]*?)(?=【|$)/)
    const rationale: string[] = []
    if (rationaleMatch) {
      const lines = rationaleMatch[1].match(/-\s*([^\n]+)/g)
      lines?.forEach((l) => {
        const text = l.replace(/^-\s*/, '').trim()
        if (text) rationale.push(text)
      })
    }

    // 风险提示
    const risksMatch = content.match(/【风险提示与注意事项】([\s\S]*?)(?=【|$)/)
    const risks: string[] = []
    if (risksMatch) {
      const lines = risksMatch[1].match(/-\s*([^\n]+)/g)
      lines?.forEach((l) => {
        const text = l.replace(/^-\s*/, '').trim()
        if (text) risks.push(text)
      })
    }

    // 抗生素评估
    const antibioticMatch = content.match(/【抗生素使用评估】([\s\S]*?)(?=【|$)/)
    const antibioticAssessment: string[] = []
    if (antibioticMatch) {
      const lines = antibioticMatch[1].match(/-\s*([^\n]+)/g)
      lines?.forEach((l) => {
        const text = l.replace(/^-\s*/, '').trim()
        if (text) antibioticAssessment.push(text)
      })
    }

    // 用药建议 - 多药方
    const multiPrescMatch = content.matchAll(
      /【用药建议([一二三四五六七八九十\d]+)?】([\s\S]*?)(?=【用药建议|【用药依据|【风险提示|【抗生素使用评估】|【医嘱】|$)/g
    )
    const prescGroups = Array.from(multiPrescMatch)
    const numMap: Record<string, number> = {
      一: 1,
      二: 2,
      三: 3,
      四: 4,
      五: 5,
      六: 6,
      七: 7,
      八: 8,
      九: 9,
      十: 10
    }

    // 分类标签映射
    const categoryMap: Record<string, string> = {
      口服药: 'oral',
      口服: 'oral',
      注射: 'injection',
      肌注: 'injection',
      输液: 'infusion',
      静滴: 'infusion',
      静脉输液: 'infusion',
      外用: 'topical'
    }

    const parseDrugs = (prescContent: string): PrescriptionItem[] => {
      const drugs: PrescriptionItem[] = []
      let currentCategory = 'oral'

      // 按行解析，识别分类标签
      const lines = prescContent.split('\n')
      for (const line of lines) {
        const trimmed = line.trim()
        if (!trimmed) continue

        // 检测分类标签 [口服药] [注射] [输液] [外用]
        const catMatch = trimmed.match(/^\[(.+?)\]$/)
        if (catMatch) {
          currentCategory = categoryMap[catMatch[1]] || 'other'
          continue
        }

        // 解析药物行: 1. 药名: 用法 → 针对xxx
        const drugMatch = trimmed.match(/\d+\.\s*([^:\n]+)[：:]\s*([^→\n]+?)(?:→\s*针对(.+?))?$/)
        if (drugMatch && drugMatch[1]?.trim()) {
          drugs.push({
            name: drugMatch[1].trim(),
            usage: drugMatch[2].trim(),
            target: drugMatch[3]?.trim() || '',
            category: currentCategory
          })
          continue
        }

        // 管道格式兼容
        const pipeMatch = trimmed.match(/([^|\n]+)\|([^|\n]+)\|([^|\n]+)\|([^|\n]*)\|?([^|\n]*)/)
        if (pipeMatch && pipeMatch[1]?.trim()) {
          drugs.push({
            name: `${pipeMatch[1].trim()} ${pipeMatch[2]?.trim() || ''}`.trim(),
            usage: `${pipeMatch[3]?.trim() || ''}${pipeMatch[4]?.trim() ? '，' + pipeMatch[4].trim() : ''}`,
            sideEffects: pipeMatch[5]?.trim() || '',
            category: currentCategory
          })
        }
      }

      // 如果上面都没解析到，用宽松匹配
      if (!drugs.length) {
        const numLines = prescContent.match(/\d+\.\s*([^\n]+)/g)
        numLines?.forEach((l) => {
          const text = l.replace(/^\d+\.\s*/, '').trim()
          if (text) {
            const parts = text.split(/\s+/)
            drugs.push({ name: parts[0], usage: parts.slice(1).join(' '), category: 'oral' })
          }
        })
      }
      return drugs
    }

    if (prescGroups.length > 0) {
      prescGroups.forEach((match, idx) => {
        const numStr = match[1] || ''
        const groupNum = numMap[numStr] || parseInt(numStr) || idx + 1
        const drugs = parseDrugs(match[2])
        if (drugs.length > 0) {
          const numKey = `menus.outpatient.aiAssist.recommendNum${groupNum}` as const
          result.prescriptions.push({
            title: `${t('menus.outpatient.aiAssist.recommendPrefix')}${t(numKey)}`,
            drugs,
            rationale,
            risks,
            antibioticAssessment
          })
        }
      })
    }

    // 单药方兼容
    if (result.prescriptions.length === 0) {
      const prescMatch = content.match(
        /【用药建议】([\s\S]*?)(?=【用药依据|【风险提示|【抗生素使用评估】|【医嘱】|⚠️|$)/
      )
      if (prescMatch) {
        const drugs = parseDrugs(prescMatch[1])
        if (drugs.length > 0) {
          result.prescriptions.push({
            title: `${t('menus.outpatient.aiAssist.recommendPrefix')}${t('menus.outpatient.aiAssist.recommendNum1')}`,
            drugs,
            rationale,
            risks,
            antibioticAssessment
          })
        }
      }
    }

    // 医嘱
    const advMatch = content.match(/【医嘱】([\s\S]*?)(?=【|$)/)
    if (advMatch) {
      const t = advMatch[1]
      const med = t.match(/用药指导[：:]\s*([^\n]+)/)
      if (med) result.advice.medication = med[1].trim()
      const life = t.match(/生活建议[：:]\s*([^\n]+)/)
      if (life) result.advice.lifestyle = life[1].trim()
      const diet = t.match(/饮食建议[：:]\s*([^\n]+)/)
      if (diet) result.advice.diet = diet[1].trim()
      const follow = t.match(/复诊建议[：:]\s*([^\n]+)/)
      if (follow) result.advice.followUp = follow[1].trim()
      const health = t.match(/健康管理建议[：:]\s*([^\n]+)/)
      if (health) result.advice.healthManagement = health[1].trim()
    }
    return result
  }

  const parseTcmAiContent = (content: string): TcmResultData => {
    // 预处理：去除 markdown 格式符号和一些杂质
    const cleanContent = content
      .replace(/\*{1,2}([^*]+)\*{1,2}/g, '$1')
      .replace(/^#{1,4}\s*/gm, '')
      .replace(/^[-•]\s*/gm, '')

    // Helper to extract section content between 【markers】
    const getSection = (names: string[]): string => {
      for (const name of names) {
        const regex = new RegExp(`【${name}】([\\s\\S]*?)(?=【|$)`)
        const match = cleanContent.match(regex)
        if (match) return match[1].trim()
      }
      return ''
    }

    // Helper to extract "key：value" from a section
    const getField = (section: string, keys: string[]): string => {
      for (const key of keys) {
        const regex = new RegExp(
          `${key}[：:]\\s*([^\\n]+(?:\\n(?!\\S+[：:]).*)*?)(?=\\n\\S+[：:]|$)`
        )
        const match = section.match(regex)
        if (match) return match[1].trim()
      }
      return ''
    }

    // Extraction function for items that don't match keys
    const getUnmatchedItems = (section: string, keys: string[]): string[] => {
      if (!section) return []
      const lines = section
        .split('\n')
        .map((l) => l.trim())
        .filter((l) => l.length > 0)
      return lines.filter((line) => {
        const isMatchedKey = keys.some((k) => line.includes(`${k}：`) || line.includes(`${k}:`))
        return !isMatchedKey
      })
    }

    // Parse 诊断结果
    const diagKeywords = ['诊断结果', '疾病诊断', '诊断建议', '初步诊断']
    const diagnosisSection = getSection(diagKeywords)
    const diagKeys = ['中医病名', '病名', '西医诊断', '西医病名', 'ICD-10编码', 'ICD-10', '编码']
    const diagnosis = {
      tcmName: getField(diagnosisSection, ['中医病名', '病名']),
      westernName: getField(diagnosisSection, ['西医诊断', '西医病名']),
      icdCode: getField(diagnosisSection, ['ICD-10编码', 'ICD-10', '编码']),
      items: getUnmatchedItems(diagnosisSection, diagKeys)
    }

    // Parse 辨证分析
    const syndKeywords = ['辨证分析', '病因病机', '病机分析', '辨证论治', '病情建议', '病情分析']
    const syndromeSection = getSection(syndKeywords)
    const syndKeys = ['病因病机', '病机', '证型', '治法', '原则', '西医诊断']
    const syndromeAnalysis = {
      pathogenesis: getField(syndromeSection, ['病因病机', '病机']),
      syndromeType: getField(syndromeSection, ['证型']),
      treatmentPrinciple: getField(syndromeSection, ['治法', '原则']),
      westernDiagnosis: getField(syndromeSection, ['西医诊断']),
      items: getUnmatchedItems(syndromeSection, syndKeys)
    }

    // Parse 中药处方
    const herbKeywords = ['中药处方', '处方', '方剂', '处方建议', '处方及用法', '用药建议']
    const herbSection = getSection(herbKeywords)
    let herbPrescription: TcmResultData['herbPrescription'] = undefined
    if (herbSection) {
      const formulaName = getField(herbSection, ['方名', '方剂名称'])
      const decoction = getField(herbSection, ['煎服法', '用法用量', '用法'])
      const course = getField(herbSection, ['疗程', '服药时长'])

      // Parse herb lines: "1. 药名 剂量 | 功效 | 君/臣/佐/使"
      const herbs: Array<{
        name: string
        dosage: string
        effect: string
        role: '君' | '臣' | '佐' | '使'
      }> = []
      const herbLines = herbSection.match(/\d+\.\s*(.+)/g)
      herbLines?.forEach((line) => {
        const parts = line
          .replace(/^\d+\.\s*/, '')
          .split('|')
          .map((s) => s.trim())
        if (parts.length >= 2) {
          // Changed from >= 3 to >= 2
          const nameAndDosage = parts[0].trim()
          const dosageMatch = nameAndDosage.match(/^(.+?)\s+(\d+\w+)$/)
          const name = dosageMatch ? dosageMatch[1].trim() : nameAndDosage
          const dosage = dosageMatch ? dosageMatch[2] : ''
          const effect = parts[1]?.trim() || ''
          const roleStr = parts[2]?.trim() || ''
          const role = (['君', '臣', '佐', '使'].includes(roleStr) ? roleStr : '佐') as
            | '君'
            | '臣'
            | '佐'
            | '使'
          herbs.push({ name, dosage, effect, role })
        }
      })

      if (formulaName || herbs.length) {
        herbPrescription = { formulaName, herbs, decoction, course }
      }
    }

    // Parse 配伍禁忌
    const contraKeywords = ['配伍禁忌', '用药禁忌']
    const contrSection = getSection(contraKeywords)
    let contraindications: TcmResultData['contraindications'] = undefined
    if (contrSection) {
      const hasContraindication = !(
        contrSection.includes('本方无配伍禁忌') || contrSection.includes('无配伍禁忌')
      )
      const items: Array<{ pair: string; reason: string }> = []
      if (hasContraindication) {
        const lines = contrSection.split('\n').filter((l) => l.trim())
        lines.forEach((line) => {
          const trimmed = line.trim().replace(/^[-·•]\s*/, '')
          if (trimmed && !trimmed.includes('无配伍禁忌')) {
            items.push({ pair: trimmed, reason: '' })
          }
        })
      }
      contraindications = {
        hasContraindication,
        items,
        summary: hasContraindication ? '' : '本方无配伍禁忌'
      }
    }

    // Parse 针灸方案
    const acuKeywords = ['针灸方案', '针灸治疗']
    const acuSection = getSection(acuKeywords)
    let acupuncturePlan: TcmResultData['acupuncturePlan'] = undefined
    if (acuSection) {
      const frequency = getField(acuSection, ['频次', '治疗频次'])
      const points: Array<{
        name: string
        location: string
        method: string
        reinforceReduce: string
        retentionTime: string
      }> = []
      const pointLines = acuSection.match(/\d+\.\s*(.+)/g)
      pointLines?.forEach((line) => {
        const parts = line
          .replace(/^\d+\.\s*/, '')
          .split('|')
          .map((s) => s.trim())
        if (parts.length >= 3) {
          points.push({
            name: parts[0] || '',
            location: parts[1] || '',
            method: parts[2] || '',
            reinforceReduce: parts[3] || '',
            retentionTime: parts[4] || ''
          })
        }
      })
      if (frequency || points.length) {
        acupuncturePlan = { points, frequency }
      }
    }

    // Parse 艾灸方案
    const moxKeywords = ['艾灸方案', '艾灸治疗']
    const moxSection = getSection(moxKeywords)
    let moxibustionPlan: TcmResultData['moxibustionPlan'] = undefined
    if (moxSection) {
      moxibustionPlan = {
        points: getField(moxSection, ['穴位', '艾灸穴位']),
        method: getField(moxSection, ['灸法', '艾灸方法']),
        duration: getField(moxSection, ['时间', '艾灸时间']),
        course: getField(moxSection, ['疗程', '艾灸疗程'])
      }
    }

    // Parse 拔罐方案
    const cupKeywords = ['拔罐方案', '拔罐治疗']
    const cupSection = getSection(cupKeywords)
    let cuppingPlan: TcmResultData['cuppingPlan'] = undefined
    if (cupSection) {
      cuppingPlan = {
        area: getField(cupSection, ['部位', '拔罐部位']),
        method: getField(cupSection, ['罐法', '拔罐方法']),
        retentionTime: getField(cupSection, ['留罐时间', '拔罐时间']),
        precautions: getField(cupSection, ['注意事项', '拔罐注意事项'])
      }
    }

    // Parse 刮痧方案
    const scrKeywords = ['刮痧方案', '刮痧治疗']
    const scrSection = getSection(scrKeywords)
    let scrapingPlan: TcmResultData['scrapingPlan'] = undefined
    if (scrSection) {
      scrapingPlan = {
        area: getField(scrSection, ['部位', '刮痧部位']),
        method: getField(scrSection, ['手法', '刮痧手法']),
        direction: getField(scrSection, ['方向', '刮痧方向']),
        precautions: getField(scrSection, ['注意事项', '刮痧注意事项'])
      }
    }

    // Parse 贴敷方案
    const plaKeywords = ['贴敷方案', '贴敷治疗']
    const plaSection = getSection(plaKeywords)
    let plasterPlan: TcmResultData['plasterPlan'] = undefined
    if (plaSection) {
      plasterPlan = {
        points: getField(plaSection, ['穴位', '贴敷穴位']),
        composition: getField(plaSection, ['药物组成', '贴敷药物']),
        duration: getField(plaSection, ['贴敷时间', '敷贴时间']),
        course: getField(plaSection, ['疗程', '贴敷疗程'])
      }
    }

    // Parse 医嘱
    const adviceKeywords = ['医嘱', '健康指导', '生活建议', '调护建议']
    const adviceSection = getSection(adviceKeywords)
    const advice = {
      diet: getField(adviceSection, ['饮食调护', '饮食建议', '饮食指导']),
      lifestyle: getField(adviceSection, ['起居调摄', '起居建议', '生活起居']),
      emotional: getField(adviceSection, ['情志调养', '心理调适']),
      followUp: getField(adviceSection, ['复诊建议', '随访计划'])
    }

    return {
      diagnosis,
      syndromeAnalysis,
      herbPrescription,
      contraindications,
      acupuncturePlan,
      moxibustionPlan,
      cuppingPlan,
      scrapingPlan,
      plasterPlan,
      advice
    }
  }

  const handleGenerate = async () => {
    if (loading.value || !canGenerate.value || !providerReady.value) return
    const controller = new AbortController()
    activeController = controller
    loading.value = true
    isStreaming.value = true
    completed.value = false
    cancelled.value = false
    showThinking.value = true
    thinkingContent.value = ''
    resultContent.value = ''
    evidence.value = []
    analysisStage.value = ''
    resultData.value = null
    tcmResultData.value = null
    errorMsg.value = ''
    expandedPanels.value.clear()
    analysisSnapshot.value = inputSnapshot.value
    const tcmMode = isTcmMode.value
    const requestData: AiDiagnosisRequest = {
      patient_id: props.patientId!,
      patient_age: props.patientAge,
      visit_record_id: props.visitRecordId,
      provider: 'baichuan_m3_plus',
      medical_record: { ...props.medicalRecord },
      history_records: props.historyRecords?.slice(0, 5) || [],
      ...(tcmMode && {
        mode: 'tcm',
        tcm_school: tcmSchool.value,
        treatment_methods: [...treatmentMethods.value],
        herb_count_range: herbCountRange.value
      })
    }
    let timedOut = false
    const timeout = window.setTimeout(() => {
      timedOut = true
      controller.abort()
    }, 270000)
    try {
      for await (const chunk of streamAiDiagnosis(
        requestData,
        userStore.accessToken || '',
        controller.signal
      )) {
        if (activeController !== controller || controller.signal.aborted) return
        if (chunk.error) throw new Error(chunk.error)
        if (chunk.evidence) {
          const merged = new Map(
            evidence.value.map((item) => [`${item.ref_num}-${item.id || ''}`, item])
          )
          chunk.evidence.forEach((item) => merged.set(`${item.ref_num}-${item.id || ''}`, item))
          evidence.value = [...merged.values()].sort((a, b) => a.ref_num - b.ref_num)
        }
        if (chunk.thinking) {
          const stages: Record<string, string> = {
            reasoning: '理解病历',
            searching: '检索医疗证据',
            build_diagnosis: '构建诊疗建议',
            research_diagnosis: '核对诊断依据',
            synthesizing: '整理循证资料'
          }
          const step = chunk.thinking.steps?.find((item) => item.status === 'in_progress')
          analysisStage.value = step?.kind ? stages[step.kind] || '专业分析中' : '专业分析中'
          if (chunk.thinking.summary) thinkingContent.value = chunk.thinking.summary
        }
        if (chunk.done) {
          completed.value = true
          break
        }
        if (chunk.reasoning) {
          thinkingContent.value += chunk.reasoning
          nextTick(() =>
            thinkingRef.value?.setScrollTop(thinkingRef.value.wrapRef?.scrollHeight || 0)
          )
        }
        if (chunk.content) {
          resultContent.value += chunk.content
          if (tcmMode) {
            const parsed = parseTcmAiContent(resultContent.value)
            if (
              parsed.diagnosis.tcmName ||
              parsed.diagnosis.westernName ||
              parsed.syndromeAnalysis.pathogenesis ||
              parsed.syndromeAnalysis.syndromeType ||
              parsed.herbPrescription ||
              parsed.acupuncturePlan
            )
              tcmResultData.value = parsed
          } else {
            const parsed = parseAiContent(resultContent.value)
            if (
              parsed.inquirySuggestions.length ||
              parsed.diagnosis.length ||
              parsed.examination.length ||
              parsed.prescriptions.length ||
              Object.values(parsed.advice).some(Boolean)
            )
              resultData.value = parsed
          }
        }
      }
      if (completed.value && !resultContent.value.trim())
        throw new Error('模型未返回诊疗建议，请重新分析')
      if (thinkingContent.value && completed.value) showThinking.value = false
    } catch (err: unknown) {
      if (activeController !== controller) return
      completed.value = false
      if (controller.signal.aborted && !timedOut) cancelled.value = true
      else
        errorMsg.value = timedOut
          ? '分析超时，请稍后重试'
          : err instanceof Error
            ? err.message
            : t('menus.outpatient.aiAssist.serviceFailed')
    } finally {
      window.clearTimeout(timeout)
      if (activeController === controller) {
        activeController = null
        loading.value = false
        isStreaming.value = false
      }
    }
  }

  const canAdopt = computed(
    () =>
      completed.value && !loading.value && !errorMsg.value && !staleResult.value && !cancelled.value
  )

  const handleAdopt = (field: string, groupIdx?: number) => {
    if (!canAdopt.value) return
    if (!resultData.value) return
    let value = ''
    if (field === 'diagnosis') {
      value = resultData.value.diagnosis
        .map((d) => d.name)
        .filter(Boolean)
        .join('；')
    } else if (field === 'prescription' && groupIdx !== undefined) {
      const group = resultData.value.prescriptions[groupIdx]
      if (group) {
        // 传递带分类的结构化数据（JSON 字符串）
        const items = group.drugs.map((p) => ({
          name: p.name || '',
          usage: p.usage || '',
          category: p.category || 'oral'
        }))
        value = JSON.stringify(items)
      }
    } else if (field === 'advice') {
      const a = resultData.value.advice
      const parts: string[] = []
      if (a.medication) parts.push(t('menus.outpatient.aiAssist.medicationGuide') + a.medication)
      if (a.lifestyle) parts.push(t('menus.outpatient.aiAssist.lifestyleAdvice') + a.lifestyle)
      if (a.diet) parts.push(t('menus.outpatient.aiAssist.dietAdvice') + a.diet)
      if (a.followUp) parts.push(t('menus.outpatient.aiAssist.followUpAdvice') + a.followUp)
      if (a.healthManagement)
        parts.push(t('menus.outpatient.aiAssist.healthManagement') + a.healthManagement)
      value = parts.join('\n')
    }
    if (value) {
      emit('adopt', field, value)
      ElMessage.success(t('menus.outpatient.aiAssist.adopted'))
    }
  }

  // 单独采纳某条诊断
  const handleAdoptSingleDiagnosis = (idx: number) => {
    if (!canAdopt.value) return
    if (!resultData.value) return
    const item = resultData.value.diagnosis[idx]
    if (item?.name) {
      emit('adopt', 'diagnosis', item.name)
      ElMessage.success(t('menus.outpatient.aiAssist.adoptedDiagnosis') + ': ' + item.name)
    }
  }

  // 君臣佐使颜色映射
  const herbRoleColorMap: Record<string, string> = {
    君: 'danger',
    臣: 'warning',
    佐: '',
    使: 'info'
  }

  // 采纳中医诊断结果
  const handleAdoptTcmDiagnosis = () => {
    if (!canAdopt.value) return
    if (!tcmResultData.value) return
    const { tcmName, westernName, icdCode, items } = tcmResultData.value.diagnosis

    // 中医诊断
    if (tcmName) {
      emit('adopt', 'tcm_diagnosis', tcmName)
    }

    // 西医诊断（带上编码）
    if (westernName) {
      const val = icdCode ? `${westernName}[${icdCode}]` : westernName
      emit('adopt', 'diagnosis', val)
    }

    // 如果没有结构化抓取到，或者有额外项
    if (items && items.length) {
      items.forEach((item) => {
        const clean = item
          .replace(/^诊断结果[：:]\s*/, '')
          .replace(/内容[：:]\s*/g, '')
          .replace(/\|/g, '')
          .trim()
        if (clean.includes('西医') || clean.includes('西病')) {
          emit('adopt', 'diagnosis', clean.replace(/^(西医诊断|西医)[：:]\s*/, ''))
        } else if (clean.includes('中医')) {
          emit('adopt', 'tcm_diagnosis', clean.replace(/^(中医诊断|中医)[：:]\s*/, ''))
        }
      })
    }
    ElMessage.success(t('menus.outpatient.aiAssist.adopted'))
  }

  // 采纳中医辨证分析（证型+治法）
  const handleAdoptTcmSyndrome = () => {
    if (!canAdopt.value) return
    if (!tcmResultData.value) return
    const { syndromeType, treatmentPrinciple, westernDiagnosis, items } =
      tcmResultData.value.syndromeAnalysis

    // 辨证字段（仅采纳证型结果）
    const synParts: string[] = []
    if (syndromeType) synParts.push(syndromeType)

    // 治法字段
    const treatParts: string[] = []
    if (treatmentPrinciple) treatParts.push(treatmentPrinciple)

    // 西医诊断字段
    if (westernDiagnosis) {
      emit('adopt', 'diagnosis', westernDiagnosis)
    }

    // 处理未识别的项
    if (items && items.length) {
      items.forEach((item) => {
        const clean = item
          .replace(/内容[：:]\s*/g, '')
          .replace(/\|/g, '')
          .trim()
        if (clean.includes('治法') || clean.includes('原则')) {
          const val = clean.replace(/^(治法|治疗原则)[：:]\s*/, '')
          if (val && !treatParts.includes(val)) treatParts.push(val)
        } else if (clean.includes('西医诊断')) {
          const val = clean.replace(/^西医诊断[：:]\s*/, '')
          emit('adopt', 'diagnosis', val)
        } else {
          // 其他一律算辨证
          if (!synParts.includes(clean)) synParts.push(clean)
        }
      })
    }

    const synValue = synParts.join('\n').replace(/\|/g, '')
    const treatValue = treatParts.join('；').replace(/\|/g, '')

    if (synValue) emit('adopt', 'syndrome', synValue)
    if (treatValue) emit('adopt', 'treatment', treatValue)

    ElMessage.success(t('menus.outpatient.aiAssist.adopted'))
  }

  // 采纳中医处方
  const handleAdoptTcmPrescription = () => {
    if (!canAdopt.value) return
    if (!tcmResultData.value?.herbPrescription) return
    const { herbs, formulaName, decoction, course } = tcmResultData.value.herbPrescription
    const data = herbs.map((h) => ({
      name: h.name,
      dosage: h.dosage,
      effect: h.effect,
      role: h.role
    }))
    emit(
      'adopt',
      'tcm_prescription',
      JSON.stringify({ formulaName, decoction, course, herbs: data })
    )
    ElMessage.success(t('menus.outpatient.aiAssist.adopted'))
  }

  // 采纳中医医嘱
  const handleAdoptTcmAdvice = () => {
    if (!canAdopt.value) return
    if (!tcmResultData.value) return
    const a = tcmResultData.value.advice
    const parts: string[] = []
    if (a.diet) parts.push(t('menus.outpatient.aiAssist.tcm.result.dietCare') + a.diet)
    if (a.lifestyle)
      parts.push(t('menus.outpatient.aiAssist.tcm.result.lifestyleCare') + a.lifestyle)
    if (a.emotional)
      parts.push(t('menus.outpatient.aiAssist.tcm.result.emotionalCare') + a.emotional)
    if (a.followUp)
      parts.push(t('menus.outpatient.aiAssist.tcm.result.followUpAdvice') + a.followUp)
    const value = parts.join('\n')
    if (value) {
      emit('adopt', 'advice', value)
      ElMessage.success(t('menus.outpatient.aiAssist.adopted'))
    }
  }
</script>

<style scoped lang="scss">
  .ai-assist-panel {
    height: 100%;
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    background: var(--el-bg-color);
    .panel-header {
      display: flex;
      flex-direction: column;
      gap: 8px;
      padding: 12px 16px;
      border-bottom: 1px solid var(--el-border-color-lighter);
      .header-left {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        .ai-logo {
          display: block;
          width: 112px;
          height: auto;
          max-width: 100%;
          object-fit: contain;
        }
      }
      .header-info {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 2px 8px;
        .title {
          font-size: 15px;
          font-weight: 600;
        }
        .model-selector {
          font-size: 12px;
          color: var(--el-color-primary);
        }
        .model-caption {
          flex-basis: 100%;
        }
      }
    }
    .content-container {
      flex: 1;
      min-height: 0;
      overflow: hidden;
      padding: 16px;
      .tcm-config-section {
        background: var(--el-fill-color-lighter);
        border: 1px solid var(--el-border-color-lighter);
        border-radius: 8px;
        padding: 14px;
        margin-bottom: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;

        .completeness-checks {
          display: flex;
          flex-direction: column;
          gap: 6px;
          padding-bottom: 10px;
          border-bottom: 1px solid var(--el-border-color-lighter);

          .check-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            color: var(--el-text-color-secondary);
            padding: 4px 8px;
            border-left: 3px solid var(--el-border-color);
            border-radius: 2px;

            &.passed {
              color: var(--el-text-color-primary);
              border-left-color: var(--el-color-success);
            }

            .check-icon {
              font-size: 18px;
              color: var(--el-border-color);
            }

            &.passed .check-icon {
              color: var(--el-color-success);
            }
          }
        }

        .tcm-config-row {
          display: flex;
          align-items: flex-start;
          gap: 8px;

          .config-label {
            font-size: 13px;
            color: var(--el-text-color-regular);
            white-space: nowrap;
            line-height: 28px;
            min-width: 40px;
          }

          .treatment-tags {
            flex: 1;
            :deep(.el-checkbox-group) {
              display: flex;
              flex-wrap: wrap;
              gap: 4px;
            }
            :deep(.el-checkbox) {
              margin-right: 0;
            }
          }
        }
      }
      .welcome-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 20px;
        text-align: center;
        .welcome-icon {
          font-size: 48px;
          color: var(--el-color-primary);
          margin-bottom: 16px;
          opacity: 0.6;
        }
        h3 {
          font-size: 18px;
          margin: 0 0 8px;
        }
        p {
          font-size: 14px;
          color: var(--el-text-color-secondary);
          margin: 0;
        }
      }
      .thinking-section {
        background: var(--el-fill-color);
        border: 1px solid var(--el-border-color-lighter);
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 16px;
        .thinking-header {
          display: flex;
          align-items: center;
          gap: 8px;
          font-size: 14px;
          color: var(--el-text-color-secondary);
          cursor: pointer;
          user-select: none;
          &:hover {
            color: var(--el-text-color-primary);
          }
          .pulse {
            animation: pulse 1.5s ease-in-out infinite;
          }
          .toggle-icon {
            margin-left: auto;
            font-size: 18px;
            transition: transform 0.3s;
          }
        }
        .thinking-content {
          max-height: 400px;
          overflow: hidden;
          transition: max-height 0.3s;
          margin-top: 8px;
          &.collapsed {
            max-height: 60px;
            overflow: hidden;
          }
          pre {
            margin: 0;
            font-size: 13px;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
            font-family: inherit;
            color: var(--el-text-color-regular);
          }
        }
      }
      .result-section {
        background: var(--el-bg-color);
        border: 1px solid var(--el-border-color-lighter);
        border-radius: 8px;
        margin-bottom: 12px;
        overflow: hidden;
        .section-header {
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 10px 12px;
          background: var(--el-fill-color-lighter);
          border-bottom: 1px solid var(--el-border-color-lighter);
          .section-title {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 14px;
            font-weight: 500;
            flex: 1;
            min-width: 0;
            .title-content {
              display: flex;
              align-items: center;
              gap: 6px;
              white-space: nowrap;
            }
            .group-tag {
              margin-left: 0;
            }
          }
        }
        .section-content {
          padding: 12px;
          .diagnosis-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed var(--el-border-color-lighter);
            &:last-child {
              border-bottom: none;
            }
            .item-name {
              font-size: 14px;
              flex: 1;
              min-width: 0;
            }
            .item-right {
              display: flex;
              align-items: center;
              gap: 6px;
              flex-shrink: 0;
            }
          }
          .exam-item {
            display: flex;
            flex-direction: column;
            padding: 8px 0;
            border-bottom: 1px dashed var(--el-border-color-lighter);
            &:last-child {
              border-bottom: none;
            }
            .exam-main {
              display: flex;
              align-items: center;
              justify-content: space-between;
              .item-right {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-shrink: 0;
              }
            }
            .item-name {
              font-size: 14px;
              flex: 1;
              min-width: 0;
            }
            .exam-reason {
              font-size: 12px;
              color: var(--el-text-color-secondary);
              margin-top: 4px;
              .reason-label {
                color: var(--el-text-color-placeholder);
              }
            }
          }
          .inquiry-item {
            display: flex;
            align-items: flex-start;
            gap: 4px;
            font-size: 13px;
            color: var(--el-text-color-regular);
            line-height: 1.6;
            padding: 6px 0;
            border-bottom: 1px dashed var(--el-border-color-lighter);
            &:last-child {
              border-bottom: none;
            }
            .inquiry-index {
              color: var(--el-color-primary);
              font-weight: 600;
              flex-shrink: 0;
            }
          }
          .drug-item {
            display: flex;
            flex-direction: column;
            padding: 8px 0;
            border-bottom: 1px dashed var(--el-border-color-lighter);
            &:last-child {
              border-bottom: none;
            }
            .drug-header {
              display: flex;
              flex-direction: column;
              align-items: flex-start;
              gap: 4px;

              :deep(.el-tag) {
                white-space: normal;
                height: auto;
                line-height: 1.4;
                padding: 4px 8px;
              }
            }
            .drug-name {
              font-size: 14px;
              font-weight: 500;
              word-break: break-all;
            }
            .drug-usage {
              font-size: 13px;
              color: var(--el-text-color-secondary);
              margin-top: 4px;
            }
            .drug-side-effects-wrapper {
              margin-top: 6px;
              .side-effects-toggle {
                display: flex;
                align-items: center;
                gap: 4px;
                font-size: 12px;
                color: var(--el-color-warning);
                cursor: pointer;
                padding: 4px 0;
                &:hover {
                  opacity: 0.8;
                }
                .side-effects-icon {
                  flex-shrink: 0;
                }
                .toggle-text {
                  flex: 1;
                }
                .toggle-arrow {
                  font-size: 14px;
                }
              }
              .side-effects-content {
                font-size: 12px;
                color: var(--el-color-warning);
                padding: 6px 8px;
                background: var(--el-color-warning-light-9);
                border-radius: 4px;
                margin-top: 4px;
                line-height: 1.5;
              }
            }
          }
          .drug-sub-section {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid var(--el-border-color-lighter);
            .sub-section-header {
              display: flex;
              align-items: center;
              gap: 6px;
              font-size: 13px;
              cursor: pointer;
              padding: 4px 0;
              user-select: none;
              .toggle-arrow {
                margin-left: auto;
                font-size: 14px;
              }
            }
            .sub-section-content {
              padding: 6px 0;
              .sub-item {
                font-size: 12px;
                color: var(--el-text-color-secondary);
                line-height: 1.6;
                padding: 3px 0;
              }
            }
            &.drug-rationale .sub-section-header {
              color: var(--el-color-primary);
            }
            &.drug-risks .sub-section-header {
              color: var(--el-color-warning);
            }
            &.drug-risks .risk-item {
              display: flex;
              align-items: flex-start;
              gap: 6px;
              font-size: 12px;
              color: var(--el-color-warning);
              line-height: 1.6;
              padding: 3px 0;
            }
            &.drug-antibiotic .sub-section-header {
              color: var(--el-color-info);
            }
            &.drug-antibiotic .antibiotic-item {
              display: flex;
              align-items: flex-start;
              gap: 6px;
              font-size: 12px;
              color: var(--el-color-info);
              line-height: 1.6;
              padding: 3px 0;
            }
          }
          &.advice-content .advice-item {
            font-size: 14px;
            line-height: 1.8;
            .advice-label {
              color: var(--el-text-color-secondary);
            }
          }
          .empty-content {
            text-align: center;
            color: var(--el-text-color-placeholder);
            font-size: 14px;
            padding: 8px 0;
          }
        }
      }
      .loading-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 20px;
        color: var(--el-text-color-secondary);
        .loading-icon {
          font-size: 32px;
          margin-bottom: 12px;
          animation: spin 1s linear infinite;
        }
      }
      .error-section {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px;
        background: var(--el-color-danger-light-9);
        border-radius: 8px;
        color: var(--el-color-danger);
        font-size: 14px;
      }
      // 中医结果展示样式
      .tcm-section {
        .tcm-syndrome-content,
        .tcm-plan-content {
          display: flex;
          flex-direction: column;
          gap: 6px;
        }
        .tcm-field {
          font-size: 14px;
          line-height: 1.8;
          .tcm-field-label {
            color: var(--el-text-color-secondary);
            margin-right: 4px;
            &::after {
              content: '：';
            }
          }
        }
        .tcm-herb-grid {
          display: grid;
          grid-template-columns: repeat(2, 1fr);
          gap: 8px;
          .tcm-herb-card {
            border: 1px solid var(--el-border-color-lighter);
            border-radius: 6px;
            padding: 8px;
            background: var(--el-fill-color-blank);
            transition: box-shadow 0.2s;
            &:hover {
              box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            }
            .herb-card-top {
              display: flex;
              align-items: center;
              gap: 4px;
              .herb-role-tag {
                flex-shrink: 0;
              }
              .herb-name {
                font-weight: 500;
                font-size: 13px;
              }
              .herb-dosage {
                color: var(--el-color-primary);
                font-size: 12px;
                margin-left: auto;
                flex-shrink: 0;
              }
            }
            .herb-card-effect {
              color: var(--el-text-color-secondary);
              font-size: 11px;
              margin-top: 4px;
              line-height: 1.4;
              overflow: hidden;
              text-overflow: ellipsis;
              display: -webkit-box;
              -webkit-line-clamp: 2;
              -webkit-box-orient: vertical;
            }
          }
        }
        .contraindication-item {
          display: flex;
          align-items: flex-start;
          gap: 6px;
          padding: 6px 0;
          font-size: 13px;
          color: var(--el-color-warning);
          .contra-icon {
            flex-shrink: 0;
            margin-top: 2px;
          }
          .contra-reason {
            color: var(--el-text-color-secondary);
            margin-left: 4px;
          }
        }
        .acupoint-item {
          display: flex;
          align-items: center;
          gap: 6px;
          padding: 6px 0;
          border-bottom: 1px dashed var(--el-border-color-lighter);
          font-size: 14px;
          flex-wrap: wrap;
          &:last-child {
            border-bottom: none;
          }
          .acupoint-index {
            color: var(--el-text-color-secondary);
            flex-shrink: 0;
          }
          .acupoint-name {
            font-weight: 500;
          }
          .acupoint-detail {
            color: var(--el-text-color-secondary);
            font-size: 13px;
          }
        }
        .tcm-raw-content {
          margin: 0;
          font-size: 13px;
          line-height: 1.6;
          white-space: pre-wrap;
          word-break: break-word;
          font-family: inherit;
          color: var(--el-text-color-regular);
        }
      }
    }
    .panel-footer {
      padding: 12px 16px;
      border-top: 1px solid var(--el-border-color-lighter);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      .el-button {
        width: 100%;
        max-width: 240px;
        .btn-model-tag {
          font-size: 11px;
          opacity: 0.7;
          margin-left: 6px;
        }
      }
    }
  }
  .model-caption {
    font-size: 10px;
    color: var(--el-text-color-secondary);
    margin-top: 2px;
  }
  .context-section {
    padding: 12px;
    margin-bottom: 16px;
    background: var(--el-fill-color-light);
    border: 1px solid var(--art-card-border);
    border-radius: 8px;
  }
  .context-heading {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-primary);
    margin-bottom: 10px;
  }
  .context-checks {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 4px;
  }
  .context-check {
    display: flex;
    align-items: center;
    gap: 4px;
    color: var(--el-text-color-placeholder);
    font-size: 11px;
  }
  .context-check.passed {
    color: var(--el-color-primary);
  }
  .context-section p {
    color: var(--el-text-color-secondary);
    font-size: 11px;
    margin: 10px 0 0;
    line-height: 1.6;
  }
  .welcome-features {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6px;
    margin-top: 16px;
  }
  .welcome-features span {
    padding: 4px 7px;
    border-radius: 4px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    font-size: 10px;
  }
  .raw-result {
    margin: 12px 0;
    border: 1px solid var(--art-card-border);
    border-radius: 8px;
    padding: 12px;
    color: var(--el-text-color-regular);
  }
  .raw-result summary {
    cursor: pointer;
    font-size: 12px;
    color: var(--el-color-primary);
  }
  .raw-result pre {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font: inherit;
    font-size: 13px;
    line-height: 1.8;
    margin: 12px 0 0;
  }
  .review-note {
    margin: 0;
    color: var(--el-text-color-secondary);
    font-size: 10px;
    line-height: 1.6;
    text-align: center;
  }
  .evidence-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 12px;
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
  }
  .evidence-item a {
    color: var(--el-color-primary);
  }
  .diagnosis-detail {
    min-width: 0;
    flex: 1;
  }
  .clinical-reason {
    margin: 6px 0 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    line-height: 1.6;
    overflow-wrap: anywhere;
  }
  .examination-item + .examination-item {
    margin-top: 12px;
  }
  .examination-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 13px;
  }
  .evidence-item small {
    color: var(--el-text-color-secondary);
  }
  // 下拉菜单中的提供商选项样式
  :deep(.provider-option) {
    display: flex;
    flex-direction: column;
    gap: 2px;
    .provider-name {
      font-size: 13px;
      font-weight: 500;
    }
    .provider-desc {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }
  :deep(.el-dropdown-menu__item.is-active) {
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }
  @keyframes pulse {
    0%,
    100% {
      opacity: 1;
    }
    50% {
      opacity: 0.5;
    }
  }
  @keyframes spin {
    from {
      transform: rotate(0deg);
    }
    to {
      transform: rotate(360deg);
    }
  }
</style>
