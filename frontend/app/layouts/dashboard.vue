<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'
import logoUrl from '~/assets/css/images/images/logo.png'

const auth = useAuthStore()
const route = useRoute()
const logoutError = ref('')

const navigation = computed<NavigationMenuItem[][]>(() => [[{
  label: 'Ringkasan',
  icon: 'i-lucide-layout-dashboard',
  to: '/dashboard',
  active: route.path === '/dashboard'
}, {
  label: 'Kampanye',
  icon: 'i-lucide-heart',
  disabled: true,
  badge: 'Segera'
}, {
  label: 'Donasi',
  icon: 'i-lucide-wallet',
  disabled: true,
  badge: 'Segera'
}, {
  label: 'Donatur',
  icon: 'i-lucide-users',
  disabled: true,
  badge: 'Segera'
}], [{
  label: 'Pengguna',
  icon: 'i-lucide-user-round',
  to: '/dashboard/users',
  active: route.path.startsWith('/dashboard/users')
}, {
  label: 'Laporan',
  icon: 'i-lucide-chart-column',
  disabled: true,
  badge: 'Segera'
}]])

const userInitials = computed(() => {
  const name = auth.user?.name.trim()

  return name
    ? name.split(/\s+/).slice(0, 2).map(part => part.charAt(0)).join('').toUpperCase()
    : 'TK'
})

async function logout(): Promise<void> {
  logoutError.value = ''

  try {
    await auth.logoutUser()
    await navigateTo('/login')
  } catch {
    logoutError.value = 'Gagal keluar. Silakan coba beberapa saat lagi.'
  }
}
</script>

<template>
  <UDashboardGroup
    unit="rem"
    storage="cookie"
    storage-key="titip-kebaikan-dashboard"
  >
    <UDashboardSidebar
      id="primary-navigation"
      collapsible
      resizable
      :default-size="16"
      :min-size="12"
      :max-size="22"
      :collapsed-size="4"
      class="bg-default"
      :ui="{
        header: 'border-b border-default'
      }"
    >
      <template #header="{ collapsed }">
        <NuxtLink
          to="/dashboard"
          class="flex min-w-0 items-center gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          :aria-label="collapsed ? 'Titip Kebaikan' : undefined"
        >
          <img
            :src="logoUrl"
            alt=""
            class="size-9 shrink-0 object-contain"
          >
          <span
            v-if="!collapsed"
            class="truncate font-bold text-primary-900"
          >
            Titip Kebaikan
          </span>
        </NuxtLink>
      </template>

      <template #default="{ collapsed }">
        <UNavigationMenu
          :collapsed="collapsed"
          :items="navigation[0]"
          orientation="vertical"
          tooltip
          class="w-full"
        />
        <UNavigationMenu
          :collapsed="collapsed"
          :items="navigation[1]"
          orientation="vertical"
          tooltip
          class="mt-auto w-full"
        />
      </template>
    </UDashboardSidebar>

    <UDashboardPanel id="dashboard-main">
      <template #header>
        <UDashboardNavbar
          :title="route.path.startsWith('/dashboard/users') ? 'Manajemen Pengguna' : 'Dashboard'"
          :ui="{ title: 'text-primary-900 dark:text-primary-100' }"
        >
          <template #leading>
            <UDashboardSidebarCollapse />
          </template>
          <template #right>
            <div class="flex min-w-0 items-center gap-1 sm:gap-2">
              <UPopover :content="{ align: 'end' }">
                <UButton
                  icon="i-lucide-bell"
                  aria-label="Notifikasi"
                  color="neutral"
                  variant="ghost"
                />

                <template #content>
                  <div class="w-72 p-4 sm:w-80">
                    <div class="flex items-center gap-2">
                      <UIcon
                        name="i-lucide-bell"
                        class="size-4 text-primary"
                        aria-hidden="true"
                      />
                      <h2 class="font-semibold text-highlighted">
                        Notifikasi
                      </h2>
                    </div>
                    <div class="flex flex-col items-center gap-2 py-6 text-center">
                      <span class="grid size-10 place-items-center rounded-full bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                        <UIcon
                          name="i-lucide-bell-off"
                          class="size-5"
                          aria-hidden="true"
                        />
                      </span>
                      <p class="text-sm font-medium text-highlighted">
                        Notifikasi belum tersedia
                      </p>
                      <p class="text-xs leading-5 text-muted">
                        Notifikasi akan muncul di sini setelah fitur ini terhubung.
                      </p>
                    </div>
                  </div>
                </template>
              </UPopover>

              <UColorModeButton />

              <USeparator
                orientation="vertical"
                class="mx-1 h-6"
              />

              <UAvatar
                :text="userInitials"
                :alt="auth.user?.name || 'Akun pengguna'"
                size="sm"
                class="shrink-0"
              />
              <div class="hidden min-w-0 sm:block">
                <p class="max-w-40 truncate text-sm font-semibold text-highlighted">
                  {{ auth.user?.name || 'Akun pengguna' }}
                </p>
                <p class="max-w-40 truncate text-xs text-dimmed">
                  {{ auth.user?.email }}
                </p>
              </div>
              <UButton
                icon="i-lucide-log-out"
                aria-label="Keluar"
                color="neutral"
                variant="ghost"
                :loading="auth.loading"
                @click="logout"
              >
                <span class="hidden sm:inline">Keluar</span>
              </UButton>
            </div>
          </template>
        </UDashboardNavbar>
      </template>

      <template #body>
        <div class="flex min-h-full flex-col">
          <div class="flex w-full flex-1 flex-col gap-6">
            <UAlert
              v-if="logoutError"
              color="error"
              title="Tidak dapat keluar"
              :description="logoutError"
            />
            <slot />
          </div>
          <footer class="mt-8 w-full border-t border-default pt-4 text-center">
            <AppCopyright />
          </footer>
        </div>
      </template>
    </UDashboardPanel>
  </UDashboardGroup>
</template>
