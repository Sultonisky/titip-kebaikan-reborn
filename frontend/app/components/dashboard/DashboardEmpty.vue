<script setup lang="ts">
withDefaults(
  defineProps<{
    title?: string
    description?: string
    icon?: string
  }>(),
  {
    title: 'Belum ada data',
    description: 'Tidak ada data yang cocok dengan filter saat ini.',
    icon: 'i-lucide-inbox'
  }
)
</script>

<template>
  <div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center">
    <div class="flex size-12 items-center justify-center rounded-full bg-elevated text-muted">
      <UIcon
        :name="icon"
        class="size-6"
      />
    </div>
    <p class="font-medium text-highlighted">
      {{ title }}
    </p>
    <p class="max-w-sm text-muted">
      {{ description }}
    </p>
    <div
      v-if="$slots.default"
      class="mt-2"
    >
      <slot />
    </div>
  </div>
</template>
