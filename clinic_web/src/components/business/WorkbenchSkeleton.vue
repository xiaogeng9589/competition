<template>
  <!-- 左侧队列卡片骨架（药房 / 执行 / 收费通用） -->
  <div v-if="variant === 'queue'" class="wb-skeleton wb-skeleton--queue" aria-busy="true" aria-label="列表加载中">
    <div v-for="i in rows" :key="i" class="sk-queue-card">
      <div class="sk-row sk-between">
        <span class="sk-bar sk-w-36 sk-h-15" />
        <span class="sk-bar sk-w-28 sk-h-12" />
      </div>
      <span class="sk-bar sk-w-62 sk-h-12" />
      <div v-if="showProgress" class="sk-row sk-between sk-mt-2">
        <span class="sk-bar sk-w-52 sk-h-6 sk-round" />
        <span class="sk-bar sk-w-22 sk-h-11" />
      </div>
      <div v-else class="sk-row sk-between sk-mt-2">
        <span class="sk-bar sk-w-28 sk-h-12" />
        <span class="sk-pill sk-w-16" />
      </div>
    </div>
  </div>

  <!-- 药房右侧详情骨架 -->
  <div v-else-if="variant === 'pharmacy-detail'" class="wb-skeleton wb-skeleton--detail" aria-busy="true" aria-label="处方详情加载中">
    <section class="sk-card art-card-xs">
      <div class="sk-row sk-between">
        <div class="sk-col sk-gap-8 sk-flex-1">
          <span class="sk-bar sk-w-24 sk-h-20" />
          <span class="sk-bar sk-w-36 sk-h-12" />
        </div>
        <span class="sk-pill sk-w-14 sk-h-24" />
      </div>
      <div class="sk-grid-4">
        <div v-for="n in 4" :key="n" class="sk-col sk-gap-6">
          <span class="sk-bar sk-w-45 sk-h-11" />
          <span class="sk-bar sk-w-78 sk-h-14" />
        </div>
      </div>
      <div class="sk-banner" />
    </section>

    <section class="sk-card art-card-xs sk-flex-1">
      <div class="sk-row sk-between">
        <div class="sk-col sk-gap-8 sk-flex-1">
          <span class="sk-bar sk-w-20 sk-h-16" />
          <span class="sk-bar sk-w-44 sk-h-12" />
        </div>
        <span class="sk-bar sk-w-16 sk-h-20" />
      </div>
      <div class="sk-table-box">
        <div class="sk-table-head">
          <span class="sk-bar sk-w-24 sk-h-12" />
          <span class="sk-bar sk-w-30 sk-h-12" />
          <span class="sk-bar sk-w-12 sk-h-12" />
          <span class="sk-bar sk-w-14 sk-h-12" />
        </div>
        <div v-for="r in 4" :key="r" class="sk-table-row">
          <div class="sk-col sk-gap-6 sk-w-28">
            <span class="sk-bar sk-w-78 sk-h-14" />
            <span class="sk-bar sk-w-52 sk-h-11" />
          </div>
          <span class="sk-bar sk-w-32 sk-h-13" />
          <span class="sk-bar sk-w-10 sk-h-13" />
          <span class="sk-bar sk-w-12 sk-h-13" />
        </div>
      </div>
    </section>
  </div>

  <!-- 执行中栏详情骨架 -->
  <div v-else-if="variant === 'execution-detail'" class="wb-skeleton wb-skeleton--detail" aria-busy="true" aria-label="执行单详情加载中">
    <section class="sk-card art-card-xs">
      <div class="sk-row sk-gap-12">
        <span class="sk-avatar" />
        <div class="sk-col sk-gap-10 sk-flex-1">
          <div class="sk-row sk-between">
            <div class="sk-row sk-gap-8 sk-w-52">
              <span class="sk-bar sk-w-32 sk-h-18" />
              <span class="sk-pill sk-w-12" />
              <span class="sk-pill sk-w-14" />
            </div>
            <span class="sk-pill sk-w-20 sk-h-24" />
          </div>
          <div class="sk-row sk-gap-16">
            <span class="sk-bar sk-w-26 sk-h-12" />
            <span class="sk-bar sk-w-20 sk-h-12" />
            <span class="sk-bar sk-w-22 sk-h-12" />
          </div>
          <div class="sk-banner" />
        </div>
      </div>
    </section>

    <section class="sk-card art-card-xs sk-flex-1">
      <div class="sk-row sk-between">
        <div class="sk-col sk-gap-6 sk-flex-1">
          <span class="sk-bar sk-w-24 sk-h-16" />
          <span class="sk-bar sk-w-48 sk-h-12" />
        </div>
        <span class="sk-pill sk-w-16 sk-h-28" />
      </div>
      <div class="sk-table-box">
        <div class="sk-table-head">
          <span class="sk-bar sk-w-24 sk-h-12" />
          <span class="sk-bar sk-w-22 sk-h-12" />
          <span class="sk-bar sk-w-22 sk-h-12" />
          <span class="sk-bar sk-w-18 sk-h-12" />
        </div>
        <div v-for="r in 4" :key="r" class="sk-table-row">
          <div class="sk-row sk-gap-10 sk-w-28">
            <span class="sk-checkbox" />
            <span class="sk-bar sk-w-72 sk-h-14" />
          </div>
          <span class="sk-bar sk-w-22 sk-h-13" />
          <span class="sk-bar sk-w-20 sk-h-13" />
          <div class="sk-col sk-gap-6 sk-w-18">
            <span class="sk-bar sk-w-68 sk-h-12" />
            <span class="sk-bar sk-w-100 sk-h-6 sk-round" />
          </div>
        </div>
      </div>
    </section>
  </div>

  <!-- 执行右栏时间轴骨架 -->
  <div v-else-if="variant === 'timeline'" class="wb-skeleton wb-skeleton--timeline" aria-busy="true" aria-label="执行记录加载中">
    <div v-for="i in rows" :key="i" class="sk-timeline-node">
      <span class="sk-timeline-dot" />
      <div class="sk-timeline-card">
        <div class="sk-row sk-between">
          <span class="sk-pill sk-w-28" />
          <span class="sk-bar sk-w-32 sk-h-11" />
        </div>
        <span class="sk-bar sk-w-48 sk-h-13" />
        <div class="sk-row sk-gap-6">
          <span class="sk-pill sk-w-36" />
          <span class="sk-pill sk-w-28" />
        </div>
      </div>
    </div>
  </div>

  <!-- 收费中栏账单骨架 -->
  <div v-else-if="variant === 'bill-detail'" class="wb-skeleton wb-skeleton--bill" aria-busy="true" aria-label="收费明细加载中">
    <div class="sk-context-bar">
      <div class="sk-row sk-gap-10 sk-flex-1">
        <span class="sk-circle" />
        <span class="sk-bar sk-w-16 sk-h-16" />
        <span class="sk-bar sk-w-12 sk-h-12" />
        <span class="sk-bar sk-w-32 sk-h-12" />
      </div>
      <span class="sk-bar sk-w-18 sk-h-12" />
    </div>

    <div class="sk-row sk-gap-10">
      <span class="sk-input sk-flex-1" />
      <span class="sk-pill sk-w-16 sk-h-34" />
    </div>

    <div class="sk-row sk-gap-8">
      <span class="sk-pill sk-w-18 sk-h-26" />
      <span class="sk-pill sk-w-20 sk-h-26" />
      <span class="sk-pill sk-w-16 sk-h-26" />
    </div>

    <div class="sk-table-box">
      <div class="sk-table-head">
        <span class="sk-bar sk-w-12 sk-h-12" />
        <span class="sk-bar sk-w-30 sk-h-12" />
        <span class="sk-bar sk-w-12 sk-h-12" />
        <span class="sk-bar sk-w-12 sk-h-12" />
        <span class="sk-bar sk-w-14 sk-h-12" />
      </div>
      <div v-for="r in 5" :key="r" class="sk-table-row">
        <span class="sk-pill sk-w-12" />
        <div class="sk-col sk-gap-6 sk-w-32">
          <span class="sk-bar sk-w-74 sk-h-14" />
          <span class="sk-bar sk-w-48 sk-h-11" />
        </div>
        <span class="sk-bar sk-w-10 sk-h-13" />
        <span class="sk-bar sk-w-10 sk-h-13" />
        <span class="sk-bar sk-w-14 sk-h-13" />
      </div>
    </div>
  </div>

  <!-- 收费右栏支付信息骨架 -->
  <div v-else-if="variant === 'sidebar-kv'" class="wb-skeleton wb-skeleton--kv" aria-busy="true" aria-label="支付信息加载中">
    <span class="sk-bar sk-w-32 sk-h-15 sk-mb-4" />
    <div v-for="i in rows" :key="i" class="sk-row sk-between sk-kv-row">
      <span class="sk-bar sk-w-32 sk-h-12" />
      <span class="sk-bar sk-w-38 sk-h-13" />
    </div>
  </div>

  <!-- 库存工作台全宽表格骨架 -->
  <div v-else-if="variant === 'table'" class="wb-skeleton wb-skeleton--table" aria-busy="true" aria-label="表格数据加载中">
    <div class="sk-table-head">
      <span class="sk-bar sk-w-28 sk-h-13" />
      <span class="sk-bar sk-w-14 sk-h-13" />
      <span class="sk-bar sk-w-14 sk-h-13" />
      <span class="sk-bar sk-w-14 sk-h-13" />
      <span class="sk-bar sk-w-10 sk-h-13" />
      <span class="sk-bar sk-w-10 sk-h-13" />
    </div>
    <div class="sk-table-body">
      <div v-for="r in rows" :key="r" class="sk-table-row">
        <div class="sk-col sk-gap-6 sk-w-28">
          <div class="sk-row sk-gap-8">
            <span class="sk-bar sk-w-62 sk-h-14" />
            <span class="sk-pill sk-w-20" />
          </div>
          <span class="sk-bar sk-w-78 sk-h-11" />
        </div>
        <span class="sk-bar sk-w-14 sk-h-13" />
        <div class="sk-col sk-gap-6 sk-w-14 sk-align-end">
          <span class="sk-bar sk-w-66 sk-h-14" />
          <span class="sk-bar sk-w-82 sk-h-11" />
        </div>
        <div class="sk-col sk-gap-6 sk-w-14 sk-align-end">
          <span class="sk-bar sk-w-58 sk-h-14" />
          <span class="sk-bar sk-w-72 sk-h-11" />
        </div>
        <span class="sk-pill sk-w-10" />
        <div class="sk-row sk-gap-8 sk-w-10 sk-justify-end">
          <span class="sk-bar sk-w-42 sk-h-13" />
          <span class="sk-bar sk-w-42 sk-h-13" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  defineOptions({ name: 'WorkbenchSkeleton' })

  withDefaults(
    defineProps<{
      variant:
        | 'queue'
        | 'pharmacy-detail'
        | 'execution-detail'
        | 'timeline'
        | 'bill-detail'
        | 'sidebar-kv'
        | 'table'
      rows?: number
      showProgress?: boolean
    }>(),
    {
      rows: 6,
      showProgress: false
    }
  )
