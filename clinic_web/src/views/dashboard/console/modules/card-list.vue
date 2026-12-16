<template>
  <ElRow :gutter="16" class="kpi-row">
    <ElCol v-for="item in cards" :key="item.key" :xs="24" :sm="12" :md="6" :lg="6">
      <button
        type="button"
        class="kpi-card art-card"
        :class="`tone-${item.tone}`"
        @click="navigate(item.route)"
      >
        <div class="kpi-head">
          <span class="kpi-label">{{ item.label }}</span>
          <span class="kpi-icon-badge" :class="`tone-${item.tone}`">
            <ArtSvgIcon :icon="item.icon" />
          </span>
        </div>

        <div class="kpi-value-row" :class="{ 'is-colored': item.colorValue }">
          <span v-if="item.prefix" class="kpi-prefix">{{ item.prefix }}</span>
          <ArtCountTo
            class="kpi-number"
            :target="item.value"
            :decimals="item.decimals || 0"
            :duration="800"
          />
          <span v-if="item.unit" class="kpi-unit">{{ item.unit }}</span>
        </div>

        <div class="kpi-footer">
          <span class="kpi-sub">{{ item.subText }}</span>
          <span v-if="item.changeText" class="kpi-change" :class="item.changeTone">
            {{ item.changeText }}
          </span>
        </div>
      </button>
    </ElCol>
  </ElRow>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import { useRouter } from 'vue-router'
  import type { DashboardKpis } from '@/api/dashboard'

  const props = defineProps<{
    kpis: DashboardKpis
  }>()

  const router = useRouter()

  const formatChange = (pct: number) => {
    if (pct === 0) return { text: '持平', tone: 'is-muted' }
    return {
      text: `${pct > 0 ? '+' : ''}${pct}%`,
      tone: pct > 0 ? 'is-up' : 'is-down'
    }
  }

  const cards = computed(() => {
    const regChange = formatChange(props.kpis.register_change_pct)
    const revChange = formatChange(props.kpis.revenue_change_pct)
    const pendingTotal = props.kpis.pending_pharmacy_count + props.kpis.pending_execution_count
    const alertTotal = props.kpis.low_stock_count + props.kpis.expiry_alert_count

    return [
      {
        key: 'registers',
        label: '今日挂号 / 接诊',
        icon: 'ri:calendar-check-line',
        tone: 'blue',
        value: props.kpis.today_registers,
        decimals: 0,
        prefix: '',
        unit: '人次',
        colorValue: props.kpis.today_registers > 0,
        subText: `候诊 ${props.kpis.today_waiting} · 已接诊 ${props.kpis.today_visited}`,
        changeText: `较昨日 ${regChange.text}`,
        changeTone: regChange.tone,
        route: '/outpatient/manage'
      },
      {
        key: 'revenue',
        label: '今日实收营收',
        icon: 'ri:money-cny-circle-line',
        tone: 'emerald',
        value: props.kpis.today_revenue,
        decimals: 2,
        prefix: '¥',
        unit: '',
        colorValue: true,
        subText:
          props.kpis.unpaid_fee_count > 0
            ? `待收费 ${props.kpis.unpaid_fee_count} 笔`
            : '无待收费账单',
        changeText: `较昨日 ${revChange.text}`,
        changeTone: revChange.tone,
        route: '/finance/fee'
      },
      {
        key: 'workflow',
        label: '药房与执行待办',
        icon: 'ri:medicine-bottle-line',
        tone: 'amber',
        value: pendingTotal,
        decimals: 0,
        prefix: '',
        unit: '单',
        colorValue: pendingTotal > 0,
        subText: `药房待发 ${props.kpis.pending_pharmacy_count} · 待执行 ${props.kpis.pending_execution_count}`,
        changeText: pendingTotal > 0 ? '待处理' : '流转顺畅',
        changeTone: pendingTotal > 0 ? 'is-amber' : 'is-up',
        route:
          props.kpis.pending_pharmacy_count > 0 ? '/pharmacy/workbench' : '/execution/workbench'
      },
      {
        key: 'inventory',
        label: '库存与效期预警',
        icon: 'ri:alarm-warning-line',
        tone: 'rose',
        value: alertTotal,
        decimals: 0,
        prefix: '',
        unit: '项',
        colorValue: alertTotal > 0,
        subText: `低库存 ${props.kpis.low_stock_count} · 近效期 ${props.kpis.expiry_alert_count}`,
        changeText: alertTotal > 0 ? '需核查' : '状态良好',
        changeTone: alertTotal > 0 ? 'is-alert' : 'is-up',
        route: '/inventory/workbench'
      }
    ]
  })

  const navigate = (route: string) => {
    void router.push(route)
  }
</script>

<style scoped lang="scss">
  .kpi-row {
    margin-bottom: 0;
  }

  .kpi-card {
    --kpi-accent: var(--el-color-primary);

    position: relative;
    display: flex;
    flex-direction: column;
    gap: 10px;
    justify-content: space-between;
    width: 100%;
    min-height: 122px;
    padding: 18px 20px;
    margin-bottom: 16px;
    overflow: hidden;
    text-align: left;
    cursor: pointer;
    transition:
      transform 0.18s ease,
      border-color 0.18s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--kpi-accent) 38%, var(--art-card-border));
      transform: translateY(-1px);
    }

    &.tone-blue {
      --kpi-accent: #3b82f6;
    }

    &.tone-emerald {
      --kpi-accent: #10b981;
    }

    &.tone-amber {
      --kpi-accent: #f59e0b;
    }

    &.tone-rose {
      --kpi-accent: #ef4444;
    }
  }

  .kpi-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .kpi-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }

  .kpi-icon-badge {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    font-size: 22px;
    color: var(--kpi-accent);
    background: color-mix(in srgb, var(--kpi-accent) 12%, transparent);
    border-radius: 11px;
  }

  .kpi-value-row {
    display: flex;
    gap: 3px;
    align-items: baseline;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);

    &.is-colored {
      color: var(--kpi-accent);
    }
  }

  .kpi-prefix {
    font-size: 18px;
    font-weight: 600;
  }

  .kpi-number {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.02em;
  }

  .kpi-unit {
    margin-left: 2px;
    font-size: 12px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .kpi-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 10px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
  }

  .kpi-sub {
    color: var(--el-text-color-secondary);
  }

  .kpi-change {
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    border-radius: 999px;

    &.is-up {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }

    &.is-down {
      color: #dc2626;
      background: rgb(239 68 68 / 10%);
    }

    &.is-amber {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.is-alert {
      color: #dc2626;
      background: rgb(239 68 68 / 13%);
    }

    &.is-muted {
      padding: 0;
      font-weight: 500;
      color: var(--el-text-color-secondary);
      background: transparent;
    }
  }
</style>
