<script setup lang="ts">
import { dashboardPageTitle } from '~/utils/dashboard'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()

const isSidebarCollapsed = ref(false)
const isMobileNavOpen = ref(false)
const logoutError = ref('')

const pageTitle = computed(() => dashboardPageTitle(route.path))

const todayLabel = computed(() =>
  new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Jakarta'
  }).format(new Date())
)

watch(
  () => route.fullPath,
  () => {
    isMobileNavOpen.value = false
  }
)

async function logout(): Promise<void> {
  logoutError.value = ''

  try {
    await auth.logoutUser()
    toast.add({
      title: 'Berhasil keluar',
      color: 'success'
    })
    await navigateTo('/login')
  } catch {
    logoutError.value = 'Gagal keluar. Silakan coba beberapa saat lagi.'
  }
}
</script>

<template>
  <div class="flex h-dvh overflow-hidden bg-default text-default">
    <div class="hidden lg:flex">
      <DashboardSidebar :collapsed="isSidebarCollapsed" />
    </div>

    <USlideover
      v-model:open="isMobileNavOpen"
      side="left"
      :ui="{ content: 'w-72 max-w-[85vw] p-0' }"
    >
      <template #content>
        <DashboardSidebar />
      </template>
    </USlideover>

    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
      <DashboardTopbar
        :page-title="pageTitle"
        :today-label="todayLabel"
        :sidebar-collapsed="isSidebarCollapsed"
        :logout-loading="auth.loading"
        @open-mobile-nav="isMobileNavOpen = true"
        @toggle-sidebar="isSidebarCollapsed = !isSidebarCollapsed"
        @logout="logout"
      />

      <main class="min-h-0 flex-1 overflow-y-auto">
        <div class="flex min-h-full w-full flex-col px-4 py-6 sm:px-6 lg:px-8">
          <div class="flex w-full flex-1 flex-col gap-6">
            <UAlert
              v-if="logoutError"
              color="error"
              title="Tidak dapat keluar"
              :description="logoutError"
            />
            <slot />
          </div>
          <DashboardFooter />
        </div>
      </main>
    </div>
  </div>
</template>
