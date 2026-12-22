<script setup lang="ts">
const publicLinks = [
  { label: 'Beranda', to: '/' },
  { label: 'Galeri', to: '/galeri' }
]
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <UHeader :ui="{ root: 'border-transparent' }">
      <template #left>
        <NuxtLink
          to="/"
          class="inline-flex items-center gap-2 rounded-md p-1 font-semibold text-highlighted focus-visible:outline-3 focus-visible:outline-primary/25"
        >
          <UIcon
            name="i-lucide-heart-handshake"
            class="size-6 text-primary"
            aria-hidden="true"
          />
          <span>Titip Kebaikan</span>
        </NuxtLink>
      </template>

      <template #right>
        <UButton
          v-for="link in publicLinks"
          :key="link.to"
          :to="link.to"
          :label="link.label"
          color="neutral"
          variant="ghost"
          class="hidden font-medium sm:inline-flex"
        />
        <UColorModeButton />
      </template>

      <template #body>
        <UNavigationMenu
          :items="publicLinks"
          orientation="vertical"
          class="-mx-2.5"
        />
      </template>
    </UHeader>

    <UMain class="flex min-h-0 flex-1 flex-col">
      <slot />
    </UMain>

    <UFooter :ui="{ root: 'border-t border-muted', container: 'py-4 lg:py-4' }">
      <template #left>
        <p class="text-sm text-muted">
          Berbagi kebaikan untuk masa depan yang lebih baik.
        </p>
      </template>

      <template #right>
        <AppCopyright />
      </template>
    </UFooter>
  </div>
</template>
