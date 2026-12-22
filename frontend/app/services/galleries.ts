import type { ApiResource } from '~/types/auth'
import type {
  GalleryCategory,
  GalleryInput,
  GalleryQuery,
  GalleryRecord,
  PaginatedGalleries,
  PaginatedPublicGalleries,
  PublicGalleryQuery,
  PublicGalleryRecord
} from '~/types/galleries'
import { apiFetch } from '~/services/api'

function galleryFormData(input: GalleryInput): FormData {
  const formData = new FormData()
  formData.append('title', input.title)
  formData.append('category_id', String(input.category_id))
  formData.append('date', input.date)
  formData.append('type', input.type)
  formData.append('video_url', input.video_url)
  formData.append('description', input.description)

  if (input.image) {
    formData.append('image', input.image)
  }

  for (const item of input.items) {
    formData.append('items[]', item)
  }

  return formData
}

export function fetchGalleryCategories() {
  return apiFetch<ApiResource<GalleryCategory[]>>('/operator/gallery-categories')
    .then(response => response.data)
}

export function fetchGalleries(query: GalleryQuery) {
  return apiFetch<PaginatedGalleries>('/operator/galleries', {
    query: {
      page: query.page,
      per_page: query.per_page,
      status: query.status,
      search: query.search || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchGallery(id: number) {
  return apiFetch<ApiResource<GalleryRecord>>(`/operator/galleries/${id}`)
    .then(response => response.data)
}

export function createGallery(input: GalleryInput) {
  return apiFetch<ApiResource<GalleryRecord>>('/operator/galleries', {
    method: 'POST',
    body: galleryFormData(input)
  }).then(response => response.data)
}

export function updateGallery(id: number, input: GalleryInput) {
  const formData = galleryFormData(input)
  formData.append('_method', 'PUT')

  return apiFetch<ApiResource<GalleryRecord>>(`/operator/galleries/${id}`, {
    method: 'POST',
    body: formData
  }).then(response => response.data)
}

export function deleteGallery(id: number) {
  return apiFetch<{ ok: boolean }>(`/operator/galleries/${id}`, {
    method: 'DELETE'
  })
}

export function deleteGalleryItem(galleryId: number, itemId: number) {
  return apiFetch<{ ok: boolean }>(`/operator/galleries/${galleryId}/items/${itemId}`, {
    method: 'DELETE'
  })
}

export function restoreGallery(id: number) {
  return apiFetch<ApiResource<GalleryRecord>>(`/operator/galleries/${id}/restore`, {
    method: 'POST'
  }).then(response => response.data)
}

export function fetchPublicGalleryCategories() {
  return apiFetch<ApiResource<GalleryCategory[]>>('/galleries/categories')
    .then(response => response.data)
}

export function fetchPublicGalleries(query: PublicGalleryQuery) {
  return apiFetch<PaginatedPublicGalleries>('/galleries', {
    query: {
      page: query.page,
      per_page: query.per_page,
      search: query.search || undefined,
      category: query.category || undefined,
      type: query.type,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchPublicGallery(slug: string) {
  return apiFetch<ApiResource<PublicGalleryRecord>>(`/galleries/${encodeURIComponent(slug)}`)
    .then(response => response.data)
}
