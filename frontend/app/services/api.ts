import type { ApiHealth, ApiResource, UserSession } from '~/types/auth'
import type { LoginInput } from '~/utils/validation'

function apiBaseUrl(): string {
  const config = useRuntimeConfig()
  return String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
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
 * Shared ofetch client for Laravel /api/v1 (cookie + CSRF / Sanctum).
 * Prefer calling from client-side flows until SSR cookie forwarding is configured.
 */
export function apiFetch<T>(path: string, options: Parameters<typeof $fetch<T>>[1] = {}) {
  const method = String(options?.method || 'GET').toUpperCase()
  const csrfToken = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) ? xsrfToken() : undefined

  return $fetch<T>(path, {
    baseURL: apiBaseUrl(),
    credentials: 'include',
    ...options,
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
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
