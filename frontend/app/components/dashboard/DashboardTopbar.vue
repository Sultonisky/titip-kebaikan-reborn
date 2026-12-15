<script setup lang="ts">
const props = defineProps<{
  pageTitle: string
  todayLabel: string
  sidebarCollapsed: boolean
  logoutLoading?: boolean
}>()

const emit = defineEmits<{
  'open-mobile-nav': []
  'toggle-sidebar': []
  logout: []
}>()

const auth = useAuthStore()

const userInitials = computed(() => {
  const name = auth.user?.name.trim()

  return name
    ? name.split(/\s+/).slice(0, 2).map(part => part.charAt(0)).join('').toUpperCase()
    : 'TK'
})
</script>

<template>
  <header
    class="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-default bg-default/90 px-4 backdrop-blur supports-[backdrop-filter]:bg-default/75 sm:px-6"
  >
    <div class="flex min-w-0 items-center gap-2">
      <UButton
        class="lg:hidden"
        color="neutral"
        variant="ghost"
        icon="i-lucide-menu"
        aria-label="Buka navigasi"
        @click="emit('open-mobile-nav')"
      />
      <UButton
        class="hidden lg:inline-flex"
        color="neutral"
        variant="ghost"
        :icon="props.sidebarCollapsed ? 'i-lucide-panel-left-open' : 'i-lucide-panel-left-close'"
        :aria-label="props.sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
        @click="emit('toggle-sidebar')"
      />
      <div class="min-w-0">
        <p class="truncate font-semibold text-highlighted">
          {{ props.pageTitle }}
        </p>
        <p class="truncate text-sm text-muted">
          {{ props.todayLabel }}
        </p>
      </div>
    </div>

    <div class="flex min-w-0 items-center gap-1 sm:gap-2">
      <DashboardNotificationsPopover />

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
        :loading="props.logoutLoading"
        @click="emit('logout')"
      >
        <span class="hidden sm:inline">Keluar</span>
      </UButton>
    </div>
  </header>
</template>
