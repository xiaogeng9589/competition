<template>
  <div class="ai-disclaimer">
    <ElPopover trigger="click" placement="top" :width="280" title="AI 助手免责声明">
      <template #reference>
        <ElButton link size="small" class="disclaimer-trigger" aria-label="查看 AI 助手免责声明">
          <ArtSvgIcon icon="ri:information-fill" />AI 助手免责声明
        </ElButton>
      </template>
      <div class="disclaimer-copy">
        <p
          >本助手根据已提供的病历生成诊疗参考。AI
          输出可能存在错误或遗漏，信息不完整时尤其需要核实。</p
        >
        <p
          >生成内容不替代医生的独立判断。诊断、药品、剂量、配伍禁忌及医嘱，须由医生结合实际病情核对，必要时由药师审核后使用。</p
        >
        <p>点击“填入”仅将建议添加到病历草稿，不代表已确诊、审方通过或处方已开具。</p>
      </div>
    </ElPopover>
  </div>
</template>
<script setup lang="ts">
  import ArtSvgIcon from '@/components/core/base/art-svg-icon/index.vue'
</script>
<style scoped lang="scss">
  .ai-disclaimer {
    display: flex;
    justify-content: center;
    margin-top: 9px;
  }
  .disclaimer-trigger {
    color: var(--el-text-color-secondary);
    font-size: 11px;
    font-weight: 400;
    gap: 4px;
  }
  .disclaimer-copy {
    font-size: 12px;
    line-height: 1.8;
    color: var(--el-text-color-regular);
  }
  .disclaimer-copy p {
    margin: 0;
  }
  .disclaimer-copy p + p {
    margin-top: 8px;
  }
</style>
