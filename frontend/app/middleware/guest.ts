export default defineNuxtRouteMiddleware(async () => {
  if (import.meta.server) {
    return
  }

  const auth = useAuthStore()

  if (!auth.user) {
    await auth.loadSession()
  }

  if (auth.isAuthenticated) {
    return navigateTo('/dashboard')
  }
})
