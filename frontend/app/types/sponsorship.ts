export type SponsorshipStatus = 'active' | 'inactive'

export interface SponsorshipRecord {
  id: number
  title: string
  phone: string
  image_url: string | null
  is_active: boolean
  status: SponsorshipStatus
  created_at: string
  updated_at: string
}

export interface PaginatedSponsorships {
  data: SponsorshipRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface SponsorshipQuery {
  page: number
  per_page: number
  status: SponsorshipStatus | 'all'
  search?: string
  sort_by: 'number' | 'title' | 'created_at'
  sort_direction: 'asc' | 'desc'
}

export interface SponsorshipInput {
  title: string
  phone: string
  is_active: boolean
  image: File | null
}

export interface SponsorshipUpdateInput {
  title: string
  phone: string
  image: File | null
}
