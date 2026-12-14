<script setup lang="ts">
const links = [{
  label: 'Docs',
  to: 'https://ui.nuxt.com/docs/getting-started',
  target: '_blank' as const
}, {
  label: 'Components',
  to: 'https://ui.nuxt.com/docs/components',
  target: '_blank' as const
}, {
  label: 'Templates',
  to: 'https://ui.nuxt.com/templates',
  target: '_blank' as const
}]
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <UHeader :ui="{ root: 'border-transparent' }">
      <template #left>
        <NuxtLink
          to="/"
          class="focus-visible:outline-3 outline-primary/25 -ms-1 rounded-md p-1"
        >
          <AppLogo class="h-6 w-auto shrink-0" />
        </NuxtLink>

        <TemplateMenu />
      </template>

      <template #right>
        <UButton
          v-for="link in links"
          :key="link.label"
          :to="link.to"
          :label="link.label"
          :target="link.target"
          color="neutral"
          variant="ghost"
          class="hidden font-medium text-muted hover:text-highlighted lg:inline-flex"
        />

        <USeparator
          orientation="vertical"
          class="mx-2 hidden h-5 lg:block"
        />

        <UButton
          to="https://github.com/nuxt-ui-templates/starter"
          target="_blank"
          icon="i-simple-icons-github"
          aria-label="GitHub"
          color="neutral"
          variant="ghost"
        />

        <UColorModeButton />
      </template>

      <template #body>
        <UNavigationMenu
          :items="links"
          orientation="vertical"
          class="-mx-2.5"
        />
      </template>
    </UHeader>

    <UMain class="flex min-h-0 flex-1 items-center">
      <slot />
    </UMain>

    <UFooter :ui="{ root: 'border-t border-muted', container: 'py-4 lg:py-4' }">
      <template #left>
        <p class="text-[13px] text-dimmed">
          Get started by editing
          <code class="font-mono text-xs text-toned">app/pages/index.vue</code>
        </p>
      </template>

      <template #right>
        <div class="hidden items-center gap-1 text-[13px] text-dimmed lg:flex">
          <span>Built with</span>
          <NuxtLink
            to="https://ui.nuxt.com"
            target="_blank"
            class="font-medium text-toned"
          >
            Nuxt UI
          </NuxtLink>
          <span>·</span>
          <AppCopyright />
        </div>
      </template>
    </UFooter>
  </div>
</template>
