export type KotakAmalStatus = 'active' | 'inactive' | 'completed' | 'trashed'

export interface KotakAmalRecord {
  id: number
  slug: string
  name: string
  address: string | null
  description: string
  image_url: string | null
  status: KotakAmalStatus
  is_active: boolean
  created_at: string
  updated_at: string
}

export interface PaginatedKotakAmal {
  data: KotakAmalRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface KotakAmalQuery {
  page: number
  per_page: number
  status: KotakAmalStatus | 'all'
  search?: string
  sort_by: 'number' | 'name' | 'created_at'
  sort_direction: 'asc' | 'desc'
}

export interface KotakAmalInput {
  name: string
  address: string | null
  description: string
  is_active: boolean
  image: File | null
}
