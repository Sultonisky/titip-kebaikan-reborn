import { defineStore } from 'pinia'
import { fetchAuthUser, login, logout } from '~/services/api'
import type { UserSession } from '~/types/auth'
import type { LoginInput } from '~/utils/validation'

function getErrorStatus(error: unknown): number | undefined {
  if (typeof error !== 'object' || error === null) {
    return undefined
  }

  if ('statusCode' in error && typeof error.statusCode === 'number') {
    return error.statusCode
  }

  if ('status' in error && typeof error.status === 'number') {
    return error.status
  }

  return undefined
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<UserSession | null>(null)
  const loading = ref(false)
  const initialized = ref(false)
  const error = ref<string | null>(null)
  let sessionRequest: Promise<void> | null = null

  const isAuthenticated = computed(() => user.value !== null)

  async function loadSession(): Promise<void> {
    if (sessionRequest) {
      return sessionRequest
    }

    loading.value = true
    error.value = null

    sessionRequest = (async () => {
      try {
        user.value = await fetchAuthUser()
      } catch (cause) {
        user.value = null

        if (getErrorStatus(cause) !== 401) {
          throw cause
        }
      } finally {
        initialized.value = true
        loading.value = false
        sessionRequest = null
      }
    })()

    return sessionRequest
  }

  function clearSession(): void {
    user.value = null
    error.value = null
    initialized.value = true
  }

  async function loginUser(input: LoginInput): Promise<UserSession> {
    loading.value = true
    error.value = null

    try {
      const session = await login(input)
      user.value = session
      initialized.value = true
      return session
    } catch (cause) {
      user.value = null
      initialized.value = true
      throw cause
    } finally {
      loading.value = false
    }
  }

  async function logoutUser(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      await logout()
      clearSession()
    } finally {
      loading.value = false
    }
  }

  return {
    user,
    loading,
    initialized,
    error,
    isAuthenticated,
    loadSession,
    clearSession,
    loginUser,
    logoutUser
  }
})