</script>

<style scoped lang="scss">
  .wb-skeleton {
    --sk-base: color-mix(in srgb, var(--el-fill-color-darker) 65%, transparent);
    --sk-shine: color-mix(in srgb, var(--el-bg-color) 62%, transparent);
    --sk-surface: color-mix(in srgb, var(--el-fill-color-light) 48%, transparent);
    --sk-border: var(--el-border-color-lighter);
  }

  .sk-bar,
  .sk-pill,
  .sk-avatar,
  .sk-circle,
  .sk-checkbox,
  .sk-input,
  .sk-banner {
    display: inline-block;
    flex-shrink: 0;
    background: linear-gradient(90deg, var(--sk-base) 25%, var(--sk-shine) 50%, var(--sk-base) 75%);
    background-size: 220% 100%;
    animation: wb-shimmer 1.5s ease-in-out infinite;
  }

  .sk-bar {
    height: 13px;
    border-radius: 6px;
  }

  .sk-pill {
    height: 20px;
    border-radius: 999px;
  }

  .sk-avatar {
    width: 44px;
    height: 44px;
    border-radius: 12px;
  }

  .sk-circle {
    width: 24px;
    height: 24px;
    border-radius: 50%;
  }

  .sk-checkbox {
    width: 16px;
    height: 16px;
    border-radius: 4px;
  }

  .sk-input {
    height: 34px;
    border-radius: calc(var(--custom-radius) / 3 + 2px);
  }

  .sk-banner {
    width: 100%;
    height: 38px;
    border-radius: 8px;
  }

  .sk-round {
    border-radius: 999px;
  }

  .sk-row {
    display: flex;
    align-items: center;
  }

  .sk-col {
    display: flex;
    flex-direction: column;
  }

  .sk-between {
    justify-content: space-between;
  }

  .sk-justify-end {
    justify-content: flex-end;
  }

  .sk-align-end {
    align-items: flex-end;
  }

  .sk-flex-1 {
    flex: 1;
    min-width: 0;
  }

  .sk-gap-6 {
    gap: 6px;
  }

  .sk-gap-8 {
    gap: 8px;
  }

  .sk-gap-10 {
    gap: 10px;
  }

  .sk-gap-12 {
    gap: 12px;
  }

  .sk-gap-16 {
    gap: 16px;
  }

  .sk-mt-2 {
    margin-top: 2px;
  }

  .sk-mb-4 {
    margin-bottom: 4px;
  }

  .sk-h-6 {
    height: 6px;
  }

  .sk-h-11 {
    height: 11px;
  }

  .sk-h-12 {
    height: 12px;
  }

  .sk-h-13 {
    height: 13px;
  }

  .sk-h-14 {
    height: 14px;
  }

  .sk-h-15 {
    height: 15px;
  }

  .sk-h-16 {
    height: 16px;
  }

  .sk-h-18 {
    height: 18px;
  }

  .sk-h-20 {
    height: 20px;
  }

  .sk-h-24 {
    height: 24px;
  }

  .sk-h-26 {
    height: 26px;
  }

  .sk-h-28 {
    height: 28px;
  }

  .sk-h-34 {
    height: 34px;
  }

  .sk-w-10 {
    width: 10%;
  }

  .sk-w-12 {
    width: 12%;
  }

  .sk-w-14 {
    width: 14%;
  }

  .sk-w-16 {
    width: 16%;
  }

  .sk-w-18 {
    width: 18%;
  }

  .sk-w-20 {
    width: 20%;
  }

  .sk-w-22 {
    width: 22%;
  }

  .sk-w-24 {
    width: 24%;
  }

  .sk-w-26 {
    width: 26%;
  }

  .sk-w-28 {
    width: 28%;
  }

  .sk-w-30 {
    width: 30%;
  }

  .sk-w-32 {
    width: 32%;
  }

  .sk-w-36 {
    width: 36%;
  }

  .sk-w-38 {
    width: 38%;
  }

  .sk-w-42 {
    width: 42%;
  }

  .sk-w-44 {
    width: 44%;
  }

  .sk-w-45 {
    width: 45%;
  }

  .sk-w-48 {
    width: 48%;
  }

  .sk-w-52 {
    width: 52%;
  }

  .sk-w-58 {
    width: 58%;
  }

  .sk-w-62 {
    width: 62%;
  }

  .sk-w-66 {
    width: 66%;
  }

  .sk-w-68 {
    width: 68%;
  }

  .sk-w-72 {
    width: 72%;
  }

  .sk-w-74 {
    width: 74%;
  }

  .sk-w-78 {
    width: 78%;
  }

  .sk-w-82 {
    width: 82%;
  }

  .sk-w-100 {
    width: 100%;
  }

  /* 队列卡片骨架 */
  .wb-skeleton--queue {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 8px;
  }

  .sk-queue-card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px 13px;
    background: var(--sk-surface);
    border: 1px solid var(--sk-border);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  /* 详情骨架 */
  .wb-skeleton--detail {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    height: 100%;
    min-height: 0;
  }

  .sk-card {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 18px 20px;
  }

  .sk-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
  }

  /* 表格骨架容器 */
  .sk-table-box {
    overflow: hidden;
    border: 1px solid var(--sk-border);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .sk-table-head {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    background: var(--sk-surface);
    border-bottom: 1px solid var(--sk-border);
  }

  .sk-table-row {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 13px 16px;
    border-bottom: 1px solid var(--sk-border);

    &:last-child {
      border-bottom: 0;
    }
  }

  /* 时间轴骨架 */
  .wb-skeleton--timeline {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 14px;
  }

  .sk-timeline-node {
    display: flex;
    gap: 10px;
    align-items: flex-start;
  }

  .sk-timeline-dot {
    width: 10px;
    height: 10px;
    margin-top: 8px;
    background: var(--sk-base);
    border-radius: 50%;
    flex-shrink: 0;
  }

  .sk-timeline-card {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    background: var(--sk-surface);
    border: 1px solid var(--sk-border);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  /* 收费账单骨架 */
  .wb-skeleton--bill {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px;
  }

  .sk-context-bar {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: var(--sk-surface);
    border: 1px solid var(--sk-border);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  /* 收费右栏键值骨架 */
  .wb-skeleton--kv {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 14px;
  }

  .sk-kv-row {
    padding-bottom: 10px;
    border-bottom: 1px dashed var(--sk-border);

    &:last-child {
      border-bottom: 0;
    }
  }

  /* 库存全宽表格骨架 */
  .wb-skeleton--table {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
    border: 1px solid var(--sk-border);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .sk-table-body {
    flex: 1;
    overflow: hidden;
  }

  @keyframes wb-shimmer {
    0% {
      background-position: 100% 0;
    }

    100% {
      background-position: -100% 0;
    }
  }

  @media (width <= 900px) {
    .sk-grid-4 {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>
