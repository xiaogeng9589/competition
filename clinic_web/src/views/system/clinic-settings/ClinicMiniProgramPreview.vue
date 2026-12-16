<template>
  <aside class="mp-preview-panel" aria-label="小程序门店装修实时预览">
    <div class="mp-preview-toolbar">
      <div class="mp-toolbar-title">
        <span class="live-dot" aria-hidden="true" />
        <strong>小程序门店预览</strong>
      </div>
      <div class="mp-view-switch" role="tablist" aria-label="预览页面切换">
        <button
          type="button"
          role="tab"
          :aria-selected="activeView === 'home'"
          class="view-tab"
          :class="{ 'is-active': activeView === 'home' }"
          @click="activeView = 'home'"
        >
          门店首页
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="activeView === 'detail'"
          class="view-tab"
          :class="{ 'is-active': activeView === 'detail' }"
          @click="activeView = 'detail'"
        >
          诊所详情
        </button>
      </div>
    </div>

    <div class="phone-chassis">
      <div class="phone-screen">
        <!-- 手机状态栏 + 微信原生导航栏 -->
        <div class="wx-top-chrome">
          <div class="wx-status-bar">
            <span class="wx-time">09:41</span>
            <span class="wx-notch" aria-hidden="true" />
            <div class="wx-signals" aria-hidden="true">
              <ArtSvgIcon icon="ri:signal-wifi-fill" />
              <ArtSvgIcon icon="ri:battery-2-charge-fill" />
            </div>
          </div>
          <div class="wx-nav-bar">
            <span class="wx-nav-left">
              <ArtSvgIcon
                v-if="activeView === 'detail'"
                icon="ri:arrow-left-s-line"
                class="wx-back-icon"
                @click="activeView = 'home'"
              />
            </span>
            <span class="wx-nav-title">{{
              activeView === 'home' ? clinic.name || '社区诊所' : '诊所环境'
            }}</span>
            <div class="wx-capsule" aria-hidden="true">
              <span class="wx-capsule-dots">•••</span>
              <span class="wx-capsule-split" />
              <span class="wx-capsule-circle" />
            </div>
          </div>
        </div>

        <!-- 小程序可滚动主体 -->
        <ElScrollbar class="wx-scroll" view-style="display: block">
          <!-- 首页视图（与重构后的患者端小程序 1:1 同步） -->
          <div v-if="activeView === 'home'" class="wx-page">
            <!-- 1. 顶部问候 + 消息提醒胶囊 -->
            <div class="wx-greet-row">
              <div class="wx-greet-left">
                <strong class="wx-greet-title">下午好，林晓</strong>
                <span class="wx-greet-sub">今天也要好好照顾自己</span>
              </div>
              <span class="wx-notify-pill">消息</span>
            </div>

            <!-- 2. 首屏诊所实景 Hero 轮播卡 -->
            <div class="wx-hero-photo-card">
              <template v-if="orderedPhotos.length">
                <img
                  :src="activePhoto.url"
                  :alt="photoTypeLabel(activePhoto.type)"
                  class="wx-hero-img"
                />
                <div class="wx-hero-scrim" />
                <div class="wx-hero-top">
                  <span class="wx-photo-badge">{{ photoTypeLabel(activePhoto.type) }}</span>
                  <button type="button" class="wx-detail-pill" @click="activeView = 'detail'">
                    诊所环境 ›
                  </button>
                </div>
                <div class="wx-hero-bottom">
                  <div class="wx-hero-info">
                    <strong class="wx-hero-name">{{ clinic.name || '示例诊所' }}</strong>
                    <div class="wx-hero-meta">
                      <span v-if="clinic.audit_status === 2" class="wx-trust-chip">✓ 已认证</span>
                      <span v-if="clinic.medical_institution_code?.trim()" class="wx-trust-chip">
                        医保定点
                      </span>
                      <span class="wx-live-pill">
                        <i class="wx-live-dot" aria-hidden="true" />
                        {{
                          onDutyDoctorCount > 0
                            ? `今日 ${onDutyDoctorCount} 位医生在诊`
                            : '查看营业时间'
                        }}
                      </span>
                    </div>
                  </div>
                  <span class="wx-photo-counter"
                    >{{ currentSlide + 1 }}/{{ orderedPhotos.length }}</span
                  >
                </div>
                <div v-if="orderedPhotos.length > 1" class="wx-hero-dots">
                  <button
                    v-for="(photo, idx) in orderedPhotos"
                    :key="photo.url"
                    type="button"
                    class="wx-dot"
                    :class="{ 'is-active': idx === currentSlide }"
                    :aria-label="`查看第 ${idx + 1} 张照片`"
                    @click="currentSlide = idx"
                  />
                </div>
              </template>
              <div v-else class="wx-hero-empty" @click="activeView = 'detail'">
                <div class="wx-hero-empty-top">
                  <span class="wx-empty-badge">{{ (clinic.name || '诊').slice(0, 1) }}</span>
                  <span class="wx-detail-pill is-light">诊所详情 ›</span>
                </div>
                <div class="wx-hero-empty-body">
                  <strong>{{ clinic.name || '示例诊所' }}</strong>
                  <span>上传诊所照片后实时展示门店实景</span>
                </div>
              </div>
            </div>

            <!-- 3. 紧凑单行候诊提醒条 -->
            <div class="wx-queue-strip">
              <div class="wx-queue-left">
                <i class="wx-queue-dot" aria-hidden="true" />
                <span>候诊提醒 · {{ scopes[0] || '全科' }} · 林医生 · 前方 2 人</span>
              </div>
              <span class="wx-queue-pill">A08 排队号</span>
            </div>

            <!-- 4. Bento 核心双列入口 -->
            <div class="wx-bento-grid">
              <div class="wx-bento-primary">
                <span class="wx-bento-icon">挂</span>
                <div class="wx-bento-bottom">
                  <div class="wx-bento-title-row">
                    <strong>预约挂号</strong>
                    <span>›</span>
                  </div>
                  <small>极速选医 · 免排队</small>
                </div>
              </div>
              <div class="wx-bento-side">
                <div class="wx-bento-sub is-peach">
                  <div class="wx-bento-sub-info">
                    <div class="wx-bento-sub-head">
                      <strong>AI 轻问诊</strong>
                      <em class="wx-free-pill">免费</em>
                    </div>
                    <small>智能分诊 · 在线答疑</small>
                  </div>
                  <span class="wx-sub-icon tone-orange">问</span>
                </div>
                <div class="wx-bento-sub">
                  <div class="wx-bento-sub-info">
                    <div class="wx-bento-sub-head">
                      <strong>健康档案</strong>
                    </div>
                    <small>就诊摘要与诊后医嘱</small>
                  </div>
                  <span class="wx-sub-icon tone-purple">档</span>
                </div>
              </div>
            </div>

            <!-- 5. 今日推荐医生 -->
            <template v-if="previewDoctors.length">
              <div class="wx-section-head">
                <div class="wx-section-title-group">
                  <strong>今日推荐医生</strong>
                  <small>{{
                    onDutyDoctorCount > 0
                      ? `${onDutyDoctorCount} 位今日在诊`
                      : `共 ${previewDoctors.length} 位`
                  }}</small>
                </div>
                <span>全部排班 ›</span>
              </div>
              <ElScrollbar class="wx-doctor-scroll">
                <div class="wx-doctor-track">
                  <div v-for="doc in previewDoctors" :key="doc.doctor_id" class="wx-doctor-card">
                    <div class="wx-doctor-top">
                      <img
                        v-if="doc.avatar"
                        :src="doc.avatar"
                        :alt="doc.name"
                        class="wx-doctor-avatar"
                      />
                      <span v-else class="wx-doctor-avatar is-fallback">
                        {{ doc.name.slice(0, 1) || '医' }}
                      </span>
                      <div class="wx-doctor-info">
                        <strong>{{ doc.name }}</strong>
                        <small>{{ doc.dept_name }} · {{ doc.title || '执业医师' }}</small>
                      </div>
                    </div>
                    <div class="wx-doctor-foot">
                      <div class="wx-doctor-price">
                        <strong>¥{{ doc.fee }}</strong>
                        <span>{{ doc.on_duty_today ? '今日在诊' : '可预约' }}</span>
                      </div>
                      <span class="wx-doctor-btn">预约</span>
                    </div>
                  </div>
                </div>
              </ElScrollbar>
            </template>

            <!-- 6. 快捷联系卡 -->
            <div class="wx-footer-card">
              <div class="wx-footer-head">
                <strong>{{ clinic.name || '示例诊所' }}</strong>
                <button type="button" class="wx-link-btn" @click="activeView = 'detail'">
                  详情与实景 ›
                </button>
              </div>
              <p class="wx-footer-addr">{{ clinic.address || '暂未填写诊所地址' }}</p>
              <div v-if="scopes.length" class="wx-scope-row">
                <span v-for="item in scopes.slice(0, 5)" :key="item" class="wx-scope-tag">
                  {{ item }}
                </span>
                <span v-if="scopes.length > 5" class="wx-scope-tag">+{{ scopes.length - 5 }}</span>
              </div>
            </div>
          </div>

          <!-- 诊所详情视图（通顶实景头图 + 悬浮信息卡 + 2×2 画廊） -->
          <div v-else class="wx-detail-page">
            <div class="wx-detail-hero">
              <img
                v-if="orderedPhotos.length"
                :src="orderedPhotos[0].url"
                :alt="photoTypeLabel(orderedPhotos[0].type)"
                class="wx-hero-img"
              />
              <div v-else class="wx-detail-hero-empty">
                <span>诊所门面与环境风采</span>
              </div>
              <div class="wx-detail-hero-scrim" />
              <span v-if="orderedPhotos.length" class="wx-detail-hero-count">
                实景 {{ orderedPhotos.length }} 张
              </span>
            </div>

            <div class="wx-detail-body">
              <div class="wx-detail-card">
                <strong class="wx-detail-name">{{ clinic.name || '示例诊所' }}</strong>
                <div class="wx-detail-badges">
                  <span v-if="clinic.audit_status === 2" class="wx-badge is-mint">✓ 已认证</span>
                  <span v-if="clinic.medical_institution_code?.trim()" class="wx-badge is-blue">
                    医保定点
                  </span>
                  <span v-for="item in scopes.slice(0, 6)" :key="item" class="wx-badge is-gray">
                    {{ item }}
                  </span>
                </div>

                <div class="wx-detail-list">
                  <div class="wx-detail-row">
                    <span class="wx-detail-label">营业时间</span>
                    <span class="wx-detail-value">{{ clinic.hours || '08:30 - 18:00' }}</span>
                  </div>
                  <div class="wx-detail-row">
                    <span class="wx-detail-label">诊所地址</span>
                    <span class="wx-detail-value">{{ clinic.address || '未填写' }}</span>
                  </div>
                  <div class="wx-detail-row">
                    <span class="wx-detail-label">联系电话</span>
                    <span class="wx-detail-value">{{ clinic.phone || '暂未提供' }}</span>
                  </div>
                  <div v-if="clinic.medical_institution_code?.trim()" class="wx-detail-row">
                    <span class="wx-detail-label">定点机构码</span>
                    <span class="wx-detail-value is-mono">{{
                      clinic.medical_institution_code
                    }}</span>
                  </div>
                  <div class="wx-detail-row">
                    <span class="wx-detail-label">执业资质</span>
                    <span class="wx-detail-value">
                      {{
                        clinic.audit_status === 2
                          ? '平台已核验营业执照'
                          : clinic.audit_status === 3
                            ? '资质待重新核验'
                            : '平台核验中'
                      }}
                    </span>
                  </div>
                </div>

                <div class="wx-detail-actions">
                  <span class="wx-pill-btn is-outline">拨打电话</span>
                  <span class="wx-pill-btn is-mint">复制地址</span>
                </div>
              </div>

              <!-- 2×2 门面与诊室实景相册 -->
              <div class="wx-section-head">
                <strong>门面与诊室实景</strong>
                <span>共 {{ orderedPhotos.length }} 张</span>
              </div>
              <div class="wx-gallery-card">
                <div v-if="orderedPhotos.length" class="wx-gallery-grid">
                  <div v-for="photo in orderedPhotos" :key="photo.url" class="wx-gallery-item">
                    <img :src="photo.url" :alt="photoTypeLabel(photo.type)" />
                    <span>{{ photoTypeLabel(photo.type) }}</span>
                  </div>
                </div>
                <p v-else class="wx-gallery-empty">暂未上传门店照片</p>
              </div>
            </div>
          </div>
        </ElScrollbar>

        <!-- 小程序底部 TabBar（与真实小程序 app.json 4 栏一致） -->
        <div class="wx-tabbar">
          <button
            type="button"
            class="wx-tab-item"
            :class="{ 'is-active': activeView === 'home' }"
            @click="activeView = 'home'"
          >
            <ArtSvgIcon icon="ri:home-4-line" />
            <span>首页</span>
          </button>
          <span class="wx-tab-item">
            <ArtSvgIcon icon="ri:stethoscope-line" />
            <span>就诊</span>
          </span>
          <span class="wx-tab-item">
            <ArtSvgIcon icon="ri:file-text-line" />
            <span>档案</span>
          </span>
          <button
            type="button"
            class="wx-tab-item"
            :class="{ 'is-active': activeView === 'detail' }"
            @click="activeView = 'detail'"
          >
            <ArtSvgIcon icon="ri:user-3-line" />
            <span>我的</span>
          </button>
        </div>
        <div class="wx-home-indicator" aria-hidden="true"><span /></div>
      </div>
    </div>

    <p class="mp-preview-note">
      修改执业科目、门店照片或医生个人形象照后，此处画面与患者端小程序同步更新。
    </p>
  </aside>
