export interface DashboardSummary {
  year: number
  campaigns: {
    active_count: number
    total_count: number
  } | null
  donations: {
    completed_amount: string
    pending_count: number
    pending_amount: string
    monthly_completed_amounts: Array<{
      month: number
      amount: string
    }>
  } | null
  donors: {
    registered_count: number
    completed_donors_count: number
  } | null
}
