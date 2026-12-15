import type { ApiResource } from '~/types/auth'
import type {
  DonationQuery,
  DonationRecord,
  DonorQuery,
  Donor,
  PaginatedDonations,
  PaginatedDonors
} from '~/types/donations'
import { apiFetch } from '~/services/api'

export function fetchDonations(query: DonationQuery) {
  return apiFetch<PaginatedDonations>('/operator/donations', {
    query: {
      page: query.page,
      per_page: query.per_page,
      status: query.status,
      type: query.type,
      campaign_id: query.campaign_id,
      donor_id: query.donor_id,
      search: query.search || undefined,
      date_from: query.date_from || undefined,
      date_to: query.date_to || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchDonation(id: number) {
  return apiFetch<ApiResource<DonationRecord>>(`/operator/donations/${id}`)
    .then(response => response.data)
}

export function fetchDonors(query: DonorQuery) {
  return apiFetch<PaginatedDonors>('/operator/donors', {
    query: {
      page: query.page,
      per_page: query.per_page,
      search: query.search || undefined,
      date_from: query.date_from || undefined,
      date_to: query.date_to || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchDonor(id: number) {
  return apiFetch<ApiResource<Donor>>(`/operator/donors/${id}`)
    .then(response => response.data)
}

/**
 * Build export URL for donations with filters.
 * Use window.location.href to trigger download.
 */
export function buildDonationsExportUrl(query: Partial<DonationQuery>): string {
  const config = useRuntimeConfig()
  const baseUrl = String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
  const params = new URLSearchParams()

  if (query.status) params.append('status', query.status)
  if (query.type) params.append('type', query.type)
  if (query.campaign_id) params.append('campaign_id', String(query.campaign_id))
  if (query.donor_id) params.append('donor_id', String(query.donor_id))
  if (query.search) params.append('search', query.search)
  if (query.date_from) params.append('date_from', query.date_from)
  if (query.date_to) params.append('date_to', query.date_to)
  if (query.sort_by) params.append('sort_by', query.sort_by)
  if (query.sort_direction) params.append('sort_direction', query.sort_direction)

  const queryString = params.toString()
  return `${baseUrl}/operator/donations/export${queryString ? `?${queryString}` : ''}`
}

/**
 * Build export URL for single donation.
 * Use window.location.href to trigger download.
 */
export function buildDonationExportUrl(id: number): string {
  const config = useRuntimeConfig()
  const baseUrl = String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
  return `${baseUrl}/operator/donations/${id}/export`
}

/**
 * Build export URL for donors with search.
 * Use window.location.href to trigger download.
 */
export function buildDonorsExportUrl(query: Partial<DonorQuery>): string {
  const config = useRuntimeConfig()
  const baseUrl = String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
  const params = new URLSearchParams()

  if (query.search) params.append('search', query.search)
  if (query.date_from) params.append('date_from', query.date_from)
  if (query.date_to) params.append('date_to', query.date_to)
  if (query.sort_by) params.append('sort_by', query.sort_by)
  if (query.sort_direction) params.append('sort_direction', query.sort_direction)

  const queryString = params.toString()
  return `${baseUrl}/operator/donors/export${queryString ? `?${queryString}` : ''}`
}

/**
 * Build export URL for single donor.
 * Use window.location.href to trigger download.
 */
export function buildDonorExportUrl(id: number): string {
  const config = useRuntimeConfig()
  const baseUrl = String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
  return `${baseUrl}/operator/donors/${id}/export`
}
