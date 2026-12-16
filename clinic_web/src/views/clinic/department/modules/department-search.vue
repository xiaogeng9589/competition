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
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetClinicList } from '@/api/clinic'
  import { useI18n } from 'vue-i18n'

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
  const { t } = useI18n()

  const workspace = useWorkspaceStore()
  const searchBarRef = ref()
  const clinicOptions = ref<Array<{ label: string; value: number }>>([])

  const formData = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val)
  })

  onMounted(async () => {
    if (workspace.type === 'clinic') return
    try {
      const res = await fetchGetClinicList()
      clinicOptions.value = (res.list || []).map((item: any) => ({
        label: item.name,
        value: item.id
      }))
    } catch (error) {
      console.error('获取诊所列表失败:', error)
    }
  })

  const formItems = computed(() =>
    [
      {
        label: t('clinic.department.clinic'),
        key: 'clinic_id',
        type: 'select',
        props: {
          placeholder: t('clinic.department.selectClinic'),
          options: clinicOptions.value
        }
      },
      {
        label: t('clinic.department.name'),
        key: 'name',
        type: 'input',
        placeholder: t('clinic.department.enterName'),
        clearable: true
      }
    ].filter((item) => workspace.type !== 'clinic' || item.key !== 'clinic_id')
  )

  function handleReset() {
    emit('reset')
  }

  async function handleSearch() {
    await searchBarRef.value.validate()
    emit('search', formData.value)
  }
</script>
