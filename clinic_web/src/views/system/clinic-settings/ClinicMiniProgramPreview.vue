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
              <ArtSvgIcon v-if="activeView === 'detail'" icon="ri:arrow-left-s-line" />
            </span>
            <span class="wx-nav-title">{{
              activeView === 'home' ? clinic.name || '桂诊云诊所管家' : '诊所信息'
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
          <div v-if="activeView === 'home'" class="wx-page">
            <!-- 门店实景轮播封面 -->
            <div class="wx-hero-card">
              <div class="wx-hero-media">
                <template v-if="orderedPhotos.length">
                  <img
                    :src="activePhoto.url"
                    :alt="photoTypeLabel(activePhoto.type)"
                    class="wx-hero-img"
                  />
                  <span class="wx-photo-badge">{{ photoTypeLabel(activePhoto.type) }}</span>
                  <span class="wx-photo-counter"
                    >{{ currentSlide + 1 }}/{{ orderedPhotos.length }}</span
                  >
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
                <div v-else class="wx-hero-empty">
                  <ArtSvgIcon icon="ri:image-add-line" class="wx-hero-empty-icon" />
                  <span>上传诊所照片后实时展示门店实景</span>
                </div>
              </div>

              <div class="wx-clinic-body">
                <div class="wx-clinic-title-row">
                  <strong class="wx-clinic-name">{{ clinic.name || '示例诊所' }}</strong>
                  <span v-if="clinic.audit_status === 2" class="wx-verified-tag">
                    <ArtSvgIcon icon="ri:verified-badge-fill" />已认证
                  </span>
                </div>
                <p class="wx-clinic-addr">
                  <ArtSvgIcon icon="ri:map-pin-2-line" />
                  <span>{{ clinic.address || '暂未填写诊所地址' }}</span>
                </p>

                <div v-if="scopes.length" class="wx-scope-row">
                  <span v-for="item in scopes.slice(0, 6)" :key="item" class="wx-tag">
                    {{ item }}
                  </span>
                  <span v-if="scopes.length > 6" class="wx-tag">+{{ scopes.length - 6 }}</span>
                </div>

                <div class="wx-clinic-actions">
                  <span class="wx-btn-light"><ArtSvgIcon icon="ri:phone-line" />拨打电话</span>
                  <span class="wx-btn-light"><ArtSvgIcon icon="ri:file-copy-line" />复制地址</span>
                </div>

                <div class="wx-btn-primary">预约挂号</div>
              </div>
            </div>

            <!-- 在店医生（与真实小程序首页同步） -->
            <template v-if="previewDoctors.length">
              <div class="wx-section-head">
                <div class="wx-section-title-group">
                  <strong>在店医生</strong>
                  <small>{{ onDutyDoctorCount > 0 ? `${onDutyDoctorCount} 位今日在诊` : `共 ${previewDoctors.length} 位` }}</small>
                </div>
                <span>去挂号 ›</span>
              </div>
              <ElScrollbar class="wx-doctor-scroll">
                <div class="wx-doctor-track">
                  <div v-for="doc in previewDoctors" :key="doc.doctor_id" class="wx-doctor-card">
                    <div class="wx-doctor-photo-wrap">
                      <img
                        v-if="doc.avatar"
                        :src="doc.avatar"
                        :alt="doc.name"
                        class="wx-doctor-photo"
                      />
                      <div v-else class="wx-doctor-photo-fallback">
                        <span>{{ doc.name.slice(0, 1) || '医' }}</span>
                      </div>
                      <span class="wx-duty-badge" :class="doc.on_duty_today ? 'is-on' : 'is-off'">
                        <i v-if="doc.on_duty_today" class="wx-duty-dot" aria-hidden="true" />
                        {{ doc.on_duty_today ? '今日在诊' : '可预约' }}
                      </span>
                    </div>
                    <div class="wx-doctor-body">
                      <div class="wx-doctor-top">
                        <strong>{{ doc.name }}</strong>
                        <span>¥{{ doc.fee }}</span>
                      </div>
                      <div class="wx-doctor-meta">
                        <span class="wx-tag">{{ doc.dept_name }}</span>
                        <small>{{ doc.title || '执业医师' }}</small>
                      </div>
                      <div class="wx-doctor-btn">预约</div>
                    </div>
                  </div>
                </div>
              </ElScrollbar>
            </template>

            <!-- 我的就诊 -->
            <div class="wx-section-head">
              <strong>我的就诊</strong>
              <span>全部 ›</span>
            </div>
            <div class="wx-card wx-queue-card">
              <div class="wx-queue-box">
                <small>排队号</small>
                <strong>A08</strong>
              </div>
              <div class="wx-queue-info">
                <div class="wx-queue-top">
                  <strong>林医生 · {{ scopes[0] || '全科' }}</strong>
                  <span class="wx-status-tag">候诊中</span>
                </div>
                <p>今日上午 · 前方 2 人候诊</p>
              </div>
            </div>

            <!-- 常用服务 4×2 宫格（还原患者端小程序） -->
            <div class="wx-section-head">
              <strong>常用服务</strong>
            </div>
            <div class="wx-card wx-service-card">
              <div class="wx-service-grid">
                <div v-for="srv in services" :key="srv.name" class="wx-service-item">
                  <span class="wx-service-icon" :class="`tone-${srv.tone}`">{{ srv.char }}</span>
                  <span class="wx-service-name">{{ srv.name }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- 诊所详情视图 -->
          <div v-else class="wx-page">
            <div class="wx-card wx-detail-card">
              <div class="wx-clinic-title-row">
                <strong class="wx-clinic-name">{{ clinic.name || '示例诊所' }}</strong>
                <span v-if="clinic.medical_institution_code?.trim()" class="wx-medicare-tag">
                  医保定点
                </span>
              </div>

              <div v-if="scopes.length" class="wx-scope-row">
                <span v-for="item in scopes" :key="item" class="wx-tag">{{ item }}</span>
              </div>

              <div class="wx-detail-list">
                <div class="wx-detail-row">
                  <span class="wx-detail-label">诊所地址</span>
                  <span class="wx-detail-value">{{ clinic.address || '未填写' }}</span>
                </div>
                <div class="wx-detail-row">
                  <span class="wx-detail-label">联系电话</span>
                  <span class="wx-detail-value">{{ clinic.phone || '暂未提供' }}</span>
                </div>
                <div class="wx-detail-row">
                  <span class="wx-detail-label">营业时间</span>
                  <span class="wx-detail-value">{{ clinic.hours || '08:30 - 18:00' }}</span>
                </div>
                <div v-if="clinic.medical_institution_code?.trim()" class="wx-detail-row">
                  <span class="wx-detail-label">定点机构码</span>
                  <span class="wx-detail-value is-mono">{{ clinic.medical_institution_code }}</span>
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
            </div>

            <!-- 门店实景相册 -->
            <div class="wx-section-head">
              <strong>门店环境</strong>
              <span>{{ orderedPhotos.length }} 张</span>
            </div>
            <div class="wx-card wx-gallery-card">
              <div v-if="orderedPhotos.length" class="wx-gallery-grid">
                <div v-for="photo in orderedPhotos" :key="photo.url" class="wx-gallery-item">
                  <img :src="photo.url" :alt="photoTypeLabel(photo.type)" />
                  <span>{{ photoTypeLabel(photo.type) }}</span>
                </div>
              </div>
              <p v-else class="wx-gallery-empty">暂未上传门店照片</p>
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
            <ArtSvgIcon icon="ri:file-list-3-line" />
            <span>就诊</span>
          </span>
          <span class="wx-tab-item">
            <ArtSvgIcon icon="ri:heart-3-line" />
            <span>诊后</span>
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

  const services = [
    { name: '我的挂号', char: '号', tone: 'blue' },
    { name: '诊前补充', char: '诊', tone: 'orange' },
    { name: '健康档案', char: '档', tone: 'purple' },
    { name: '诊后服务', char: '护', tone: 'teal' },
    { name: '消息通知', char: '信', tone: 'blue' },
    { name: '诊所信息', char: '院', tone: 'green' },
    { name: 'AI 助手', char: 'AI', tone: 'gray' },
    { name: '检查报告', char: '报', tone: 'gray' }
  ] as const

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
    background: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 0 3px rgb(16 185 129 / 20%);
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
    color: #1f2937;
    background: linear-gradient(180deg, #edf2fc 0%, #f4f7fc 120px, #f2f5fb 100%);
    border-radius: 28px;
  }

  .wx-top-chrome {
    flex-shrink: 0;
    background: #fff;
    border-bottom: 1px solid #e8edf5;
  }

  .wx-status-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 28px;
    padding: 0 16px;
    font-size: 11px;
    font-weight: 600;
    color: #1f2937;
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
    height: 36px;
    padding: 0 10px;
  }

  .wx-nav-left {
    display: flex;
    align-items: center;
    font-size: 18px;
    color: #1f2937;
  }

  .wx-nav-title {
    overflow: hidden;
    font-size: 13px;
    font-weight: 600;
    color: #1f2937;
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
    color: #1f2937;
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
    border: 1.5px solid #1f2937;
    border-radius: 50%;

    &::after {
      position: absolute;
      inset: 2px;
      content: '';
      background: #1f2937;
      border-radius: 50%;
    }
  }

  .wx-scroll {
    flex: 1;
    min-height: 0;
  }

  .wx-page {
    padding: 10px 11px 16px;
  }

  /* 首页顶部门店卡片 + 实景头图 */
  .wx-hero-card {
    margin-bottom: 10px;
    overflow: hidden;
    background: #fff;
    border: 1px solid rgb(93 135 255 / 9%);
    border-radius: 14px;
    box-shadow: 0 3px 11px rgb(30 64 175 / 5%);
  }

  .wx-hero-media {
    position: relative;
    width: 100%;
    height: 146px;
    overflow: hidden;
    background: #eef3ff;
  }

  .wx-hero-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .wx-photo-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    padding: 2px 8px;
    font-size: 10px;
    font-weight: 500;
    color: #fff;
    background: rgb(15 23 42 / 58%);
    backdrop-filter: blur(6px);
    border-radius: 999px;
  }

  .wx-photo-counter {
    position: absolute;
    right: 8px;
    bottom: 8px;
    padding: 1px 7px;
    font-size: 10px;
    color: #fff;
    background: rgb(15 23 42 / 55%);
    border-radius: 999px;
  }

  .wx-hero-dots {
    position: absolute;
    bottom: 9px;
    left: 50%;
    display: flex;
    gap: 5px;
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
    transition:
      width 0.18s ease,
      background-color 0.18s ease;

    &.is-active {
      width: 14px;
      background: #fff;
    }
  }

  .wx-hero-empty {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    font-size: 11px;
    color: #64748b;
    background: linear-gradient(145deg, #eef3ff 0%, #e4ecff 100%);
  }

  .wx-hero-empty-icon {
    font-size: 24px;
    color: #5d87ff;
  }

  .wx-clinic-body {
    padding: 12px;
  }

  .wx-clinic-title-row {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;
  }

  .wx-clinic-name {
    overflow: hidden;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.3;
    color: #1f2937;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .wx-verified-tag,
  .wx-medicare-tag {
    display: inline-flex;
    flex-shrink: 0;
    gap: 3px;
    align-items: center;
    padding: 2px 6px;
    font-size: 10px;
    font-weight: 600;
    color: #5d87ff;
    background: #eef3ff;
    border-radius: 6px;
  }

  .wx-clinic-addr {
    display: flex;
    gap: 4px;
    align-items: center;
    margin: 5px 0 0;
    font-size: 11px;
    color: #7987a1;

    span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-scope-row {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 8px;
  }

  .wx-tag {
    padding: 2px 7px;
    font-size: 10px;
    font-weight: 500;
    color: #4d5875;
    background: #f0f2f5;
    border-radius: 5px;
  }

  .wx-clinic-actions {
    display: flex;
    gap: 7px;
    margin-top: 9px;
  }

  .wx-btn-light {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 600;
    color: #5d87ff;
    background: #eef3ff;
    border-radius: 7px;
  }

  .wx-btn-primary {
    height: 36px;
    margin-top: 10px;
    font-size: 13px;
    font-weight: 600;
    line-height: 36px;
    color: #fff;
    text-align: center;
    background: linear-gradient(135deg, #5d87ff 0%, #4b74f5 100%);
    border-radius: 9px;
    box-shadow: 0 4px 10px rgb(93 135 255 / 24%);
  }

  /* 区块标题与卡片 */
  .wx-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 10px 2px 6px;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: #1f2937;
    }

    span {
      font-size: 11px;
      color: #5d87ff;
    }
  }

  .wx-card {
    padding: 11px;
    margin-bottom: 10px;
    background: #fff;
    border: 1px solid rgb(93 135 255 / 9%);
    border-radius: 12px;
    box-shadow: 0 3px 11px rgb(30 64 175 / 5%);
  }

  .wx-queue-card {
    display: flex;
    gap: 10px;
    align-items: center;
  }

  .wx-queue-box {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    align-items: center;
    min-width: 58px;
    padding-right: 10px;
    border-right: 1px solid #e8edf5;

    small {
      font-size: 10px;
      color: #7987a1;
    }

    strong {
      font-size: 20px;
      font-weight: 700;
      line-height: 1.15;
      color: #5d87ff;
    }
  }

  .wx-queue-info {
    flex: 1;
    min-width: 0;

    p {
      margin: 4px 0 0;
      font-size: 11px;
      color: #7987a1;
    }
  }

  .wx-queue-top {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;

    strong {
      overflow: hidden;
      font-size: 12px;
      color: #1f2937;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-status-tag {
    flex-shrink: 0;
    padding: 1px 6px;
    font-size: 10px;
    color: #5d87ff;
    background: #eef3ff;
    border-radius: 4px;
  }

  .wx-service-card {
    padding: 10px 6px;
  }

  .wx-service-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px 4px;
  }

  .wx-service-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: center;
  }

  .wx-service-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 10px;

    &.tone-green {
      color: #059669;
      background: #ecfdf5;
    }

    &.tone-blue {
      color: #5d87ff;
      background: #eef3ff;
    }

    &.tone-orange {
      color: #ea580c;
      background: #fff7ed;
    }

    &.tone-purple {
      color: #7c3aed;
      background: #f5f3ff;
    }

    &.tone-teal {
      color: #0891b2;
      background: #ecfeff;
    }

    &.tone-gray {
      color: #7987a1;
      background: #f0f2f5;
    }
  }

  .wx-service-name {
    font-size: 10px;
    color: #1f2937;
    white-space: nowrap;
  }

  /* 诊所详情视图 */
  .wx-detail-list {
    display: flex;
    flex-direction: column;
    margin-top: 12px;
  }

  .wx-detail-row {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    justify-content: space-between;
    padding: 8px 0;
    font-size: 11px;
    border-bottom: 1px solid #e8edf5;

    &:last-child {
      padding-bottom: 0;
      border-bottom: 0;
    }
  }

  .wx-detail-label {
    flex-shrink: 0;
    color: #7987a1;
  }

  .wx-detail-value {
    color: #1f2937;
    text-align: right;
    overflow-wrap: anywhere;

    &.is-mono {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }
  }

  .wx-gallery-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  .wx-gallery-item {
    position: relative;
    height: 82px;
    overflow: hidden;
    background: #eef3ff;
    border-radius: 8px;

    img {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    span {
      position: absolute;
      bottom: 4px;
      left: 4px;
      padding: 1px 6px;
      font-size: 9px;
      color: #fff;
      background: rgb(15 23 42 / 58%);
      border-radius: 4px;
    }
  }

  .wx-gallery-empty {
    margin: 0;
    font-size: 11px;
    color: #7987a1;
    text-align: center;
  }

  /* 小程序底部 TabBar */
  .wx-tabbar {
    display: grid;
    flex-shrink: 0;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    padding: 6px 4px 3px;
    background: #fff;
    border-top: 1px solid #e8edf5;
  }

  .wx-tab-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    align-items: center;
    padding: 0;
    font-size: 10px;
    color: #8c95a8;
    background: transparent;
    border: 0;

    :deep(svg) {
      font-size: 16px;
    }

    &.is-active {
      font-weight: 600;
      color: #5d87ff;
    }
  }

  button.wx-tab-item {
    cursor: pointer;
  }

  .wx-home-indicator {
    display: flex;
    flex-shrink: 0;
    justify-content: center;
    padding: 4px 0 6px;
    background: #fff;

    span {
      width: 96px;
      height: 4px;
      background: #cbd5e1;
      border-radius: 999px;
    }
  }

  .mp-preview-note {
    margin: 0;
    font-size: 11px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    text-align: center;
  }

  .wx-section-title-group {
    display: flex;
    gap: 5px;
    align-items: baseline;

    small {
      font-size: 10px;
      color: #7987a1;
    }
  }

  .wx-doctor-scroll {
    margin-bottom: 10px;
  }

  .wx-doctor-track {
    display: flex;
    gap: 8px;
    padding: 2px 1px 4px;
  }

  .wx-doctor-card {
    flex-shrink: 0;
    width: 112px;
    overflow: hidden;
    background: #fff;
    border: 1px solid rgb(93 135 255 / 9%);
    border-radius: 11px;
    box-shadow: 0 3px 10px rgb(30 64 175 / 5%);
  }

  .wx-doctor-photo-wrap {
    position: relative;
    width: 100%;
    height: 106px;
    overflow: hidden;
    background: #eef3ff;
  }

  .wx-doctor-photo {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .wx-doctor-photo-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    background: linear-gradient(145deg, #f0f5ff 0%, #e4ecff 100%);

    span {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 44px;
      height: 44px;
      font-size: 18px;
      font-weight: 700;
      color: #fff;
      background: linear-gradient(135deg, #5d87ff 0%, #4b74f5 100%);
      border-radius: 50%;
      box-shadow: 0 4px 10px rgb(93 135 255 / 26%);
    }
  }

  .wx-duty-badge {
    position: absolute;
    top: 6px;
    left: 6px;
    display: inline-flex;
    gap: 3px;
    align-items: center;
    padding: 2px 6px;
    font-size: 9px;
    font-weight: 600;
    color: #fff;
    border-radius: 999px;

    &.is-on {
      background: rgb(15 23 42 / 62%);
    }

    &.is-off {
      background: rgb(15 23 42 / 44%);
    }
  }

  .wx-duty-dot {
    width: 5px;
    height: 5px;
    background: #34d399;
    border-radius: 50%;
  }

  .wx-doctor-body {
    padding: 8px;
  }

  .wx-doctor-top {
    display: flex;
    gap: 4px;
    align-items: baseline;
    justify-content: space-between;

    strong {
      overflow: hidden;
      font-size: 12px;
      font-weight: 700;
      color: #1f2937;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    span {
      flex-shrink: 0;
      font-size: 10px;
      font-weight: 700;
      color: #5d87ff;
    }
  }

  .wx-doctor-meta {
    display: flex;
    gap: 4px;
    align-items: center;
    margin-top: 4px;

    small {
      overflow: hidden;
      font-size: 9px;
      color: #7987a1;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .wx-doctor-btn {
    height: 24px;
    margin-top: 7px;
    font-size: 10px;
    font-weight: 600;
    line-height: 24px;
    color: #5d87ff;
    text-align: center;
    background: #eef3ff;
    border-radius: 6px;
  }
</style>
