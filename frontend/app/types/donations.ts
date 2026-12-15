import type { CampaignRecord } from '~/types/campaigns'

export type DonationStatus = 'pending' | 'completed' | 'failed' | 'expired'
export type DonationType = 'one_time' | 'monthly'

export interface DonorTopCampaign {
  id: number
  name: string
  slug: string
  donations_count: number
}

export interface DonorLastDonation {
  id: number
  order_id: string
  amount: string
  type: DonationType
  status: DonationStatus
  created_at: string
  campaign: {
    id: number
    name: string
    slug: string
  } | null
}

export interface DonorStats {
  donations_count: number
  completed_donations_count: number
  one_time_donations_count: number
  monthly_donations_count: number
  completed_amount_total: string
  has_monthly: boolean
  last_donation: DonorLastDonation | null
  top_campaign: DonorTopCampaign | null
}

export interface Donor {
  id: number
  name: string
  email: string | null
  phone: string | null
  donations_count?: number
  stats?: DonorStats
  created_at: string
  updated_at: string
}

export interface PaymentDetail {
  payment_type: string | null
  bank: string | null
  va_number: string | null
  qr_code_url: string | null
  expiry_time: string | null
  transaction_status: string | null
}

export interface DonationRecord {
  id: number
  order_id: string
  no_ref: string | null
  amount: string
  type: DonationType
  message: string | null
  status: DonationStatus
  is_anonymous: boolean
  agreement_accepted: boolean
  agreement_accepted_at: string | null
  campaign: CampaignRecord
  donor: Donor | null
  payment_detail: PaymentDetail | null
  created_at: string
  updated_at: string
}

export interface PaginatedDonations {
  data: DonationRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface DonationQuery {
  page: number
  per_page: number
  status?: DonationStatus
  type?: DonationType
  campaign_id?: number
  donor_id?: number
  search?: string
  date_from?: string
  date_to?: string
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}

export interface PaginatedDonors {
  data: Donor[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface DonorQuery {
  page: number
  per_page: number
  search?: string
  date_from?: string
  date_to?: string
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}
