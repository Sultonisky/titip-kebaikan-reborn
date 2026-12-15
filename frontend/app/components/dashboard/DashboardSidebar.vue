<script setup lang="ts">
import { dashboardNavItems, isDashboardNavActive } from '~/utils/dashboard'
import { hasUiPermission } from '~/utils/permissions'

const props = withDefaults(
  defineProps<{
    collapsed?: boolean
  }>(),
  {
    collapsed: false
  }
)

const route = useRoute()
const auth = useAuthStore()
const visibleNavItems = computed(() =>
  dashboardNavItems.filter(item =>
    !item.permission || hasUiPermission(auth.user, item.permission)
  )
)
</script>

<template>
  <aside
    class="flex h-full flex-col border-r border-default bg-elevated/40"
    :class="props.collapsed ? 'w-16' : 'w-64'"
  >
    <div
      class="flex h-14 shrink-0 items-center border-b border-default px-3"
      :class="props.collapsed ? 'justify-center' : 'gap-2'"
    >
      <NuxtLink
        to="/dashboard"
        class="flex min-w-0 items-center gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-primary"
        :class="props.collapsed ? 'justify-center' : ''"
      >
        <img
          src="~/assets/css/images/images/logo.png"
          alt="Titip Kebaikan"
          class="size-9 shrink-0 object-contain"
        >
        <span
          v-if="!props.collapsed"
          class="truncate font-bold text-primary-900 dark:text-primary-100"
        >
          Titip Kebaikan
        </span>
      </NuxtLink>
    </div>

    <nav
      class="flex-1 space-y-1 overflow-y-auto p-2"
      aria-label="Navigasi dashboard"
    >
      <NuxtLink
        v-for="item in visibleNavItems"
        :key="item.to"
        :to="item.to"
        class="flex items-center rounded-md px-2.5 py-2.5 transition-colors"
        :class="[
          props.collapsed ? 'justify-center' : 'gap-2.5',
          isDashboardNavActive(route.path, item.to)
            ? 'bg-primary/10 font-medium text-primary'
            : 'text-muted hover:bg-elevated hover:text-highlighted'
        ]"
        :title="props.collapsed ? item.label : undefined"
      >
        <UIcon
          :name="item.icon"
          class="size-4 shrink-0"
        />
        <span
          v-if="!props.collapsed"
          class="truncate"
        >{{ item.label }}</span>
      </NuxtLink>
    </nav>
  </aside>
</template>
