import { apiFetch } from '~/services/api'
import type { ApiResource } from '~/types/auth'
import type {
  PaginatedSponsorships,
  SponsorshipInput,
  SponsorshipQuery,
  SponsorshipRecord,
  SponsorshipUpdateInput
} from '~/types/sponsorship'

function sponsorshipFormData(input: SponsorshipInput | SponsorshipUpdateInput): FormData {
  const formData = new FormData()
  formData.append('title', input.title)
  formData.append('phone', input.phone)

  if ('is_active' in input) {
    formData.append('is_active', input.is_active ? '1' : '0')
  }

  if (input.image) {
    formData.append('image', input.image)
  }

  return formData
}

export function fetchSponsorships(query: SponsorshipQuery) {
  return apiFetch<PaginatedSponsorships>('/operator/sponsorships', {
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

export function fetchSponsorship(id: number) {
  return apiFetch<ApiResource<SponsorshipRecord>>(`/operator/sponsorships/${id}`)
    .then(response => response.data)
}

export function createSponsorship(input: SponsorshipInput) {
  return apiFetch<ApiResource<SponsorshipRecord>>('/operator/sponsorships', {
    method: 'POST',
    body: sponsorshipFormData(input)
  }).then(response => response.data)
}

export function updateSponsorship(id: number, input: SponsorshipUpdateInput) {
  const formData = sponsorshipFormData(input)
  formData.append('_method', 'PUT')

  return apiFetch<ApiResource<SponsorshipRecord>>(`/operator/sponsorships/${id}`, {
    method: 'POST',
    body: formData
  }).then(response => response.data)
}

export function updateSponsorshipStatus(id: number, isActive: boolean) {
  return apiFetch<ApiResource<SponsorshipRecord>>(`/operator/sponsorships/${id}/status`, {
    method: 'PATCH',
    body: { is_active: isActive }
  })
    .then(response => response.data)
}
