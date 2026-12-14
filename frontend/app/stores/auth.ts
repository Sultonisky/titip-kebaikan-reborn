import { defineStore } from 'pinia'
import { fetchAuthUser } from '~/services/api'
import type { UserSession } from '~/types/auth'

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

  return {
    user,
    loading,
    error,
    isAuthenticated,
    loadSession,
    clearSession
  }
})
