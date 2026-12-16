import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

export type WorkspaceType = 'platform' | 'organization' | 'clinic'

export type WorkspaceAccessMode = 'read_write' | 'read_only'

export interface ClinicEditionInfo {
  code: 'SOLO' | 'MULTI_CLINIC'
  name: string
  configured_code: 'SOLO' | 'MULTI_CLINIC'
  configured_name: string
  max_clinics: number
  starts_at: string | null
  expires_at: string | null
  status: 'active' | 'trial' | 'scheduled' | 'paused' | 'expired'
}

export interface WorkspaceItem {
  type: WorkspaceType
  id: number
  name: string
  organization_id: number | null
  clinic_id: number | null
  role_code: string
  role_name: string
  is_primary: boolean
  access_mode: WorkspaceAccessMode
  lock_reason: string | null
}

export interface CurrentWorkspace {
  type: WorkspaceType
  id: number
  name: string
  organization_id: number | null
  clinic_id: number | null
  access_mode: WorkspaceAccessMode
  lock_reason: string | null
}

export interface WorkspaceSnapshot {
  current_workspace: CurrentWorkspace
  workspaces: WorkspaceItem[]
  workspace_role: { id: number | null; code: string; name: string }
  permissions: string[]
  buttons: string[]
  home_path: string
  edition: ClinicEditionInfo | null
  enabled_features: string[]
}

export const useWorkspaceStore = defineStore(
  'workspaceStore',
  () => {
    const current = ref<CurrentWorkspace | null>(null)
    const workspaces = ref<WorkspaceItem[]>([])
    const role = ref<WorkspaceSnapshot['workspace_role'] | null>(null)
    const permissions = ref<string[]>([])
    const buttons = ref<string[]>([])
    const homePath = ref('')
    const edition = ref<ClinicEditionInfo | null>(null)
    const enabledFeatures = ref<string[]>([])

    const type = computed<WorkspaceType | null>(() => current.value?.type ?? null)
    const id = computed<number | null>(() => current.value?.id ?? null)

    const isClinicManager = computed(
      () => type.value === 'clinic' && ['ADMIN', 'DOCTOR_ADMIN'].includes(role.value?.code || '')
    )

    function hydrate(snapshot: WorkspaceSnapshot): void {
      current.value = snapshot.current_workspace
      workspaces.value = snapshot.workspaces || []
      role.value = snapshot.workspace_role
      permissions.value = snapshot.permissions || []
      buttons.value = snapshot.buttons || []
      homePath.value = snapshot.home_path
      edition.value = snapshot.edition
      enabledFeatures.value = snapshot.enabled_features || []
    }

    function clear(): void {
      current.value = null
      workspaces.value = []
      role.value = null
      permissions.value = []
      buttons.value = []
      homePath.value = ''
      edition.value = null
      enabledFeatures.value = []
    }

    return {
      current,
      workspaces,
      role,
      permissions,
      buttons,
      homePath,
      isClinicManager,
      edition,
      enabledFeatures,
      type,
      id,
      hydrate,
      clear
    }
  },
  {
    persist: {
      key: 'workspace',
      storage: sessionStorage,
      pick: [
        'current',
        'workspaces',
        'role',
        'permissions',
        'buttons',
        'homePath',
        'edition',
        'enabledFeatures'
      ]
    }
  }
)
