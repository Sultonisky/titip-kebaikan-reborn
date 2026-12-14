import type { ApiHealth, UserSession } from '~/types/auth'

function apiBaseUrl(): string {
  const config = useRuntimeConfig()
  return String(config.public.apiBaseUrl || 'http://localhost:8000/api/v1')
}

function apiOrigin(): string {
  return new URL(apiBaseUrl()).origin
}

/**
 * Shared ofetch client for Laravel /api/v1 (cookie + CSRF / Sanctum).
 * Prefer calling from client-side flows until SSR cookie forwarding is configured.
 */
export function apiFetch<T>(path: string, options: Parameters<typeof $fetch<T>>[1] = {}) {
  return $fetch<T>(path, {
    baseURL: apiBaseUrl(),
    credentials: 'include',
    ...options,
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      ...(options?.headers || {})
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
  return apiFetch<UserSession>('/auth/user')
}
