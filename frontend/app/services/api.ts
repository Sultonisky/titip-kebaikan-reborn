import type { ApiHealth, ApiResource, UserSession } from '~/types/auth'
import type { LoginInput } from '~/utils/validation'

function configuredApiBaseUrl(): string {
  const config = useRuntimeConfig()
  return String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
}

/**
 * Cookies are host-scoped. Mixing localhost and 127.0.0.1 between the Nuxt
 * page and the API base URL drops the Sanctum session on refresh (attendance
 * sibling pattern).
 */
function apiBaseUrl(): string {
  const configured = configuredApiBaseUrl()

  if (import.meta.server) {
    return configured
  }

  try {
    const apiUrl = new URL(configured)
    const browserHost = window.location.hostname
    const isLocalHost = (host: string) => host === 'localhost' || host === '127.0.0.1'

    if (isLocalHost(browserHost) && isLocalHost(apiUrl.hostname)) {
      apiUrl.hostname = browserHost
    }

    return apiUrl.toString().replace(/\/$/, '')
  } catch {
    return configured
  }
}

function apiOrigin(): string {
  return new URL(apiBaseUrl()).origin
}

function xsrfToken(): string | undefined {
  if (import.meta.server) {
    return undefined
  }

  const cookiePrefix = 'XSRF-TOKEN='
  const cookie = document.cookie
    .split(';')
    .map(value => value.trim())
    .find(value => value.startsWith(cookiePrefix))

  return cookie ? decodeURIComponent(cookie.slice(cookiePrefix.length)) : undefined
}

/**
 * Shared client for Laravel /api/v1 (cookie + CSRF / Sanctum).
 * Use browser $fetch with credentials only — never useRequestFetch for this
 * cross-origin API (Nuxt SSR cannot see API-host cookies).
 */
export function apiFetch<T>(path: string, options: Parameters<typeof $fetch<T>>[1] = {}) {
  const method = String(options?.method || 'GET').toUpperCase()
  const csrfToken = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) ? xsrfToken() : undefined
  const isFormData = typeof FormData !== 'undefined' && options?.body instanceof FormData

  return $fetch<T>(path, {
    baseURL: apiBaseUrl(),
    credentials: 'include',
    ...options,
    headers: {
      Accept: 'application/json',
      ...(!isFormData ? { 'Content-Type': 'application/json' } : {}),
      ...(options?.headers || {}),
      ...(csrfToken ? { 'X-XSRF-TOKEN': csrfToken } : {})
    }
  })
}

export async function ensureCsrfCookie(): Promise<void> {
  await $fetch('/sanctum/csrf-cookie', {
    baseURL: apiOrigin(),
    credentials: 'include'
  })
}

export function fetchHealth() {
  return apiFetch<ApiHealth>('/health')
}

export function fetchAuthUser() {
  return apiFetch<ApiResource<UserSession>>('/auth/user')
    .then(response => response.data)
}

export function login(input: LoginInput) {
  return ensureCsrfCookie()
    .then(() => apiFetch<ApiResource<UserSession>>('/auth/login', {
      method: 'POST',
      body: input
    }))
    .then(response => response.data)
}

export function logout() {
  return ensureCsrfCookie()
    .then(() => apiFetch<{ ok: boolean }>('/auth/logout', {
      method: 'POST'
    }))
}
