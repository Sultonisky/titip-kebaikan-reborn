/**
 * UX gate only — session restore is browser-side because Sanctum cookies are on
 * the API origin (see middleware/auth.ts).
 */
export default defineNuxtRouteMiddleware(async () => {
  if (import.meta.server) {
    return
  }

  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.loadSession()
  }

  if (auth.isAuthenticated) {
    return navigateTo('/dashboard')
  }
})
