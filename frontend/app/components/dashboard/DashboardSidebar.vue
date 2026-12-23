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
const openNavItems = ref<Set<string>>(new Set())
const closedNavItems = ref<Set<string>>(new Set())

const visibleNavItems = computed(() =>
  dashboardNavItems
    .map(item => ({
      ...item,
      children: item.children?.filter(child =>
        !child.permission || hasUiPermission(auth.user, child.permission)
      )
    }))
    .filter(item =>
      (!item.permission || hasUiPermission(auth.user, item.permission))
      && (!item.children || item.children.length > 0)
    )
)

function isNavItemOpen(item: (typeof visibleNavItems.value)[number]): boolean {
  if (closedNavItems.value.has(item.to)) {
    return false
  }

  if (openNavItems.value.has(item.to)) {
    return true
  }

  return Boolean(item.children?.some(child =>
    isDashboardNavActive(route.path, child.to)
  ))
}

function toggleNavItem(item: (typeof visibleNavItems.value)[number]): void {
  if (!item.children?.length || props.collapsed) {
    return
  }

  const next = new Set(openNavItems.value)
  const nextClosed = new Set(closedNavItems.value)
  if (next.has(item.to)) {
    next.delete(item.to)
    nextClosed.add(item.to)
  } else {
    next.add(item.to)
    nextClosed.delete(item.to)
  }
  openNavItems.value = next
  closedNavItems.value = nextClosed
}

async function handleNavItemClick(item: (typeof visibleNavItems.value)[number]): Promise<void> {
  if (!item.children?.length) {
    await navigateTo(item.to)
    return
  }

  const childActive = item.children.some(child =>
    isDashboardNavActive(route.path, child.to)
  )

  if (childActive) {
    toggleNavItem(item)
  } else {
    openNavItems.value = new Set(openNavItems.value).add(item.to)
    const nextClosed = new Set(closedNavItems.value)
    nextClosed.delete(item.to)
    closedNavItems.value = nextClosed
    await navigateTo(item.to)
  }
}

watch(
  () => route.path,
  () => {
    for (const item of visibleNavItems.value) {
      if (item.children?.some(child => isDashboardNavActive(route.path, child.to))) {
        const next = new Set(openNavItems.value).add(item.to)
        const nextClosed = new Set(closedNavItems.value)
        nextClosed.delete(item.to)
        openNavItems.value = next
        closedNavItems.value = nextClosed
      }
    }
  },
  { immediate: true }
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
      <template
        v-for="item in visibleNavItems"
        :key="item.to"
      >
        <div
          class="flex items-center rounded-md px-2.5 py-2.5 transition-colors"
          :class="[
            props.collapsed ? 'justify-center' : 'gap-2.5',
            isDashboardNavActive(route.path, item.to)
              ? 'bg-primary/10 font-medium text-primary'
              : 'text-muted hover:bg-elevated hover:text-highlighted'
          ]"
        >
          <button
            type="button"
            class="flex min-w-0 flex-1 items-center rounded-md outline-none"
            :class="props.collapsed ? 'justify-center' : 'gap-2.5'"
            :title="props.collapsed ? item.label : undefined"
            :aria-expanded="item.children?.length ? isNavItemOpen(item) : undefined"
            :aria-label="item.children?.length
              ? `${isNavItemOpen(item) ? 'Tutup' : 'Buka'} submenu ${item.label}`
              : item.label"
            @click="handleNavItemClick(item)"
          >
            <UIcon
              :name="item.icon"
              class="size-4 shrink-0"
            />
            <span
              v-if="!props.collapsed"
              class="truncate"
            >{{ item.label }}</span>
          </button>
          <UButton
            v-if="item.children?.length && !props.collapsed"
            :icon="isNavItemOpen(item) ? 'i-lucide-chevron-down' : 'i-lucide-chevron-right'"
            color="neutral"
            variant="ghost"
            size="xs"
            type="button"
            :aria-label="isNavItemOpen(item) ? `Tutup submenu ${item.label}` : `Buka submenu ${item.label}`"
            @click="toggleNavItem(item)"
          />
        </div>
        <div
          v-if="item.children?.length && !props.collapsed && isNavItemOpen(item)"
          class="ml-4 space-y-1 border-l border-default pl-3"
        >
          <NuxtLink
            v-for="child in item.children"
            :key="child.to"
            :to="child.to"
            class="flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-colors"
            :class="[
              isDashboardNavActive(route.path, child.to)
                ? 'bg-primary/10 font-medium text-primary'
                : 'text-muted hover:bg-elevated hover:text-highlighted'
            ]"
          >
            <UIcon
              :name="child.icon"
              class="size-3.5 shrink-0"
            />
            <span class="truncate">{{ child.label }}</span>
          </NuxtLink>
        </div>
      </template>
    </nav>
  </aside>
</template>
