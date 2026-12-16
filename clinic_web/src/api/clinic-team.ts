import request from '@/utils/http'

export interface Member {
  real_name: string
  username: string
}

export interface Nurse extends Member {
  id: number
  status: number
  account_status: number
}

export interface ClinicTeam {
  owner: Member
  nurses: Nurse[]
  events: { id: number; description: string; operation_time: string }[]
}

export const fetchTeam = () => request.get<ClinicTeam>({ url: '/api/clinic-team' })
export const addNurse = (data: Member & { password: string }) =>
  request.post({ url: '/api/clinic-team/nurses', data })
export const setNurseAccess = (id: number, enabled: boolean) =>
  request.put({ url: '/api/clinic-team/nurses/' + id, data: { enabled } })
