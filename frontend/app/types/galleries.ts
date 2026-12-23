export type GalleryType = 'photo' | 'video'
export type GalleryStatus = 'active' | 'inactive' | 'all'

export interface GalleryCategory {
  id: number
  slug: string
  name: string
  description: string | null
}

export interface GalleryItem {
  id: number
  image_url: string
  sort_order: number
}

export interface GalleryRecord {
  id: number
  title: string
  slug: string
  date: string | null
  type: GalleryType
  video_url: string | null
  description: string | null
  cover_url: string
  status: GalleryStatus
  is_active: boolean
  category: GalleryCategory | null
  items_count?: number
  items?: GalleryItem[]
  created_at: string
  updated_at: string
}

export interface PublicGalleryRecord {
  title: string
  slug: string
  date: string | null
  type: GalleryType
  video_url: string | null
  description: string | null
  cover_url: string
  category: GalleryCategory | null
  items_count: number
  items?: GalleryItem[]
}

export interface GalleryQuery {
  page: number
  per_page: number
  status: GalleryStatus
  search?: string
  sort_by: string
  sort_direction: 'asc' | 'desc'
}

export interface PublicGalleryQuery {
  page: number
  per_page: number
  search?: string
  category?: string
  type?: GalleryType
  sort_by: 'title' | 'date' | 'created_at'
  sort_direction: 'asc' | 'desc'
}

export interface GalleryInput {
  title: string
  category_id: number
  date: string
  type: GalleryType
  video_url: string
  description: string
  image: File | null
  items: File[]
}

export interface PaginatedGalleries {
  data: GalleryRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface PaginatedPublicGalleries {
  data: PublicGalleryRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}
