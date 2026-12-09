<template>
  <div class="platform-page health-page">
    <!-- 整体状态横幅 -->
    <div class="status-banner art-card" :class="allHealthy ? 'is-ok' : 'is-warn'">
      <div class="banner-left">
        <span class="banner-icon">
          <ArtSvgIcon :icon="allHealthy ? 'ri:shield-check-fill' : 'ri:error-warning-fill'" />
        </span>
        <div>
          <h3>{{ allHealthy ? '所有核心服务运行正常' : '检测到部分组件异常，请及时排查' }}</h3>
          <p>
            应用版本：{{ health?.application.version || '—' }} · API 响应耗时：{{
              latencyMs !== null ? `${latencyMs} ms` : '—'
            }}
            <template v-if="health?.generated_at"> · 检测于 {{ health.generated_at }}</template>
          </p>
        </div>
      </div>
      <div class="banner-right">
        <ElTag :type="allHealthy ? 'success' : 'danger'" effect="dark" size="large">
          {{ allHealthy ? 'SLA 正常' : '告警中' }}
        </ElTag>
        <ElButton type="primary" plain :loading="loading" @click="probe">
          <ArtSvgIcon icon="ri:pulse-line" class="mr-1" />
          立即探活
        </ElButton>
      </div>
    </div>

    <!-- 4 核心组件卡片 -->
    <ElRow :gutter="16">
      <ElCol v-for="node in nodes" :key="node.key" :xs="24" :sm="12" :lg="6">
        <div class="node-card art-card" :class="node.ok ? 'is-ok' : 'is-err'">
          <div class="node-top">
            <span class="node-icon"><ArtSvgIcon :icon="node.icon" /></span>
            <ElTag :type="node.ok ? 'success' : 'danger'" size="small" effect="light">
              {{ node.statusText }}
            </ElTag>
          </div>
          <h4>{{ node.title }}</h4>
          <div class="node-metric">{{ node.metric }}</div>
          <p class="node-desc">{{ node.desc }}</p>
        </div>
      </ElCol>
    </ElRow>

    <!-- 多租户安全与合规边界矩阵 -->
    <section class="compliance-card art-card">
      <div class="section-head">
        <h3>平台治理与隐私隔离边界</h3>
        <ElTag type="success" effect="plain">强制中间件级拦截</ElTag>
      </div>
      <div class="compliance-grid">
        <div v-for="rule in complianceRules" :key="rule.title" class="rule-item">
          <span class="rule-icon"><ArtSvgIcon :icon="rule.icon" /></span>
          <div>
            <strong>{{ rule.title }}</strong>
            <p>{{ rule.desc }}</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
  import { fetchPlatformHealth, type PlatformHealth } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformHealth' })

  const loading = ref(false)
  const health = ref<PlatformHealth | null>(null)
  const latencyMs = ref<number | null>(null)

  const allHealthy = computed(() => {
    const h = health.value
    if (!h) return true
    return (
      h.application.status === 'ok' &&
      h.database.status === 'ok' &&
      h.redis.status === 'ok' &&
      h.queue.failed_jobs === 0
    )
  })

  const nodes = computed(() => {
    const h = health.value
    return [
      {
        key: 'app',
        title: 'Laravel 应用引擎',
        icon: 'ri:cpu-line',
        ok: h ? h.application.status === 'ok' : true,
        statusText: h?.application.status === 'ok' ? '健康' : h ? '异常' : '检测中',
        metric: h?.application.version || '—',
        desc: '核心 API 网关、鉴权守卫与多租户工作空间上下文服务。'
      },
      {
        key: 'db',
        title: 'MySQL 8.0 主库',
        icon: 'ri:database-2-line',
        ok: h ? h.database.status === 'ok' : true,
        statusText: h?.database.status === 'ok' ? '已连接' : h ? '异常' : '检测中',
        metric: h?.database.status === 'ok' ? 'SELECT 1 OK' : '连接中断',
        desc: '承载诊所主体、套餐版本快照、订阅账单与审计流水。'
      },
      {
        key: 'redis',
        title: 'Redis 7 缓存与广播',
        icon: 'ri:flashlight-line',
        ok: h ? h.redis.status === 'ok' : true,
        statusText: h?.redis.status === 'ok' ? '在线' : h ? '异常' : '检测中',
        metric: h?.redis.status === 'ok' ? 'PONG' : '无响应',
        desc: '支撑权限缓存、订阅权益实时失效与 Reverb 实时通信。'
      },
      {
        key: 'queue',
        title: '异步队列任务',
        icon: 'ri:stack-line',
        ok: h ? h.queue.failed_jobs === 0 : true,
        statusText: h && h.queue.failed_jobs > 0 ? '有积压' : '正常',
        metric: h ? `${h.queue.failed_jobs} 失败任务` : '—',
        desc: '处理通知分发、支付回调核销与超时订单关闭任务。'
      }
    ]
  })

  const complianceRules = [
    {
      icon: 'ri:lock-2-line',
      title: '零临床数据穿透隔离',
      desc: '平台超级管理员账号与诊所业务空间彻底隔离，后端接口拒绝平台账号访问患者档案、处方、病历及诊疗数据。'
    },
    {
      icon: 'ri:eye-off-line',
      title: '联系人信息默认脱敏',
      desc: '诊所负责人手机号在接口返回层统一掩码脱敏，满足基层医疗 SaaS 最小必要知情原则。'
    },
    {
      icon: 'ri:git-branch-line',
      title: '套餐版本不可变快照',
      desc: '发布新版本套餐不影响既有签约诊所与待支付订单，确保商业契约与功能模块精准一致。'
    },
    {
      icon: 'ri:file-shield-2-line',
      title: '事务级授权审计强一致',
      desc: '每次开通、换套餐、续期、暂停、临时授权与人工只读变更均在数据库事务内留存前后快照，审计失败自动回滚。'
    }
  ]

  async function probe() {
    loading.value = true
    const start = performance.now()
    try {
      health.value = await fetchPlatformHealth()
      latencyMs.value = Math.round(performance.now() - start)
    } finally {
      loading.value = false
    }
  }

  onMounted(probe)
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 16px;
    background: transparent;
  }

  .page-head {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 16px;
    align-items: center;
    justify-content: space-between;

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
    }

    p {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .banner-right {
    display: flex;
    gap: 10px;
    align-items: center;
  }

  .status-banner {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;

    &.is-ok {
      border-color: rgb(16 185 129 / 35%) !important;
    }

    &.is-warn {
      border-color: rgb(239 68 68 / 40%) !important;
    }
  }

  .banner-left {
    display: flex;
    gap: 14px;
    align-items: center;

    h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .banner-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    font-size: 24px;
    color: #10b981;
    background: rgb(16 185 129 / 12%);
    border-radius: 12px;
  }

  .status-banner.is-warn .banner-icon {
    color: #ef4444;
    background: rgb(239 68 68 / 12%);
  }

  .node-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    height: 100%;
    padding: 18px;
    margin-bottom: 12px;

    h4 {
      margin: 4px 0 0;
      font-size: 14px;
      font-weight: 600;
    }
  }

  .node-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .node-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    font-size: 18px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 10px;
  }

  .node-metric {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 20px;
    font-weight: 700;
    color: var(--el-text-color-primary);
  }

  .node-desc {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .compliance-card {
    padding: 20px;
  }

  .section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 700;
    }
  }

  .compliance-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 14px;
  }

  .rule-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 14px;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);

    strong {
      display: block;
      font-size: 13px;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 5px 0 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--el-text-color-secondary);
    }
  }

  .rule-icon {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    font-size: 17px;
    color: #059669;
    background: rgb(16 185 129 / 12%);
    border-radius: 9px;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>
