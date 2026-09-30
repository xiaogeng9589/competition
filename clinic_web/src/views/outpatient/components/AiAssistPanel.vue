<template>
  <div class="ai-assist-panel">
    <div class="panel-header">
      <div class="header-left">
        <div class="ai-logo">
          <ArtSvgIcon icon="ri:robot-2-line" />
        </div>
        <div class="header-info">
          <span class="title">{{ $t('menus.outpatient.aiAssist.title') }}</span>
          <ElDropdown trigger="click" @command="handleSwitchProvider">
            <span class="model-selector">
              {{ currentProviderLabel }}
              <ArtSvgIcon icon="ri:arrow-drop-down-line" class="dropdown-arrow" />
            </span>
            <template #dropdown>
              <ElDropdownMenu>
                <ElDropdownItem
                  v-for="p in providers"
                  :key="p.key"
                  :command="p.key"
                  :class="{ 'is-active': currentProvider === p.key }"
                >
                  <div class="provider-option">
                    <span class="provider-name">{{ p.name }}</span>
                    <span class="provider-desc">{{ p.description }}</span>
                  </div>
                </ElDropdownItem>
              </ElDropdownMenu>
            </template>
          </ElDropdown>
        </div>
      </div>
      <ElTag size="small" type="info">{{
        isStreaming
          ? $t('menus.outpatient.aiAssist.thinking')
          : $t('menus.outpatient.aiAssist.ready')
      }}</ElTag>
    </div>
    <div ref="contentRef" class="content-container">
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

      <div v-if="!hasContent && !loading" class="welcome-section">
        <div class="welcome-icon">
          <ArtSvgIcon icon="ri:brain-line" />
        </div>
        <h3>{{ $t('menus.outpatient.aiAssist.welcomeTitle') }}</h3>
        <p>{{ $t('menus.outpatient.aiAssist.welcomeDesc') }}</p>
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
        <div
          ref="thinkingRef"
          class="thinking-content"
          :class="{ collapsed: !showThinking && !isStreaming }"
        >
          <pre>{{ thinkingContent }}</pre>
        </div>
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
          <ElButton type="primary" size="small" plain @click="handleAdopt('diagnosis')">{{
            $t('menus.outpatient.aiAssist.adoptAll')
          }}</ElButton>
        </div>
        <div class="section-content">
          <div v-for="(item, idx) in resultData.diagnosis" :key="idx" class="diagnosis-item">
            <span class="item-name">{{ item.name || '-' }}</span>
            <div class="item-right">
              <ElTag :type="getProbabilityType(item.probability)" size="small">{{
                item.probability
              }}</ElTag>
              <ElButton type="primary" size="small" text @click="handleAdoptSingleDiagnosis(idx)">{{
                $t('menus.outpatient.aiAssist.adopt')
              }}</ElButton>
            </div>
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
      <div v-if="resultData && resultData.advice.medication" class="result-section">
        <div class="section-header">
          <div class="section-title">
            <ArtSvgIcon icon="ri:file-list-3-line" />
            <span>{{ $t('menus.outpatient.aiAssist.adviceSuggestion') }}</span>
          </div>
          <ElButton type="primary" size="small" plain @click="handleAdopt('advice')">{{
            $t('menus.outpatient.aiAssist.adopt')
          }}</ElButton>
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
            <ElButton type="primary" size="small" plain @click="handleAdoptTcmDiagnosis">{{
              $t('menus.outpatient.aiAssist.adopt')
            }}</ElButton>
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
            <ElButton type="primary" size="small" plain @click="handleAdoptTcmSyndrome">{{
              $t('menus.outpatient.aiAssist.adopt')
            }}</ElButton>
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
            <ElButton type="primary" size="small" plain @click="handleAdoptTcmPrescription">{{
              $t('menus.outpatient.aiAssist.adopt')
            }}</ElButton>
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
            <ElButton type="primary" size="small" plain @click="handleAdoptTcmAdvice">{{
              $t('menus.outpatient.aiAssist.adopt')
            }}</ElButton>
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

      <!-- 加载和错误状态 -->
      <div v-if="loading && !thinkingContent" class="loading-section">
        <ElIcon class="loading-icon"><Loading /></ElIcon>
        <span>{{ $t('menus.outpatient.aiAssist.connecting') }}</span>
      </div>
      <div v-if="errorMsg" class="error-section">
        <ArtSvgIcon icon="ri:error-warning-line" />
        <span>{{ errorMsg }}</span>
      </div>
    </div>
    <div class="panel-footer">
      <ElButton type="primary" :loading="loading" :disabled="!canGenerate" @click="handleGenerate">
        <ArtSvgIcon v-if="!loading" icon="ri:sparkling-line" />
        {{
          loading
            ? $t('menus.outpatient.aiAssist.analyzing')
            : isTcmMode
              ? $t('menus.outpatient.aiAssist.tcmAnalyze')
              : $t('menus.outpatient.aiAssist.analyze')
        }}
        <span v-if="isTcmMode && !loading" class="btn-model-tag">{{ currentProviderLabel }}</span>
      </ElButton>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick } from 'vue'
  import { useI18n } from 'vue-i18n'
  import { Loading } from '@element-plus/icons-vue'
  import { ElMessage } from 'element-plus'
  import {
    streamAiDiagnosis,
    type AiDiagnosisRequest,
    type AiProvider,
    type TcmResultData
  } from '@/api/ai'
  import { useUserStore } from '@/store/modules/user'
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
    diagnosis: Array<{ name: string; probability: string }>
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
  const contentRef = ref<HTMLElement>()
  const thinkingRef = ref<HTMLElement>()
  const loading = ref(false)
  const isStreaming = ref(false)
  const showThinking = ref(true)
  const thinkingContent = ref('')
  const resultContent = ref('')
  const resultData = ref<ResultData | null>(null)
  const tcmResultData = ref<TcmResultData | null>(null)
  const errorMsg = ref('')
  const expandedPanels = ref<Set<string>>(new Set())

  // AI 模型提供商
  const providers = ref<AiProvider[]>([
    { key: 'baichuan', name: 'Baichuan4-Turbo', description: '百川智能' },
    { key: 'baichuan_m3', name: 'Baichuan-M3 医疗模型', description: '百川智能 · 医疗专用' }
  ])
  const currentProvider = ref('baichuan')
  const currentProviderLabel = computed(() => {
    const p = providers.value.find((item) => item.key === currentProvider.value)
    return p ? p.name : 'Baichuan4-Turbo'
  })

  const handleSwitchProvider = (provider: string) => {
    if (loading.value) {
      ElMessage.warning(t('menus.outpatient.aiAssist.waitForCompletion'))
      return
    }
    currentProvider.value = provider
    const p = providers.value.find((item) => item.key === provider)
    ElMessage.success(t('menus.outpatient.aiAssist.switchedTo', { name: p?.name || provider }))
  }

  const hasContent = computed(
    () => thinkingContent.value || resultData.value || tcmResultData.value
  )
  const canGenerate = computed(() => {
    const result = props.patientId && props.medicalRecord?.chief_complaint
    console.log('[AI Debug] canGenerate computed:', {
      patientId: props.patientId,
      medicalRecord: props.medicalRecord,
      chief_complaint: props.medicalRecord?.chief_complaint,
      result
    })
    return result
  })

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
      const pipeLines = diagMatch[1].match(/([^|\n]+)\|(高|中|低)\|/g)
      pipeLines?.forEach((l) => {
        const parts = l.split('|')
        if (parts[0]?.trim() && parts[1]?.trim()) {
          result.diagnosis.push({ name: parts[0].trim(), probability: parts[1].trim() })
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
    console.log('[AI Debug] handleGenerate called', {
      canGenerate: canGenerate.value,
      patientId: props.patientId,
      patientAge: props.patientAge,
      visitRecordId: props.visitRecordId,
      medicalRecord: props.medicalRecord,
      historyRecords: props.historyRecords,
      isTcmMode: isTcmMode.value
    })
    if (!canGenerate.value) {
      ElMessage.warning(t('menus.outpatient.aiAssist.fillComplaintFirst'))
      return
    }
    loading.value = true
    isStreaming.value = true
    showThinking.value = true
    thinkingContent.value = ''
    resultContent.value = ''
    resultData.value = null
    tcmResultData.value = null
    errorMsg.value = ''
    expandedPanels.value.clear()

    const requestData: AiDiagnosisRequest = {
      patient_id: props.patientId!,
      patient_age: props.patientAge,
      visit_record_id: props.visitRecordId,
      provider: currentProvider.value as 'baichuan' | 'baichuan_m3',
      medical_record: props.medicalRecord || {},
      history_records: props.historyRecords || [],
      // 中医模式参数
      ...(isTcmMode.value && {
        mode: 'tcm' as const,
        tcm_school: tcmSchool.value,
        treatment_methods: treatmentMethods.value,
        herb_count_range: herbCountRange.value
      })
    }

    try {
      const token = userStore.accessToken || ''
      console.log('[AI Debug] Starting stream request', {
        requestData,
        token: token ? 'exists' : 'missing'
      })
      for await (const chunk of streamAiDiagnosis(requestData, token)) {
        console.log('[AI Debug] Received chunk', chunk)
        if (chunk.error) {
          errorMsg.value = chunk.error
          break
        }
        if (chunk.done) {
          console.log('[AI Debug] Stream done')
          break
        }
        if (chunk.reasoning) {
          thinkingContent.value += chunk.reasoning
          nextTick(() => {
            if (thinkingRef.value) {
              thinkingRef.value.scrollTop = thinkingRef.value.scrollHeight
            }
          })
        }
        if (chunk.content) {
          resultContent.value += chunk.content
          console.log('[AI Debug] Content accumulated, length:', resultContent.value.length)
          if (isTcmMode.value) {
            const parsed = parseTcmAiContent(resultContent.value)
            console.log('[AI Debug] TCM parsed result', parsed)
            if (
              parsed.diagnosis.tcmName ||
              parsed.diagnosis.westernName ||
              parsed.syndromeAnalysis.pathogenesis ||
              parsed.syndromeAnalysis.syndromeType ||
              parsed.herbPrescription ||
              parsed.acupuncturePlan
            ) {
              tcmResultData.value = parsed
            }
          } else {
            const parsed = parseAiContent(resultContent.value)
            console.log('[AI Debug] Western parsed result', parsed)
            if (
              parsed.diagnosis.length ||
              parsed.examination.length ||
              parsed.prescriptions.length ||
              parsed.advice.medication
            ) {
              resultData.value = parsed
            }
          }
        }
      }
      console.log('[AI Debug] Stream finished', {
        thinkingContent: thinkingContent.value.length,
        resultContent: resultContent.value.length,
        resultData: resultData.value,
        tcmResultData: tcmResultData.value
      })
      if (!resultData.value && !tcmResultData.value && thinkingContent.value) {
        if (isTcmMode.value) {
          const parsed = parseTcmAiContent(thinkingContent.value)
          if (
            parsed.diagnosis.tcmName ||
            parsed.diagnosis.westernName ||
            parsed.syndromeAnalysis.pathogenesis ||
            parsed.syndromeAnalysis.syndromeType
          ) {
            tcmResultData.value = parsed
          }
        } else {
          const parsed = parseAiContent(thinkingContent.value)
          if (
            parsed.diagnosis.length ||
            parsed.examination.length ||
            parsed.prescriptions.length ||
            parsed.advice.medication
          ) {
            resultData.value = parsed
          }
        }
      }
      if (thinkingContent.value && (resultData.value || tcmResultData.value))
        showThinking.value = false
    } catch (err: any) {
      errorMsg.value = err.message || t('menus.outpatient.aiAssist.serviceFailed')
    } finally {
      loading.value = false
      isStreaming.value = false
    }
  }

  const handleAdopt = (field: string, groupIdx?: number) => {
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
    display: flex;
    flex-direction: column;
    background: var(--el-bg-color);
    .panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      border-bottom: 1px solid var(--el-border-color-lighter);
      .header-left {
        display: flex;
        align-items: center;
        gap: 10px;
        .ai-logo {
          width: 36px;
          height: 36px;
          border-radius: 8px;
          background: linear-gradient(135deg, #409eff 0%, #79bbff 100%);
          display: flex;
          align-items: center;
          justify-content: center;
          color: #fff;
          font-size: 20px;
        }
        .header-info {
          display: flex;
          flex-direction: column;
          .title {
            font-size: 15px;
            font-weight: 600;
          }
          .model-selector {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            font-size: 12px;
            color: var(--el-color-primary);
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
            transition: background 0.2s;
            &:hover {
              background: var(--el-fill-color);
            }
            .dropdown-arrow {
              font-size: 14px;
            }
          }
        }
      }
    }
    .content-container {
      flex: 1;
      overflow-y: auto;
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
          overflow-y: auto;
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
      justify-content: center;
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