</template>

<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import {
    fetchClinicPortalDoctors,
    type ClinicPhoto,
    type ClinicProfileSettings,
    type PortalPreviewDoctor
  } from '@/api/clinic-settings'
  import { useUserStore } from '@/store/modules/user'

  const props = defineProps<{
    clinic: ClinicProfileSettings
    scopes: string[]
  }>()

  const userStore = useUserStore()
  const activeView = ref<'home' | 'detail'>('home')
  const currentSlide = ref(0)
  const previewDoctors = ref<PortalPreviewDoctor[]>([])

  const onDutyDoctorCount = computed(
    () => previewDoctors.value.filter((item) => item.on_duty_today).length
  )

  async function loadPreviewDoctors() {
    if (!props.clinic.id) return
    try {
      const res = await fetchClinicPortalDoctors(props.clinic.id)
      previewDoctors.value = res.doctors || []
    } catch {
      previewDoctors.value = []
    }
  }

  onMounted(() => {
    void loadPreviewDoctors()
  })

  watch(
    () => [props.clinic.id, userStore.info?.avatar],
    () => {
      void loadPreviewDoctors()
    }
  )

  const typeOrder: Record<ClinicPhoto['type'], number> = {
    front: 0,
    interior: 1,
    other: 2
  }

  const orderedPhotos = computed(() =>
    [...(props.clinic.clinic_photos || [])].sort((a, b) => typeOrder[a.type] - typeOrder[b.type])
  )

  watch(
    () => orderedPhotos.value.length,
    (len) => {
      if (len === 0) {
        currentSlide.value = 0
      } else if (currentSlide.value >= len) {
        currentSlide.value = len - 1
      }
    }
  )

  const activePhoto = computed(
    () => orderedPhotos.value[currentSlide.value] || orderedPhotos.value[0]
  )

  const photoTypeLabel = (type: ClinicPhoto['type']) =>
    type === 'front' ? '门面照片' : type === 'interior' ? '室内照片' : '其他照片'
