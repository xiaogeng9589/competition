<template>
  <ElCard class="mb-4" shadow="never">
    <ArtSearchBar
      v-model="localForm"
      :items="searchSchemas"
      @search="handleSearch"
      @reset="handleReset"
    />
  </ElCard>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import ArtSearchBar from '@/components/core/forms/art-search-bar/index.vue'

  interface Props {
    modelValue: {
      name?: string
      status?: number
    }
  }

  interface Emits {
    (e: 'update:modelValue', value: Props['modelValue']): void
    (e: 'search', value: Props['modelValue']): void
    (e: 'reset'): void
  }

  const props = withDefaults(defineProps<Props>(), {
    modelValue: () => ({})
  })

  const emit = defineEmits<Emits>()

  // 使用 computed 属性实现双向绑定，避免循环更新
  const localForm = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val)
  })

  const searchSchemas = [
    {
      label: '药品名称',
      key: 'name',
      type: 'input',
      props: {
        placeholder: '请输入药品名称'
      },
      clearable: true
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态'
      },
      componentProps: {
        options: [
          { label: '上架', value: 1 },
          { label: '下架', value: 0 }
        ]
      }
    }
  ]

  const handleSearch = () => {
    emit('search', localForm.value)
  }

  const handleReset = () => {
    emit('reset')
  }
</script>

<style scoped>
  .mb-4 {
    margin-bottom: 16px;
  }
</style>
