export const emptyRevisit = () => ({
  source: 'clinic' as 'clinic' | 'external',
  previous_visit_id: null as number | null,
  external_summary: '',
  changes: '',
  plan_id: null as number | null
})

export type Revisit = ReturnType<typeof emptyRevisit>
