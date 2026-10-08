<template>
  <ElDialog
    :title="dialogTitle"
    :model-value="visible"
    @update:model-value="handleCancel"
    width="860px"
    align-center
    :close-on-click-modal="false"
    class="menu-dialog"
    @closed="handleClosed"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ArtForm
        ref="formRef"
        v-model="form"
        :items="formItems"
        :rules="rules"
        :span="width > 640 ? 12 : 24"
        :gutter="20"
        label-width="100px"
        :show-reset="false"
        :show-submit="false"
      >
        <template #menuType>
          <ElRadioGroup v-model="form.menuType" :disabled="disableMenuType">
            <ElRadioButton value="menu" label="menu">菜单</ElRadioButton>
            <ElRadioButton value="button" label="button">按钮</ElRadioButton>
          </ElRadioGroup>
        </template>
      </ArtForm></ElScrollbar
    >

    <template #footer>
      <span class="dialog-footer">
        <ElButton @click="handleCancel">取 消</ElButton>
        <ElButton type="primary" @click="handleSubmit">确 定</ElButton>
      </span>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import type { FormRules } from 'element-plus'
  import { ElIcon, ElTooltip } from 'element-plus'
  import { QuestionFilled } from '@element-plus/icons-vue'
  import { formatMenuTitle } from '@/utils/router'
  import type { AppRouteRecord } from '@/types/router'
  import type { FormItem } from '@/components/core/forms/art-form/index.vue'
  import ArtForm from '@/components/core/forms/art-form/index.vue'
  import { useWindowSize } from '@vueuse/core'
  import { ElMessage } from 'element-plus'
  import { routeModules } from '@/router/modules'

  const { width } = useWindowSize()

  /**
   * 创建带 tooltip 的表单标签
   * @param label 标签文本
   * @param tooltip 提示文本
   * @returns 渲染函数
   */
  const createLabelTooltip = (label: string, tooltip: string) => {
    return () =>
      h('span', { class: 'flex items-center' }, [
        h('span', label),
        h(
          ElTooltip,
          {
            content: tooltip,
            placement: 'top'
          },
          () => h(ElIcon, { class: 'ml-0.5 cursor-help' }, () => h(QuestionFilled))
        )
      ])
  }

  interface MenuFormData {
    id: number
    name: string
    path: string
    title: string
    component: string
    icon: string
    status: number
    sort: number
    keep_alive: boolean
    is_show: number
    type: number
    permission: string
    role_id: number
    // 按钮权限字段
    auth_mark: string
    per_code: string
    menu_id: number
  }

  interface Props {
    visible: boolean
    editData?: AppRouteRecord | any
    type?: 'menu' | 'button'
    lockType?: boolean
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit', data: MenuFormData): void
  }

  const props = withDefaults(defineProps<Props>(), {
    visible: false,
    type: 'menu',
    lockType: false
  })

  const emit = defineEmits<Emits>()

  const formRef = ref()
  const isEdit = ref(false)

  // 菜单树选项
  const menuTreeOptions = ref<any[]>([])
  const loading = ref(false)

  // 加载菜单树数据
  const loadMenuTree = async () => {
    loading.value = true
    try {
      const menuList = routeModules as AppRouteRecord[]
      const options = convertMenuToOptions(menuList)
      menuTreeOptions.value = options
    } catch (error) {
      ElMessage.error('加载菜单树失败')
      console.error('加载菜单树失败:', error)
      menuTreeOptions.value = []
    } finally {
      loading.value = false
    }
  }

  // 转换菜单数据为树形选择器格式
  const convertMenuToOptions = (menus: AppRouteRecord[]): any[] => {
    return menus.map((menu) => {
      const node: any = {
        label: formatMenuTitle(menu.meta?.title),
        value: menu.id
      }
      if (menu.children && menu.children.length > 0) {
        node.children = convertMenuToOptions(menu.children)
      }
      return node
    })
  }

  const form = reactive<MenuFormData & { menuType: 'menu' | 'button'; pid?: number }>({
    menuType: 'menu',
    id: 0,
    pid: 0,
    name: '',
    path: '',
    title: '',
    component: '',
    icon: '',
    status: 1,
    sort: 1,
    keep_alive: false,
    is_show: 1,
    type: 1,
    permission: '',
    role_id: 0,
    // 按钮权限字段
    auth_mark: '',
    per_code: '',
    menu_id: 0
  })

  const rules = reactive<FormRules>({
    name: [
      {
        required: true,
        message: '请输入菜单名称',
        trigger: 'blur',
        validator: (rule, value, callback) => {
          if (form.menuType === 'menu' && !value) {
            callback(new Error('请输入菜单名称'))
          } else {
            callback()
          }
        }
      }
    ],
    path: [{ required: false, message: '请输入路由地址', trigger: 'blur' }],
    title: [{ required: true, message: '请输入权限名称', trigger: 'blur' }],
    menu_id: [{ required: false, message: '请选择所属菜单', trigger: 'blur' }],
    auth_mark: [{ required: false, message: '请输入权限标记', trigger: 'blur' }],
    per_code: [{ required: false, message: '请输入权限编码', trigger: 'blur' }]
  })

  /**
   * 表单项配置
   */
  const formItems = computed<FormItem[]>(() => {
    const baseItems: FormItem[] = [{ label: '菜单类型', key: 'menuType', span: 24 }]

    // Switch 组件的 span：小屏幕 12，大屏幕 6
    const switchSpan = width.value < 640 ? 12 : 6

    if (form.menuType === 'menu') {
      return [
        ...baseItems,
        {
          label: '上级菜单',
          key: 'pid',
          type: 'treeselect',
          props: {
            placeholder: '选择上级菜单，默认一级菜单',
            data: menuTreeOptions.value,
            filterable: true,
            clearable: true,
            nodeKey: 'value',
            checkStrictly: true,
            props: {
              children: 'children',
              label: 'label',
              value: 'value',
              disabled: false
            }
          }
        },
        { label: '菜单名称', key: 'name', type: 'input', props: { placeholder: '菜单名称' } },
        {
          label: createLabelTooltip(
            '路由地址',
            '一级菜单：以 / 开头的绝对路径（如 /dashboard）\n二级及以下：相对路径（如 console、user）'
          ),
          key: 'path',
          type: 'input',
          props: { placeholder: '如：/dashboard 或 console' }
        },
        { label: '路由label', key: 'title', type: 'input', props: { placeholder: '如：系统管理' } },
        {
          label: createLabelTooltip(
            '组件路径',
            '一级父级菜单：填写 /index/index\n具体页面：填写组件路径（如 /system/user）\n目录菜单：留空'
          ),
          key: 'component',
          type: 'input',
          props: { placeholder: '如：/system/user 或留空' }
        },
        { label: '图标', key: 'icon', type: 'input', props: { placeholder: '如：setting' } },
        {
          label: '权限标识',
          key: 'permission',
          type: 'input',
          props: { placeholder: '如：system' }
        },
        {
          label: '菜单排序',
          key: 'sort',
          type: 'number',
          props: { min: 1, controlsPosition: 'right', style: { width: '100%' } }
        },
        { label: '是否启用', key: 'status', type: 'switch', span: switchSpan },
        { label: '是否显示', key: 'is_show', type: 'switch', span: switchSpan },
        { label: '是否缓存', key: 'keep_alive', type: 'switch', span: switchSpan },
        {
          label: '打开模式',
          key: 'type',
          type: 'select',
          props: {
            placeholder: '选择打开模式',
            options: [
              { label: '内嵌', value: 1 },
              { label: '新窗口', value: 2 }
            ]
          }
        }
      ]
    } else {
      return [
        ...baseItems,
        {
          label: '所属菜单',
          key: 'menu_id',
          type: 'treeselect',
          props: {
            placeholder: '选择所属菜单',
            data: menuTreeOptions.value,
            filterable: true,
            clearable: true,
            nodeKey: 'value',
            checkStrictly: true,
            props: {
              children: 'children',
              label: 'label',
              value: 'value',
              disabled: false
            }
          }
        },
        {
          label: '权限名称',
          key: 'title',
          type: 'input',
          props: { placeholder: '如：新增、编辑、删除' }
        },
        {
          label: '权限标记',
          key: 'auth_mark',
          type: 'input',
          props: { placeholder: '如：add_btn、edit_btn' }
        },
        {
          label: '权限编码',
          key: 'per_code',
          type: 'input',
          props: { placeholder: '如：system:menu:add、system:menu:edit' }
        }
      ]
    }
  })

  const dialogTitle = computed(() => {
    const type = form.menuType === 'menu' ? '菜单' : '按钮'
    return isEdit.value ? `编辑${type}` : `新建${type}`
  })

  /**
   * 是否禁用菜单类型切换
   */
  const disableMenuType = computed(() => {
    if (isEdit.value) return true
    if (!isEdit.value && form.menuType === 'menu' && props.lockType) return true
    return false
  })

  /**
   * 重置表单数据
   */
  const resetForm = (): void => {
    formRef.value?.reset()
    form.menuType = 'menu'
  }

  /**
   * 加载表单数据（编辑模式）
   */
  const loadFormData = (): void => {
    if (!props.editData) return

    isEdit.value = true

    if (form.menuType === 'menu') {
      const row = props.editData
      form.id = row.id || 0
      form.pid = row.pid || 0
      form.name = row.name || ''
      form.path = row.path || ''
      // 从row.title或row.meta?.title获取title
      form.title = row.title || row.meta?.title || ''
      form.component = row.component || ''
      form.icon = row.icon || row.meta?.icon || ''
      form.sort = row.sort || row.meta?.sort || 1
      // status默认true（打开状态），将数字转换为布尔值
      form.status = (row.status ?? 1) as number
      // is_show默认true（打开状态），将数字转换为布尔值
      form.is_show = (row.is_show ?? 1) as number
      form.type = row.type || 1
      form.permission = row.permission || ''
      form.role_id = row.role_id || 0
      // keep_alive默认true（打开状态）
      form.keep_alive = row.keep_alive ?? true
    } else {
      const row = props.editData
      form.id = row.id || 0
      form.menu_id = row.menu_id || 0
      form.title = row.title || ''
      form.auth_mark = row.auth_mark || ''
      form.per_code = row.per_code || ''
      form.icon = row.icon || ''
      form.sort = row.sort || 1
    }
  }

  /**
   * 提交表单
   */
  const handleSubmit = async (): Promise<void> => {
    if (!formRef.value) return

    try {
      await formRef.value.validate()

      // 转换switch组件的布尔值为正确的类型
      const submitData = {
        ...form,
        status: form.status ? 1 : 0,
        is_show: form.is_show ? 1 : 0,
        // keep_alive保持为布尔值
        keep_alive: form.keep_alive
      }

      emit('submit', submitData)
      ElMessage.success(`${isEdit.value ? '编辑' : '新增'}成功`)
      handleCancel()
    } catch {
      ElMessage.error('表单校验失败，请检查输入')
    }
  }

  /**
   * 取消操作
   */
  const handleCancel = (): void => {
    emit('update:visible', false)
  }

  /**
   * 对话框关闭后的回调
   */
  const handleClosed = (): void => {
    resetForm()
    isEdit.value = false
  }

  /**
   * 监听对话框显示状态
   */
  watch(
    () => props.visible,
    async (newVal) => {
      if (newVal) {
        form.menuType = props.type
        // 加载菜单树数据
        await loadMenuTree()
        nextTick(() => {
          if (props.editData) {
            loadFormData()
          }
        })
      }
    }
  )

  /**
   * 监听菜单类型变化
   */
  watch(
    () => props.type,
    (newType) => {
      if (props.visible) {
        form.menuType = newType
      }
    }
  )
</script>
