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
  import { ref, computed, onMounted } from 'vue'
  import { fetchGetRoleList } from '@/api/role'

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
  const roleOptions = ref<any[]>([])

  const formData = computed({
    get: () => props.modelValue,
    set: (val) => emit('update:modelValue', val)
  })

  const formItems = computed(() => [
    {
      label: '姓名',
      key: 'username',
      type: 'input',
      placeholder: '搜索员工姓名',
      clearable: true
    },
    {
      label: '手机号',
      key: 'phone',
      type: 'input',
      placeholder: '搜索手机号',
      clearable: true
    },
    {
      label: '角色',
      key: 'role_id',
      type: 'select',
      props: {
        placeholder: '全部角色',
        clearable: true,
        options: roleOptions.value.map((role) => ({
          label: role.name,
          value: role.id
        }))
      }
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '全部',
        clearable: true,
        options: [
          { label: '在职', value: '1' },
          { label: '离职', value: '0' }
        ]
      }
    }
  ])

  onMounted(async () => {
    try {
      const res = (await fetchGetRoleList()) as any
      roleOptions.value = res?.records || res?.data || res || []
    } catch (error) {
      console.error('加载角色列表失败:', error)
    }
  })

  function handleReset() {
    emit('reset')
  }

  async function handleSearch() {
    await searchBarRef.value.validate()
    emit('search', formData.value)
  }
</script>
