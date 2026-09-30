<template>
  <ArtSearchBar
    ref="searchBarRef"
    v-model="formData"
    :items="formItems"
    @reset="handleReset"
    @search="handleSearch"
  />
</template>

<script setup lang="ts">
  interface Props {
    modelValue: Record<string, any>
  }
  interface Emits {
    (e: 'update:modelValue', value: Record<string, any>): void
    (e: 'search', params: Record<string, any>): void
    (e: 'reset'): void
  }
  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const searchBarRef = ref()
  const formData = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val)
  })

  const formItems = computed(() => [
    {
      label: '诊所名称',
      key: 'name',
      type: 'input',
      placeholder: '请输入诊所名称',
      clearable: true
    },
    {
      label: '诊所类型',
      key: 'clinic_type',
      type: 'select',
      props: {
        placeholder: '请选择诊所类型',
        clearable: true,
        options: [
          { label: '综合诊所', value: 1 },
          { label: '中医诊所', value: 2 },
          { label: '中西医结合诊所', value: 3 },
          { label: '口腔诊所', value: 4 },
          { label: '美容诊所', value: 5 },
          { label: '社区卫生服务站', value: 6 },
          { label: '其他', value: 7 }
        ]
      }
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        clearable: true,
        options: [
          { label: '待提交', value: '0' },
          { label: '待审核', value: '1' },
          { label: '审核中', value: '2' },
          { label: '已通过', value: '3' },
          { label: '已驳回', value: '4' },
          { label: '已停用', value: '5' },
          { label: '已注销', value: '6' }
        ]
      }
    }
  ])

  function handleReset() {
    emit('reset')
  }

  async function handleSearch() {
    await searchBarRef.value.validate()
    emit('search', formData.value)
  }
</script>