</script>

<style scoped lang="scss">
  .mp-preview-panel {
    position: sticky;
    top: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
    padding: 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 4px);
  }

  .mp-preview-toolbar {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    width: 100%;
  }

  .mp-toolbar-title {
    display: flex;
    gap: 7px;
    align-items: center;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .live-dot {
    width: 7px;
    height: 7px;
    background: #00b894;
    border-radius: 50%;
    box-shadow: 0 0 0 3px rgb(0 184 148 / 22%);
  }

  .mp-view-switch {
    display: inline-flex;
    gap: 2px;
    padding: 2px;
    background: color-mix(in srgb, var(--el-color-primary) 9%, transparent);
    border-radius: 999px;
  }

  .view-tab {
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition:
      background-color 0.18s ease,
      color 0.18s ease;

    &.is-active {
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 4px rgb(15 23 42 / 10%);
    }
  }

  /* 智能手机外壳 */
  .phone-chassis {
    width: 304px;
    padding: 9px;
    background: linear-gradient(155deg, #2b3446 0%, #161d2b 52%, #242d3e 100%);
    border-radius: 36px;
    box-shadow:
      inset 0 1px 1px rgb(255 255 255 / 22%),
      0 18px 36px rgb(15 23 42 / 22%);
  }

  .phone-screen {
    display: flex;
    flex-direction: column;
    height: 586px;
    overflow: hidden;
    color: #1e293b;
    background: #f6f8f7;
    border-radius: 28px;
  }

  .wx-top-chrome {
    flex-shrink: 0;
    background: #f6f8f7;
  }

  .wx-status-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 28px;
    padding: 0 16px;
    font-size: 11px;
    font-weight: 600;
    color: #1e293b;
  }

  .wx-notch {
    width: 68px;
    height: 15px;
    background: #141a24;
    border-radius: 999px;
  }

  .wx-signals {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    font-size: 12px;
  }

  .wx-nav-bar {
    display: grid;
    grid-template-columns: 62px minmax(0, 1fr) 62px;
    align-items: center;
    height: 34px;
    padding: 0 10px;
  }

  .wx-nav-left {
    display: flex;
    align-items: center;
    font-size: 18px;
    color: #1e293b;
  }

  .wx-back-icon {
    cursor: pointer;
  }

  .wx-nav-title {
    overflow: hidden;
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
    text-align: center;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .wx-capsule {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    justify-content: center;
    justify-self: end;
    height: 22px;
    padding: 0 7px;
    background: rgb(255 255 255 / 85%);
    border: 1px solid #e2e8f0;
    border-radius: 999px;
  }

  .wx-capsule-dots {
    font-size: 10px;
    line-height: 1;
    color: #1e293b;
    letter-spacing: -1px;
  }

  .wx-capsule-split {
    width: 1px;
    height: 10px;
    background: #d7dbe5;
  }

  .wx-capsule-circle {
    position: relative;
    width: 10px;
    height: 10px;
    border: 1.5px solid #1e293b;
    border-radius: 50%;

    &::after {
      position: absolute;
      inset: 2px;
      content: '';
      background: #1e293b;
      border-radius: 50%;
    }
  }

  .wx-scroll {
    flex: 1;
    min-height: 0;
  }

  .wx-page {
    padding: 8px 12px 14px;
  }

  /* 1. 问候栏 */
  .wx-greet-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .wx-greet-left {
    display: flex;
    flex-direction: column;
  }

  .wx-greet-title {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.25;
  }

  .wx-greet-sub {
    margin-top: 2px;
    font-size: 10px;
    color: #64748b;
  }

  .wx-notify-pill {
    padding: 4px 10px;
    font-size: 10px;
    font-weight: 600;
    color: #1e293b;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 6%);
    border-radius: 999px;
    box-shadow: 0 2px 8px rgb(15 23 42 / 5%);
  }

  /* 2. 首屏诊所实景 Hero 轮播卡 */
  .wx-hero-photo-card {
    position: relative;
    width: 100%;
    height: 138px;
    margin-bottom: 10px;
    overflow: hidden;
    background: linear-gradient(145deg, #ecfdf5 0%, #d1fae5 100%);
    border-radius: 16px;
    box-shadow: 0 8px 20px -8px rgb(15 23 42 / 22%);
  }

  .wx-hero-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .wx-hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(
      180deg,
      rgb(15 23 42 / 14%) 0%,
      rgb(15 23 42 / 4%) 40%,
      rgb(15 23 42 / 74%) 100%
    );
    pointer-events: none;
  }

  .wx-hero-top {
    position: absolute;
    top: 8px;
    right: 8px;
    left: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .wx-photo-badge,
  .wx-detail-pill {
    padding: 2px 8px;
    font-size: 9px;
    font-weight: 500;
    color: #fff;
    background: rgb(15 23 42 / 44%);
    backdrop-filter: blur(6px);
    border: 0;
    border-radius: 999px;
  }

  .wx-detail-pill {
    cursor: pointer;

    &.is-light {
      color: #059669;
      background: rgb(255 255 255 / 80%);
      font-weight: 600;
    }
  }

  .wx-hero-bottom {
    position: absolute;
    right: 10px;
    bottom: 9px;
    left: 10px;
    display: flex;
    gap: 8px;
    align-items: flex-end;
    justify-content: space-between;
  }

  .wx-hero-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
  }

  .wx-hero-name {
    overflow: hidden;
    font-size: 14px;
    font-weight: 700;
    color: #fff;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .wx-hero-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    align-items: center;
  }

  .wx-trust-chip {
    padding: 1px 6px;
    font-size: 9px;
    font-weight: 600;
    color: #fff;
    background: rgb(255 255 255 / 22%);
    border-radius: 999px;
  }

  .wx-live-pill {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 1px 6px;
    font-size: 9px;
    font-weight: 600;
    color: #ecfdf5;
    background: rgb(0 184 148 / 34%);
    border-radius: 999px;
  }

  .wx-live-dot {
    width: 5px;
    height: 5px;
    background: #34d399;
    border-radius: 50%;
  }

  .wx-photo-counter {
    flex-shrink: 0;
    padding: 2px 6px;
    font-size: 9px;
    font-weight: 600;
    color: #fff;
    background: rgb(15 23 42 / 52%);
    border-radius: 999px;
  }

  .wx-hero-dots {
    position: absolute;
    top: 10px;
    left: 50%;
    display: flex;
    gap: 4px;
    transform: translateX(-50%);
  }

  .wx-dot {
    width: 5px;
    height: 5px;
    padding: 0;
    cursor: pointer;
    background: rgb(255 255 255 / 55%);
    border: 0;
    border-radius: 999px;

    &.is-active {
      width: 14px;
      background: #fff;
    }
  }

  .wx-hero-empty {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    padding: 12px;
    cursor: pointer;
  }

  .wx-hero-empty-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
  }

  .wx-empty-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    font-size: 15px;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, #00b894 0%, #10b981 100%);
    border-radius: 10px;
  }

  .wx-hero-empty-body {
    display: flex;
    flex-direction: column;
    gap: 3px;

    strong {
      font-size: 14px;
      color: #1e293b;
    }

    span {
      font-size: 10px;
      color: #059669;
    }
  }

  /* 3. 紧凑单行候诊提醒条 */
  .wx-queue-strip {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;
    padding: 8px 10px;
    margin-bottom: 10px;
    background: #fff;
    border: 1px solid rgb(16 185 129 / 18%);
    border-radius: 12px;
    box-shadow: 0 3px 10px -4px rgb(15 23 42 / 6%);
  }

  .wx-queue-left {
    display: flex;
    flex: 1;
    gap: 6px;
    align-items: center;
    min-width: 0;

    span {
      overflow: hidden;
      font-size: 10px;
      color: #334155;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-queue-dot {
    flex-shrink: 0;
    width: 6px;
    height: 6px;
    background: #00b894;
    border-radius: 50%;
  }

  .wx-queue-pill {
    flex-shrink: 0;
    padding: 2px 7px;
    font-size: 9px;
    font-weight: 700;
    color: #059669;
    background: #ecfdf5;
    border-radius: 999px;
  }

  /* 4. Bento 核心双列入口 */
  .wx-bento-grid {
    display: grid;
    grid-template-columns: 0.94fr 1.06fr;
    gap: 8px;
    margin-bottom: 12px;
  }

  .wx-bento-primary {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 112px;
    padding: 12px;
    color: #fff;
    background: linear-gradient(135deg, #00b894 0%, #10b981 55%, #34d399 100%);
    border-radius: 16px;
    box-shadow: 0 8px 18px -6px rgb(0 184 148 / 38%);
  }

  .wx-bento-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    font-size: 13px;
    font-weight: 700;
    background: rgb(255 255 255 / 22%);
    border-radius: 9px;
  }

  .wx-bento-bottom {
    display: flex;
    flex-direction: column;
    gap: 2px;

    small {
      font-size: 9px;
      color: rgb(255 255 255 / 88%);
    }
  }

  .wx-bento-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;

    strong {
      font-size: 13px;
      font-weight: 700;
    }
  }

  .wx-bento-side {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .wx-bento-sub {
    display: flex;
    flex: 1;
    gap: 6px;
    align-items: center;
    justify-content: space-between;
    padding: 9px 10px;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 5%);
    border-radius: 14px;
    box-shadow: 0 3px 10px -4px rgb(15 23 42 / 6%);

    &.is-peach {
      border-color: rgb(255 138 101 / 24%);
    }
  }

  .wx-bento-sub-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;

    small {
      overflow: hidden;
      font-size: 9px;
      color: #64748b;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-bento-sub-head {
    display: flex;
    gap: 4px;
    align-items: center;

    strong {
      font-size: 11px;
      font-weight: 700;
      color: #1e293b;
    }
  }

  .wx-free-pill {
    padding: 1px 5px;
    font-size: 8px;
    font-style: normal;
    font-weight: 700;
    color: #ea580c;
    background: #fff7ed;
    border-radius: 999px;
  }

  .wx-sub-icon {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    font-size: 11px;
    font-weight: 700;
    border-radius: 8px;

    &.tone-orange {
      color: #ff8a65;
      background: #fff7ed;
    }

    &.tone-purple {
      color: #7c69ef;
      background: #f5f3ff;
    }
  }

  /* 5. 今日推荐医生 */
  .wx-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 10px 2px 7px;

    strong {
      font-size: 12px;
      font-weight: 700;
      color: #1e293b;
    }

    span {
      font-size: 10px;
      font-weight: 600;
      color: #00b894;
    }
  }

  .wx-section-title-group {
    display: flex;
    gap: 6px;
    align-items: baseline;

    small {
      font-size: 9px;
      color: #64748b;
    }
  }

  .wx-doctor-scroll {
    margin-bottom: 10px;
  }

  .wx-doctor-track {
    display: inline-flex;
    gap: 8px;
    padding-bottom: 4px;
  }

  .wx-doctor-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 152px;
    padding: 10px;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 5%);
    border-radius: 14px;
    box-shadow: 0 3px 10px -4px rgb(15 23 42 / 6%);
  }

  .wx-doctor-top {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .wx-doctor-avatar {
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    object-fit: cover;
    border-radius: 50%;

    &.is-fallback {
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
      color: #00b894;
      background: #ecfdf5;
    }
  }

  .wx-doctor-info {
    display: flex;
    flex-direction: column;
    min-width: 0;

    strong {
      overflow: hidden;
      font-size: 11px;
      font-weight: 700;
      color: #1e293b;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    small {
      overflow: hidden;
      font-size: 9px;
      color: #64748b;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-doctor-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 7px;
    border-top: 1px solid #f1f5f9;
  }

  .wx-doctor-price {
    display: flex;
    gap: 4px;
    align-items: baseline;

    strong {
      font-size: 11px;
      font-weight: 700;
      color: #00b894;
    }

    span {
      font-size: 9px;
      color: #64748b;
    }
  }

  .wx-doctor-btn {
    padding: 3px 10px;
    font-size: 9px;
    font-weight: 600;
    color: #fff;
    background: #00b894;
    border-radius: 999px;
  }

  /* 6. 快捷联系卡 */
  .wx-footer-card {
    padding: 10px 11px;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 5%);
    border-radius: 14px;
  }

  .wx-footer-head {
    display: flex;
    align-items: center;
    justify-content: space-between;

    strong {
      font-size: 11px;
      font-weight: 700;
      color: #1e293b;
    }
  }

  .wx-link-btn {
    padding: 0;
    font-size: 10px;
    font-weight: 600;
    color: #00b894;
    cursor: pointer;
    background: transparent;
    border: 0;
  }

  .wx-footer-addr {
    margin: 4px 0 0;
    overflow: hidden;
    font-size: 10px;
    color: #64748b;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .wx-scope-row {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 6px;
  }

  .wx-scope-tag {
    padding: 2px 7px;
    font-size: 9px;
    color: #475569;
    background: #f6f8f7;
    border-radius: 999px;
  }

  /* 诊所详情视图 */
  .wx-detail-page {
    padding-bottom: 14px;
  }

  .wx-detail-hero {
    position: relative;
    width: 100%;
    height: 144px;
    overflow: hidden;
    background: linear-gradient(145deg, #d1fae5 0%, #ecfdf5 100%);
  }

  .wx-detail-hero-empty {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    font-size: 11px;
    font-weight: 600;
    color: #059669;
  }

  .wx-detail-hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgb(15 23 42 / 6%) 0%, rgb(15 23 42 / 35%) 100%);
  }

  .wx-detail-hero-count {
    position: absolute;
    right: 12px;
    bottom: 28px;
    padding: 2px 8px;
    font-size: 9px;
    font-weight: 600;
    color: #fff;
    background: rgb(15 23 42 / 52%);
    border-radius: 999px;
  }

  .wx-detail-body {
    position: relative;
    z-index: 2;
    padding: 0 11px;
    margin-top: -20px;
  }

  .wx-detail-card {
    padding: 13px 12px;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 5%);
    border-radius: 16px;
    box-shadow: 0 6px 18px -6px rgb(15 23 42 / 10%);
  }

  .wx-detail-name {
    display: block;
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
  }

  .wx-detail-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 7px;
  }

  .wx-badge {
    padding: 2px 7px;
    font-size: 9px;
    font-weight: 600;
    border-radius: 999px;

    &.is-mint {
      color: #059669;
      background: #ecfdf5;
    }

    &.is-blue {
      color: #2563eb;
      background: #eff6ff;
    }

    &.is-gray {
      font-weight: 500;
      color: #475569;
      background: #f1f5f9;
    }
  }

  .wx-detail-list {
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding-top: 9px;
    margin-top: 10px;
    border-top: 1px solid #f1f5f9;
  }

  .wx-detail-row {
    display: flex;
    gap: 10px;
    justify-content: space-between;
    font-size: 10px;
    line-height: 1.45;
  }

  .wx-detail-label {
    flex-shrink: 0;
    color: #64748b;
  }

  .wx-detail-value {
    color: #1e293b;
    text-align: right;

    &.is-mono {
      font-family: ui-monospace, monospace;
    }
  }

  .wx-detail-actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    margin-top: 11px;
  }

  .wx-pill-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 30px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 999px;

    &.is-outline {
      color: #1e293b;
      background: #fff;
      border: 1px solid #e2e8f0;
    }

    &.is-mint {
      color: #059669;
      background: #ecfdf5;
    }
  }

  .wx-gallery-card {
    padding: 9px;
    background: #fff;
    border: 1px solid rgb(15 23 42 / 5%);
    border-radius: 14px;
  }

  .wx-gallery-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 7px;
  }

  .wx-gallery-item {
    position: relative;
    height: 82px;
    overflow: hidden;
    background: #ecfdf5;
    border-radius: 10px;

    img {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    span {
      position: absolute;
      bottom: 5px;
      left: 5px;
      padding: 1px 6px;
      font-size: 9px;
      color: #fff;
      background: rgb(15 23 42 / 56%);
      border-radius: 999px;
    }
  }

  .wx-gallery-empty {
    margin: 0;
    padding: 14px 0;
    font-size: 11px;
    color: #94a3b8;
    text-align: center;
  }

  /* 底部 TabBar */
  .wx-tabbar {
    display: grid;
    flex-shrink: 0;
    grid-template-columns: repeat(4, 1fr);
    height: 46px;
    background: #fff;
    border-top: 1px solid #eef2f6;
  }

  .wx-tab-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    align-items: center;
    justify-content: center;
    padding: 0;
    font-size: 10px;
    color: #64748b;
    cursor: pointer;
    background: transparent;
    border: 0;

    :deep(svg) {
      font-size: 16px;
    }

    &.is-active {
      font-weight: 600;
      color: #00b894;
    }
  }

  .wx-home-indicator {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    height: 14px;
    background: #fff;

    span {
      width: 96px;
      height: 4px;
      background: #cbd5e1;
      border-radius: 999px;
    }
  }

  .mp-preview-note {
    max-width: 304px;
    margin: 0;
    font-size: 11px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    text-align: center;
  }
</style>
