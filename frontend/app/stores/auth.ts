import { defineStore } from 'pinia'
import { fetchAuthUser, login, logout } from '~/services/api'
import type { UserSession } from '~/types/auth'
import type { LoginInput } from '~/utils/validation'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<UserSession | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  const isAuthenticated = computed(() => user.value !== null)

  async function loadSession(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      user.value = await fetchAuthUser()
    } catch {
      user.value = null
      error.value = null
    } finally {
      loading.value = false
    }
  }

  function clearSession(): void {
    user.value = null
    error.value = null
  }

  async function loginUser(input: LoginInput): Promise<UserSession> {
    loading.value = true
    error.value = null

    try {
      const session = await login(input)
      user.value = session
      return session
    } catch (cause) {
      user.value = null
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
    error,
    isAuthenticated,
    loadSession,
    clearSession,
    loginUser,
    logoutUser
  }
})
