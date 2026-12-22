export type CampaignStatus = 'active' | 'inactive' | 'completed' | 'trashed'
export type CampaignCompletionReason = 'expired' | 'target_reached' | null

export interface CampaignCategory {
  id: number
  slug: string
  name: string
  description: string | null
}

export interface CampaignFinancials {
  target_amount: string
  collected_amount: null
  disbursed_amount: string
  operational_amount: string
  volunteer_amount: string
}

export interface CampaignRecord {
  id: number
  slug: string
  name: string
  address: string | null
  description: string
  image_url?: string | null
  goal: string | null
  requirements: string[]
  category: CampaignCategory
  status: CampaignStatus
  is_active: boolean
  is_featured: boolean
  expires_at: string | null
  completion_reason: CampaignCompletionReason
  completed_at: string | null
  financials: CampaignFinancials
  created_at: string
  updated_at: string
}

export interface PaginatedCampaigns {
  data: CampaignRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface CampaignQuery {
  page: number
  per_page: number
  status: CampaignStatus | 'all'
  search?: string
  category_id?: number
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}

export interface CampaignInput {
  name: string
  category_id: number
  address?: string | null
  description: string
  goal?: string | null
  requirements?: string[]
  target_amount: string
  expires_at?: string | null
}

export type CampaignLedgerEntryType = 'disbursed' | 'operational' | 'volunteer'

export interface CampaignLedgerEntry {
  id: number
  campaign_id: number
  entry_type: CampaignLedgerEntryType
  amount: string
  description: string
  created_by: number
  creator: {
    id: number
    name: string
  }
  reversal_of_id: number | null
  is_reversed: boolean
  created_at: string
}

export interface PaginatedCampaignLedgerEntries {
  data: CampaignLedgerEntry[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface CampaignLedgerEntryInput {
  entry_type: CampaignLedgerEntryType
  amount: string
  description: string
}

export interface CampaignLedgerReversalInput {
  description: string
}
