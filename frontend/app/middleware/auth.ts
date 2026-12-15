/**
 * UX gate only — Laravel remains the auth authority.
 *
 * Sanctum session cookies live on the API origin (e.g. localhost:8000), not the
 * Nuxt origin. SSR cannot forward those cookies via useRequestFetch, so session
 * restore must run in the browser (same pattern as middleware/guest.ts).
 */
export default defineNuxtRouteMiddleware(async () => {
  if (import.meta.server) {
    return
  }

  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.loadSession()
  }

  if (!auth.isAuthenticated) {
    return navigateTo('/login')
  }
})
